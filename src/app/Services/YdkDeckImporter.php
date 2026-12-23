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

    /**
     * Parse the text content of a .ydk file into card ID quantities per section.
     *
     * @return array{main: array<int, int>, extra: array<int, int>, side: array<int, int>}
     */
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

    /**
     * Parse a YDKE link (ydke://main!extra!side) into card ID quantities per section.
     *
     * @return array{main: array<int, int>, extra: array<int, int>, side: array<int, int>}
     */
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

    /**
     * Create a deck from .ydk content and attach the matching cards.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{deck: Deck, missing_ids: array<int, int>, imported_ids: array<int, int>, attached: int}
     */
    public function import(string $content, array $attributes): array
    {
        return $this->importSections($this->parse($content), $attributes);
    }

    /**
     * Create a deck from a YDKE link and attach the matching cards.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{deck: Deck, missing_ids: array<int, int>, imported_ids: array<int, int>, attached: int}
     */
    public function importYdke(string $link, array $attributes): array
    {
        return $this->importSections($this->parseYdke($link), $attributes);
    }

    /**
     * @param  array{main: array<int, int>, extra: array<int, int>, side: array<int, int>}  $sections
     * @param  array<string, mixed>  $attributes
     * @return array{deck: Deck, missing_ids: array<int, int>, imported_ids: array<int, int>, attached: int}
     */
    protected function importSections(array $sections, array $attributes): array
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

        $missingIds = $stillMissingIds;

        $attached = 0;

        $deck = DB::transaction(function () use ($sections, $attributes, $cards, &$attached) {
            $name = trim((string) ($attributes['name'] ?? '')) ?: 'Imported Deck';

            $deck = new Deck();
            $deck->fill([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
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
            'missing_ids' => $missingIds,
            'imported_ids' => $importedIds,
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
            $existingImagePath = 'cards/' . Str::slug($data['name']) . '.jpg';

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
