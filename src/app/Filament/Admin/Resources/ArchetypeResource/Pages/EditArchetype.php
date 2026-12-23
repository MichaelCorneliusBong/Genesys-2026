<?php

namespace App\Filament\Admin\Resources\ArchetypeResource\Pages;

use App\Filament\Admin\Resources\ArchetypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditArchetype extends EditRecord
{
    protected static string $resource = ArchetypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('viewOnWebsite')
                ->label('Lihat di Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('decks.list', $this->getRecord()))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
