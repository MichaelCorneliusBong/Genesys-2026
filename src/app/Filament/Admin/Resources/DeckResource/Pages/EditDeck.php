<?php

namespace App\Filament\Admin\Resources\DeckResource\Pages;

use App\Filament\Admin\Resources\DeckResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDeck extends EditRecord
{
    protected static string $resource = DeckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('viewOnWebsite')
                ->label('Lihat di Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('decks.show', $this->getRecord()))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
