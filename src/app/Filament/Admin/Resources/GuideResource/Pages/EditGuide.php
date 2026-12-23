<?php

namespace App\Filament\Admin\Resources\GuideResource\Pages;

use App\Filament\Admin\Resources\GuideResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGuide extends EditRecord
{
    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('viewOnWebsite')
                ->label('Lihat di Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('guides.show', $this->getRecord()))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
