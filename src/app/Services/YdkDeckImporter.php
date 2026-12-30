<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class YdkDeckImporter
{
    public function __construct(
        protected YgoProDeckService $ygoProDeck
    ) {
    }

    public function parse(string $content): array
    {
        $sections = [
            'main' => [],
            'extra' => [],
            'side' => [],
        ];

        $current = 'main';

        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '#')) {
                $marker = strtolower(trim(substr($line, 1)));

                if (in_array($marker, ['main', 'extra'], true)) {
                    $current = $marker;
                }

                continue;
            }

            if (str_starts_with($line, '!')) {
                $marker = strtolower(trim(substr($line, 1)));

                if ($marker === 'side') {
                    $current = 'side';
                }

                continue;
            }

            if (! ctype_digit($line)) {
                continue;
            }

            $id = (int) $line;

            $sections[$current][$id] = ($sections[$current][$id] ?? 0) + 1;
        }

        return $sections;
    }

    public function parseYdke(string $link): array
    {
        $link = trim($link);

        if (preg_match('/ydke:\/\/\S+/i', $link, $matches)) {
            $link = $matches[0];
        }

        if (! preg_match('/^ydke:\/\//i', $link)) {
            throw new \InvalidArgumentException('Invalid YDKE link. It must start with ydke://');
        }

        $parts = explode('!', substr($link, strlen('ydke://')));

        $roles = ['main', 'extra', 'side'];

        $sections = [
            'main' => [],
            'extra' => [],
            'side' => [],
        ];

        foreach ($roles as $index => $role) {
            $encoded = trim($parts[$index] ?? '');

            if ($encoded === '') {
                continue;
            }

            $decoded = base64_decode($encoded, true);

            if ($decoded === false || strlen($decoded) % 4 !== 0) {
                throw new \InvalidArgumentException("Invalid YDKE data in the {$role} section.");
            }

            for ($offset = 0; $offset < strlen($decoded); $offset += 4) {
                $id = unpack('V', substr($decoded, $offset, 4))[1];

                if ($id <= 0) {
                    continue;
                }

                $sections[$role][$id] = ($sections[$role][$id] ?? 0) + 1;
            }
        }

        return $sections;
    }

    public function import(string $content, array $attributes): array
    {
        return $this->importSections($this->parse($content), $attributes);
    }

    public function importYdke(string $link, array $attributes): array
    {
        return $this->importSections($this->parseYdke($link), $attributes);
    }

    public function resolveEntries(string $input): array
    {
        $input = trim($input);

        $sections = stripos($input, 'ydke://') !== false
            ? $this->parseYdke($input)
            : $this->parse($input);

        return $this->resolveEntriesFromSections($sections);
    }

    protected function resolveSections(array $sections): array
    {
        $ids = collect($sections)
            ->flatMap(fn (array $items) => array_keys($items))
            ->unique()
            ->values();

        $cards = Card::query()
            ->whereIn('ygoprodeck_id', $ids->all())
            ->pluck('id', 'ygoprodeck_id');

        $missingIds = $ids
            ->reject(fn (int $id) => $cards->has($id))
            ->values()
            ->all();

        $importedIds = [];
        $stillMissingIds = [];

        foreach ($missingIds as $id) {
            $card = $this->importCardFromApi($id);

            if ($card) {
                $cards->put($id, $card->id);
                $importedIds[] = $id;
            } else {
                $stillMissingIds[] = $id;
            }
        }

        return [
            'cards' => $cards,
            'missing_ids' => $stillMissingIds,
            'imported_ids' => $importedIds,
        ];
    }

    protected function resolveEntriesFromSections(array $sections): array
    {
        $resolved = $this->resolveSections($sections);

        $cards = Card::query()
            ->whereIn('id', $resolved['cards']->values()->all())
            ->get()
            ->keyBy('id');

        $entries = [];

        foreach ($sections as $role => $items) {
            foreach ($items as $ygoprodeckId => $quantity) {
                $cardId = $resolved['cards']->get($ygoprodeckId);
                $card = $cardId ? $cards->get($cardId) : null;

                if (! $card) {
                    continue;
                }

                $entries[] = [
                    'card_id' => $card->id,
                    'card_role' => $role,
                    'quantity' => (int) $quantity,
                    'name' => $card->name,
                    'type' => $card->type,
                    'genesys_points' => (int) $card->genesys_points,
                    'image_path' => $card->image_path,
                ];
            }
        }

        return [
            'entries' => $entries,
            'missing_ids' => $resolved['missing_ids'],
            'imported_ids' => $resolved['imported_ids'],
        ];
    }

    protected function importSections(array $sections, array $attributes): array
    {
        $resolved = $this->resolveSections($sections);
        $cards = $resolved['cards'];
        $attached = 0;

        $deck = DB::transaction(function () use ($sections, $attributes, $cards, &$attached) {
            $name = trim((string) ($attributes['name'] ?? '')) ?: 'Imported Deck';
            $slug = trim((string) ($attributes['slug'] ?? '')) ?: $name;

            $deck = new Deck();
            $deck->fill([
                'name' => $name,
                'slug' => $this->uniqueSlug($slug),
                'difficulty' => $attributes['difficulty'] ?? 'beginner',
                'is_active' => (bool) ($attributes['is_active'] ?? true),
                'description' => $attributes['description'] ?? null,
                'author' => $attributes['author'] ?? null,
                'source' => $attributes['source'] ?? null,
                'tournament_name' => $attributes['tournament_name'] ?? null,
                'placement' => $attributes['placement'] ?? null,
                'event_date' => $attributes['event_date'] ?? null,
            ]);

            if (! empty($attributes['archetype_id'])) {
                $deck->archetype()->associate($attributes['archetype_id']);
            }

            $deck->save();

            foreach ($sections as $role => $items) {
                foreach ($items as $ygoprodeckId => $quantity) {
                    $cardId = $cards->get($ygoprodeckId);

                    if (! $cardId) {
                        continue;
                    }

                    $deck->cards()->attach($cardId, [
                        'quantity' => $quantity,
                        'card_role' => $role,
                    ]);

                    $attached++;
                }
            }

            return $deck;
        });

        return [
            'deck' => $deck,
            'missing_ids' => $resolved['missing_ids'],
            'imported_ids' => $resolved['imported_ids'],
            'attached' => $attached,
        ];
    }

    protected function importCardFromApi(int $ygoprodeckId): ?Card
    {
        $data = $this->ygoProDeck->getCardById($ygoprodeckId);

        if (! $data || empty($data['name'])) {
            return null;
        }

        $genesysPoints = $data['misc_info'][0]['genesys_points'] ?? 0;
        $imageUrl = $data['card_images'][0]['image_url'] ?? null;

        $localImage = null;

        if ($imageUrl) {
            $existingImagePath = 'cards/' . Str::slug($data['name']) . '.webp';

            if (Storage::disk('public')->exists($existingImagePath)) {
                $localImage = $existingImagePath;
            } else {
                $localImage = $this->ygoProDeck->downloadImage($imageUrl, $data['name']);
            }
        }

        return Card::updateOrCreate(
            [
                'ygoprodeck_id' => $data['id'] ?? $ygoprodeckId,
            ],
            [
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'image_url' => $imageUrl,
                'local_image' => $localImage,
                'type' => $data['type'] ?? null,
                'attribute' => $data['attribute'] ?? null,
                'genesys_points' => $genesysPoints,
                'raw_data' => $data,
                'last_synced_at' => now(),
            ]
        );
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'deck';
        $slug = $base;
        $suffix = 2;

        while (Deck::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
