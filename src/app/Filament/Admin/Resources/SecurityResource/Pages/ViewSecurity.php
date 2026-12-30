<?php

namespace App\Filament\Admin\Resources\SecurityResource\Pages;

use App\Filament\Admin\Resources\SecurityResource;
use App\Models\SecurityWarning;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSecurity extends ViewRecord
{
    protected static string $resource = SecurityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('resolve')
                ->label('Mark Resolved')
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (SecurityWarning $record): bool => $record->resolved_at === null)
                ->requiresConfirmation()
                ->action(function (SecurityWarning $record): void {
                    $record->update(['resolved_at' => now()]);
                    $this->refreshFormData(['resolved_at']);
                }),

            Actions\DeleteAction::make(),

            Actions\Action::make('back')
                ->label('Back to Security')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(SecurityResource::getUrl('index')),
        ];
    }
}
