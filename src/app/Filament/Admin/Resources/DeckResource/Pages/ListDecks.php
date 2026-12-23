<?php

namespace App\Filament\Admin\Resources\DeckResource\Pages;

use App\Filament\Admin\Resources\DeckResource;
use App\Services\YdkDeckImporter;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
                ->label('Import .ydk')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->modalHeading('Import Deck from .ydk')
                ->modalSubmitActionLabel('Import Deck')
                ->form([
                    FileUpload::make('file')
                        ->label('File .ydk')
                        ->required()
                        ->storeFiles(false)
                        ->acceptedFileTypes(['.ydk', 'text/plain', 'application/octet-stream'])
                        ->helperText('Format #main, #extra, and !side with one card ID per line.'),

                    TextInput::make('name')
                        ->label('Deck Name')
                        ->maxLength(255)
                        ->helperText('Leave empty to use the file name.'),

                    Select::make('archetype_id')
                        ->label('Archetype')
                        ->relationship('archetype', 'name')
                        ->searchable()
                        ->required(),

                    Select::make('difficulty')
                        ->options([
                            'beginner' => 'Beginner',
                            'intermediate' => 'Intermediate',
                            'advanced' => 'Advanced',
                        ])
                        ->default('beginner')
                        ->required(),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ])
                ->action(function (array $data, Component $livewire, YdkDeckImporter $importer) {
                    $file = $data['file'];

                    $content = $file->get();
                    $name = trim((string) ($data['name'] ?? ''))
                        ?: Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                            ->replace(['_', '-'], ' ')
                            ->title()
                            ->toString();

                    $result = $importer->import($content, [
                        'name' => $name,
                        'archetype_id' => $data['archetype_id'] ?? null,
                        'difficulty' => $data['difficulty'] ?? 'beginner',
                        'is_active' => $data['is_active'] ?? true,
                    ]);

                    $missing = $result['missing_ids'];

                    Notification::make()
                        ->title('Deck imported')
                        ->body(
                            "{$result['deck']->name}: {$result['attached']} card entries added."
                            . (count($missing) ? ' Not found in database: ' . implode(', ', $missing) : '')
                        )
                        ->status(count($missing) ? 'warning' : 'success')
                        ->send();

                    $livewire->redirect(
                        DeckResource::getUrl('edit', ['record' => $result['deck']])
                    );
                }),
            Actions\CreateAction::make(),
        ];
    }
}
