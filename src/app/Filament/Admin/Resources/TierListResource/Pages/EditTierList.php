<?php

namespace App\Filament\Admin\Resources\TierListResource\Pages;

use App\Filament\Admin\Resources\TierListResource;
use App\Models\Archetype;
use App\Models\TierListItem;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
                ->label('View on Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('tierlists.show', $this->getRecord()))
                ->openUrlInNewTab(),

            Actions\Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['archetype_id', 'archetype', 'slug', 'tier', 'position']);

                    $this->getRecord()->items()
                        ->with('archetype')
                        ->orderBy('position')
                        ->orderBy('id')
                        ->chunk(200, function ($items) use ($out) {
                            foreach ($items as $item) {
                                fputcsv($out, [
                                    $item->archetype_id,
                                    $item->archetype?->name,
                                    $item->archetype?->slug,
                                    $item->tier,
                                    $item->position,
                                ]);
                            }
                        });

                    fclose($out);
                }, 'tier-list-' . $this->getRecord()->id . '.csv', ['Content-Type' => 'text/csv'])),

            Actions\Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Tier List from CSV')
                ->modalSubmitActionLabel('Import')
                ->form([
                    FileUpload::make('file')
                        ->label('CSV File')
                        ->required()
                        ->storeFiles(false)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->helperText('Required columns : archetype_id or archetype, tier (S / A / B / C), and position.'),
                ])
                ->action(function (array $data): void {
                    $content = $data['file']->get();
                    $lines = array_values(array_filter(
                        preg_split('/\r\n|\n|\r/', trim((string) $content)) ?: [],
                        fn (string $line): bool => trim($line) !== ''
                    ));

                    if (empty($lines)) {
                        Notification::make()
                            ->title('Import failed')
                            ->body('The CSV file is empty.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $rows = array_map(fn (string $line): array => str_getcsv($line), $lines);
                    $header = array_map(
                        fn ($cell): string => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell))),
                        (array) array_shift($rows)
                    );

                    $hasId = in_array('archetype_id', $header, true);
                    $hasName = in_array('archetype', $header, true);

                    if ((! $hasId && ! $hasName) || ! in_array('tier', $header, true)) {
                        Notification::make()
                            ->title('Import failed')
                            ->body('The CSV header must contain archetype_id or archetype, tier, and position.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $index = array_flip($header);
                    $tierList = $this->getRecord();
                    $created = 0;
                    $updated = 0;
                    $failed = 0;

                    DB::transaction(function () use ($rows, $index, $hasId, $hasName, $tierList, &$created, &$updated, &$failed): void {
                        foreach ($rows as $row) {
                            $tier = strtoupper(trim((string) ($row[$index['tier']] ?? '')));

                            if (! in_array($tier, ['S', 'A', 'B', 'C'], true)) {
                                $failed++;
                                continue;
                            }

                            $archetype = null;
                            $archetypeId = $hasId ? ($row[$index['archetype_id']] ?? null) : null;
                            $archetypeName = $hasName ? trim((string) ($row[$index['archetype']] ?? '')) : '';

                            if (filled($archetypeId)) {
                                $archetype = Archetype::query()->find($archetypeId);
                            }

                            if (! $archetype && $archetypeName !== '') {
                                $archetype = Archetype::query()
                                    ->whereRaw('LOWER(name) = ?', [strtolower($archetypeName)])
                                    ->orWhere('slug', Str::slug($archetypeName))
                                    ->first();
                            }

                            if (! $archetype) {
                                $failed++;
                                continue;
                            }

                            $position = max(1, (int) ($row[$index['position']] ?? 1));

                            $item = TierListItem::query()->firstOrNew([
                                'tier_list_id' => $tierList->id,
                                'archetype_id' => $archetype->id,
                            ]);

                            $isNew = ! $item->exists;
                            $item->tier = $tier;
                            $item->position = $position;
                            $item->save();

                            $isNew ? $created++ : $updated++;
                        }
                    });

                    Notification::make()
                        ->title('Tier list imported')
                        ->body("Created : {$created}, Updated : {$updated}, Failed : {$failed}.")
                        ->status($failed > 0 ? 'warning' : 'success')
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
