<?php

namespace App\Filament\Admin\Resources\CardResource\Pages;

use App\Filament\Admin\Resources\CardResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Filament\Forms;
use Illuminate\Support\Facades\Artisan;
use App\Models\Card;

class ListCards extends ListRecords
{
    protected static string $resource = CardResource::class;

    protected function getHeaderActions(): array
    {
        return [

            Actions\Action::make('syncCard')
                ->label('Sync Card')
                ->icon('heroicon-o-arrow-down-tray')

                ->form([
                    Forms\Components\TextInput::make('card_name')
                        ->required()
                        ->label('Card Name'),
                ])

                ->action(function (array $data) {

                    Artisan::call(
                        'yugioh:sync-card',
                        [
                            'name' => $data['card_name'],
                        ]
                    );

                }),

            Actions\Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['ID', 'YGOPRODeck ID', 'Name', 'Slug', 'Type', 'Attribute', 'Genesys Points', 'Last Synced At']);

                    Card::query()->orderBy('id')->chunk(200, function ($cards) use ($out) {
                        foreach ($cards as $card) {
                            fputcsv($out, [
                                $card->id,
                                $card->ygoprodeck_id,
                                $card->name,
                                $card->slug,
                                $card->type,
                                $card->attribute,
                                $card->genesys_points,
                                $card->last_synced_at?->toDateTimeString(),
                            ]);
                        }
                    });

                    fclose($out);
                }, 'cards-' . now()->format('Y-m-d-H-i-s') . '.csv', ['Content-Type' => 'text/csv'])),

        ];
    }
}