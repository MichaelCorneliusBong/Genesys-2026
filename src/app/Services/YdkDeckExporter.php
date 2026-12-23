<?php

namespace App\Services;

use App\Models\Deck;

class YdkDeckExporter
{
    public function toYdk(Deck $deck): string
    {
        $sections = $this->sections($deck);

        $lines = ['#created by GenesysMeta', '#main'];

        foreach ($sections['main'] as $id => $quantity) {
            for ($i = 0; $i < $quantity; $i++) {
                $lines[] = (string) $id;
            }
        }

        $lines[] = '#extra';

        foreach ($sections['extra'] as $id => $quantity) {
            for ($i = 0; $i < $quantity; $i++) {
                $lines[] = (string) $id;
            }
        }

        $lines[] = '!side';

        foreach ($sections['side'] as $id => $quantity) {
            for ($i = 0; $i < $quantity; $i++) {
                $lines[] = (string) $id;
            }
        }

        return implode("\n", $lines) . "\n";
    }

    public function toYdke(Deck $deck): string
    {
        $sections = $this->sections($deck);

        return 'ydke://'
            . $this->encodeSection($sections['main'])
            . '!'
            . $this->encodeSection($sections['extra'])
            . '!'
            . $this->encodeSection($sections['side']);
    }

    protected function sections(Deck $deck): array
    {
        $sections = [
            'main' => [],
            'extra' => [],
            'side' => [],
        ];

        foreach ($deck->cards as $card) {
            $role = $card->pivot->card_role;
            $id = (int) $card->ygoprodeck_id;
            $quantity = (int) $card->pivot->quantity;

            if (! isset($sections[$role]) || $id <= 0 || $quantity <= 0) {
                continue;
            }

            $sections[$role][$id] = ($sections[$role][$id] ?? 0) + $quantity;
        }

        return $sections;
    }

    protected function encodeSection(array $cards): string
    {
        $binary = '';

        foreach ($cards as $id => $quantity) {
            for ($i = 0; $i < $quantity; $i++) {
                $binary .= pack('V', $id);
            }
        }

        return base64_encode($binary);
    }
}
