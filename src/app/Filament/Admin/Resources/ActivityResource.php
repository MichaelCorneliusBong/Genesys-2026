<?php

namespace App\Filament\Admin\Resources;

use Filament\Tables\Table;
use Z3d0X\FilamentLogger\Resources\ActivityResource as BaseActivityResource;

class ActivityResource extends BaseActivityResource
{
    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        $columns = collect($table->getColumns())
            ->filter(fn ($column) => $column->getName() !== 'created_at')
            ->values()
            ->all();

        return $table->columns($columns);
    }
}
