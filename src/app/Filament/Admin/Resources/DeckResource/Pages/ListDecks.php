<?php

namespace App\Filament\Admin\Resources\DeckResource\Pages;

use App\Filament\Admin\Resources\DeckResource;
use App\Models\Deck;
use App\Services\YdkDeckImporter;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;
use Livewire\Component;

class ListDecks extends ListRecords
{
    protected static string $resource = DeckResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('importYdk')
                ->label('Import .YDK')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Deck from .YDK')
                ->modalSubmitActionLabel('Import Deck')
                ->form([
                    FileUpload::make('file')
                        ->label('File .YDK')
                        ->required()
                        ->storeFiles(false)
                        ->acceptedFileTypes(['.ydk', 'text/plain', 'application/octet-stream'])
                        ->helperText('Format #main, #extra, and !side with one card ID per line.'),

                    Grid::make(2)->schema($this->deckFields()),
                ])
                ->action(function (array $data, Component $livewire, YdkDeckImporter $importer) {
                    $file = $data['file'];

                    $content = $file->get();
                    $name = trim((string) ($data['name'] ?? ''))
                        ?: Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                            ->replace(['_', '-'], ' ')
                            ->title()
                            ->toString();

                    $result = $importer->import($content, $this->deckAttributes($data, $name));

                    $this->notifyImport($result, $livewire);
                }),
            Actions\Action::make('importYdke')
                ->label('Import YDKE')
                ->icon('heroicon-o-link')
                ->color('success')
                ->modalHeading('Import Deck from YDKE Link')
                ->modalSubmitActionLabel('Import Deck')
                ->form([
                    Textarea::make('link')
                        ->label('YDKE Link')
                        ->required()
                        ->rows(3)
                        ->placeholder('ydke://...!...!...!')
                        ->helperText('Paste a link that starts with ydke://.'),

                    Grid::make(2)->schema($this->deckFields()),
                ])
                ->action(function (array $data, Component $livewire, YdkDeckImporter $importer) {
                    $name = trim((string) ($data['name'] ?? '')) ?: 'Imported Deck';

                    try {
                        $result = $importer->importYdke(
                            $data['link'],
                            $this->deckAttributes($data, $name)
                        );
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()
                            ->title('Import failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->notifyImport($result, $livewire);
                }),
            Actions\Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['ID', 'Name', 'Slug', 'Archetype', 'Difficulty', 'Active', 'Author', 'Source', 'Tournament', 'Placement', 'Event Date', 'Total Genesys Points', 'Created At']);

                    Deck::query()->with(['archetype', 'cards'])->orderBy('id')->chunk(200, function ($decks) use ($out) {
                        foreach ($decks as $deck) {
                            fputcsv($out, [
                                $deck->id,
                                $deck->name,
                                $deck->slug,
                                $deck->archetype?->name,
                                $deck->difficulty,
                                $deck->is_active ? 'Yes' : 'No',
                                $deck->author,
                                $deck->source,
                                $deck->tournament_name,
                                $deck->placement,
                                $deck->event_date,
                                $deck->total_genesys_points,
                                $deck->created_at?->toDateTimeString(),
                            ]);
                        }
                    });

                    fclose($out);
                }, 'decks-' . now()->format('Y-m-d-H-i-s') . '.csv', ['Content-Type' => 'text/csv'])),
            Actions\CreateAction::make(),
        ];
    }

    protected function deckFields(): array
    {
        return [
            TextInput::make('name')
                ->label('Deck Name')
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) =>
                    $set('slug', str($state)->slug())
                )
                ->helperText('Leave empty to use the file name or "Imported Deck".'),

            TextInput::make('slug')
                ->label('Slug')
                ->maxLength(255)
                ->helperText('Leave empty to generate from the deck name.'),

            Select::make('difficulty')
                ->options([
                    'beginner' => 'Beginner',
                    'intermediate' => 'Intermediate',
                    'advanced' => 'Advanced',
                ])
                ->default('beginner')
                ->required(),

            Select::make('archetype_id')
                ->label('Archetype')
                ->relationship('archetype', 'name')
                ->searchable()
                ->required(),

            Toggle::make('is_active')
                ->label('Active')
                ->default(true),

            RichEditor::make('description')
                ->columnSpanFull(),

            TextInput::make('author')
                ->label('Author'),

            TextInput::make('source')
                ->label('Source'),

            TextInput::make('tournament_name')
                ->label('Tournament'),

            TextInput::make('placement')
                ->label('Placement'),

            DatePicker::make('event_date')
                ->label('Event Date'),
        ];
    }

    protected function deckAttributes(array $data, string $name): array
    {
        return [
            'name' => $name,
            'slug' => $data['slug'] ?? null,
            'archetype_id' => $data['archetype_id'] ?? null,
            'difficulty' => $data['difficulty'] ?? 'beginner',
            'is_active' => $data['is_active'] ?? true,
            'description' => $data['description'] ?? null,
            'author' => $data['author'] ?? null,
            'source' => $data['source'] ?? null,
            'tournament_name' => $data['tournament_name'] ?? null,
            'placement' => $data['placement'] ?? null,
            'event_date' => $data['event_date'] ?? null,
        ];
    }

    protected function notifyImport(array $result, Component $livewire): void
    {
        $missing = $result['missing_ids'];
        $imported = $result['imported_ids'];

        Notification::make()
            ->title('Deck imported')
            ->body(
                "{$result['deck']->name}: {$result['attached']} card entries added."
                . (count($imported) ? ' New cards imported from API: ' . count($imported) . '.' : '')
                . (count($missing) ? ' Not found on API: ' . implode(', ', $missing) : '')
            )
            ->status(count($missing) ? 'warning' : 'success')
            ->send();

        $livewire->redirect(
            DeckResource::getUrl('edit', ['record' => $result['deck']])
        );
    }
}
