<?php

namespace App\Filament\Admin\Resources\SecurityResource\Pages;

use App\Filament\Admin\Resources\SecurityResource;
use Filament\Resources\Pages\ListRecords;

class ListSecurity extends ListRecords
{
    protected static string $resource = SecurityResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
