<?php

namespace App\Filament\Admin\Resources\AppReleaseResource\Pages;

use App\Filament\Admin\Resources\AppReleaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAppReleases extends ListRecords
{
    protected static string $resource = AppReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
