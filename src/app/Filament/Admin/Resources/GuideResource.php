<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\GuideResource\Pages;
use App\Filament\Admin\Resources\GuideResource\RelationManagers;
use App\Models\Guide;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Models\Deck;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;

class GuideResource extends Resource
{
    protected static ?string $model = Guide::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'GenesysMeta';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Guide';

    protected static ?string $pluralModelLabel = 'Guides';

    public static function form(Form $form): Form
    {
    return $form
        ->schema([
            Select::make('archetype_id')
                ->relationship(
                    'archetype',
                    'name'
                )
                ->searchable()
                ->required(),

            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, callable $set) {
                    $set('slug', Str::slug($state));
                }),

            TextInput::make('slug')
                ->required(),

            TextInput::make('description')
                ->required()
                ->maxLength(255),

            RichEditor::make('content')
                ->required()
                ->columnSpanFull(),
        ])
        ->columns(2);
    }

    public static function table(Table $table): Table
    {
    return $table
        ->columns([

            Tables\Columns\TextColumn::make('title')
                ->searchable()
                ->sortable(),

            Tables\Columns\TextColumn::make('archetype.name')
                ->label('Archetype')
                ->searchable()
                ->sortable(),

            Tables\Columns\TextColumn::make('slug')
                ->copyable(),

            Tables\Columns\TextColumn::make('created_at')
                ->dateTime('d M Y')
                ->sortable(),
        ])
        ->filters([
            Tables\Filters\SelectFilter::make('archetype_id')
                ->relationship('archetype', 'name'),
        ])
        ->actions([
            Tables\Actions\Action::make('viewOnWebsite')
                ->label('View on Website')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (Guide $record): string => route('guides.show', $record))
                ->openUrlInNewTab(),

            Tables\Actions\EditAction::make(),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuides::route('/'),
            'create' => Pages\CreateGuide::route('/create'),
            'edit' => Pages\EditGuide::route('/{record}/edit'),
        ];
    }
}
