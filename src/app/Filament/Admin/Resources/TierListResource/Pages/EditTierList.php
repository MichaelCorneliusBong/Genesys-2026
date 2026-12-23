<?php

namespace App\Filament\Admin\Resources\TierListResource\Pages;

use App\Filament\Admin\Resources\TierListResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTierList extends EditRecord
{
    protected static string $resource = TierListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('board')
                ->label('Tier Board')
                ->icon('heroicon-o-view-columns')
                ->url(fn (): string => TierListResource::getUrl('board', ['record' => $this->getRecord()])),

            Actions\Action::make('viewOnWebsite')
                ->label('Lihat di Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('tierlists.show', $this->getRecord()))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
