<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class YdkDeckImporter
{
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
     * Create a deck from .ydk content and attach the matching cards.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{deck: Deck, missing_ids: array<int, int>, attached: int}
     */
    public function import(string $content, array $attributes): array
    {
        $sections = $this->parse($content);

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
            'attached' => $attached,
        ];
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
