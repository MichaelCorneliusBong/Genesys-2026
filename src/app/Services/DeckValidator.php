<?php

namespace App\Services;

use Illuminate\Support\Collection;

class DeckValidator
{
    public const MAIN_MIN = 40;

    public const MAIN_MAX = 60;

    public const EXTRA_MAX = 15;

    public const SIDE_MAX = 15;

    public const COPY_LIMIT = 3;

    public const POINT_LIMIT = 100;

    public function summarize(array $entries, Collection $cards): array
    {
        $counts = [
            'main' => 0,
            'extra' => 0,
            'side' => 0,
        ];

        $copies = [];
        $totalPoints = 0;

        foreach ($entries as $entry) {
            $card = $cards->get((int) ($entry['card_id'] ?? 0));
            $role = $entry['card_role'] ?? null;
            $quantity = (int) ($entry['quantity'] ?? 0);

            if (! $card || ! isset($counts[$role]) || $quantity < 1) {
                continue;
            }

            $counts[$role] += $quantity;
            $copies[$card->id] = ($copies[$card->id] ?? 0) + $quantity;
            if (in_array($role, ['main', 'extra'], true)) {
                $totalPoints += ((int) $card->genesys_points) * $quantity;
            }
        }

        $errors = [];

        if ($counts['main'] < self::MAIN_MIN || $counts['main'] > self::MAIN_MAX) {
            $errors[] = 'Main Deck must contain 40 to 60 cards (currently ' . $counts['main'] . ').';
        }

        if ($counts['extra'] > self::EXTRA_MAX) {
            $errors[] = 'Extra Deck can contain at most 15 cards (currently ' . $counts['extra'] . ').';
        }

        if ($counts['side'] > self::SIDE_MAX) {
            $errors[] = 'Side Deck can contain at most 15 cards (currently ' . $counts['side'] . ').';
        }

        foreach ($copies as $cardId => $count) {
            if ($count > self::COPY_LIMIT) {
                $name = $cards->get($cardId)?->name ?? 'Card';
                $errors[] = $name . ' has ' . $count . ' copies. A card can have at most 3 copies across all sections.';
            }
        }

        if ($totalPoints > self::POINT_LIMIT) {
            $errors[] = 'Total Genesys Points cannot exceed 100 (currently ' . $totalPoints . ').';
        }

        return [
            'main' => $counts['main'],
            'extra' => $counts['extra'],
            'side' => $counts['side'],
            'total_points' => $totalPoints,
            'errors' => $errors,
            'is_valid' => count($errors) === 0,
        ];
    }

    public function errors(array $entries, Collection $cards): array
    {
        return $this->summarize($entries, $cards)['errors'];
    }
}
