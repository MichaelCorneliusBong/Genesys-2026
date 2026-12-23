<?php

namespace App\Filament\Admin\Resources\AppReleaseResource\Pages;

use App\Filament\Admin\Resources\AppReleaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAppRelease extends EditRecord
{
    protected static string $resource = AppReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('viewOnWebsite')
                ->label('Lihat di Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('downloads.index'))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
