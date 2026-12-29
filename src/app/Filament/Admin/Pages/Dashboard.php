<?php

namespace App\Filament\Admin\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Artisan;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncCardPool')
                ->label('Sync Cards')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalHeading('Sync Card Pool')
                ->modalDescription('Fetch and update cards from the YGOPRODeck API.')
                ->modalSubmitActionLabel('Sync')
                ->action(function (): void {
                    Artisan::call('genesys:sync-card-pool');
                    $output = Artisan::output();
                    $lines = preg_split('/\r?\n/', trim($output)) ?: [];

                    $count = fn (string $prefix): int => count(array_filter(
                        $lines,
                        fn (string $line): bool => str_starts_with(trim($line), $prefix)
                    ));

                    $synced = $count('SYNCED -');
                    $skipped = $count('SKIP -');
                    $missing = $count('NOT FOUND -');
                    $repaired = $count('REPAIR IMAGE -');

                    Notification::make()
                        ->title('Card pool synced')
                        ->body("Synced : {$synced}, Skipped : {$skipped}, Missing : {$missing}, Repaired image : {$repaired}.")
                        ->status($missing > 0 ? 'warning' : 'success')
                        ->send();
                }),
        ];
    }
}
