<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AppReleaseResource\Pages;
use App\Models\AppRelease;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AppReleaseResource extends Resource
{
    protected static ?string $model = AppRelease::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?string $navigationGroup = 'Genesys';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'Release';

    protected static ?string $pluralModelLabel = 'Releases';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Forms\Components\Section::make('Release')
                    ->schema([

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->default('GenesysMeta App'),

                        Forms\Components\TextInput::make('version')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('1.0.0'),

                        Forms\Components\Select::make('platform')
                            ->options([
                                'android' => 'Android',
                            ])
                            ->default('android')
                            ->required()
                            ->hidden(),

                        Forms\Components\DatePicker::make('released_at')
                            ->native(false)
                            ->default(now()),

                    ])
                    ->columns(2),

                Forms\Components\Section::make('Package')
                    ->description('The APK is hosted on GitHub Releases. Paste the asset link here.')
                    ->schema([

                        Forms\Components\TextInput::make('external_url')
                            ->label('Download link')
                            ->url()
                            ->required()
                            ->maxLength(2048)
                            ->helperText('GitHub Release asset link.')
                            ->columnSpanFull(),

                    ]),

                Forms\Components\Section::make('Details')
                    ->schema([

                        Forms\Components\Textarea::make('notes')
                            ->label('What changed')
                            ->rows(4)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('requirements')
                            ->label('System requirements')
                            ->rows(3)
                            ->placeholder("Android 8.0 or later\n2 GB RAM\n150 MB free space")
                            ->columnSpanFull(),

                    ]),

                Forms\Components\Section::make('Publishing')
                    ->schema([

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->inline(false),

                        Forms\Components\Toggle::make('is_latest')
                            ->label('Latest build')
                            ->helperText('Turns off the flag on the older build.')
                            ->inline(false),

                    ])
                    ->columns(2),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('released_at', 'desc')
            ->columns([

                Tables\Columns\TextColumn::make('version')
                    ->label('Version')
                    ->formatStateUsing(fn ($state) => 'v' . $state)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_latest')
                    ->label('Latest')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                Tables\Columns\TextColumn::make('released_at')
                    ->date('d M Y')
                    ->sortable(),

            ])
            ->actions([

                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make(),

            ])
            ->bulkActions([

                Tables\Actions\BulkActionGroup::make([

                    Tables\Actions\DeleteBulkAction::make(),

                ]),

            ]);
    }

    public static function getRelations(): array
    {
        return [

        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppReleases::route('/'),
            'create' => Pages\CreateAppRelease::route('/create'),
            'edit' => Pages\EditAppRelease::route('/{record}/edit'),
        ];
    }
}
