<?php

namespace App\Filament\Admin\Resources\AppReleaseResource\Pages;

use App\Filament\Admin\Resources\AppReleaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAppRelease extends CreateRecord
{
    protected static string $resource = AppReleaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['platform'] = 'android';

        return $data;
    }
}
