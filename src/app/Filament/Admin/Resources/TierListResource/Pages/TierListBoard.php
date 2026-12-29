<?php

namespace App\Filament\Admin\Resources\TierListResource\Pages;

use App\Filament\Admin\Resources\TierListResource;
use App\Models\TierList;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class TierListBoard extends Page
{
    protected static string $resource = TierListResource::class;

    protected static string $view = 'filament.admin.resources.tier-lists.board';

    public TierList $record;

    public function mount(int|string $record): void
    {
        $this->record = TierList::query()->findOrFail($record);
        $this->record->load(['items.archetype', 'items.featuredCard']);
    }

    public function moveItem(int $itemId, string $tier, array $orderedIds = []): void
    {
        if (! in_array($tier, ['S', 'A', 'B', 'C'], true)) {
            return;
        }

        $item = $this->record->items()->findOrFail($itemId);
        $item->update(['tier' => $tier]);

        foreach (array_values($orderedIds) as $index => $id) {
            $this->record->items()
                ->whereKey($id)
                ->update(['position' => $index + 1]);
        }

        $this->record->refresh();
        $this->record->load(['items.archetype', 'items.featuredCard']);
    }

    public function getTitle(): string
    {
        return 'Tier Board : ' . $this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('edit')
                ->label('Edit Tier List')
                ->icon('heroicon-o-pencil-square')
                ->url(fn (): string => TierListResource::getUrl('edit', ['record' => $this->record])),
        ];
    }
}
