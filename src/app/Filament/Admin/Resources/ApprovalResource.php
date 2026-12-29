<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ApprovalResource\Pages;
use App\Models\Deck;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApprovalResource extends Resource
{
    protected static ?string $model = Deck::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'Genesys';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Approval';

    protected static ?string $modelLabel = 'Deck Approval';

    protected static ?string $pluralModelLabel = 'Approvals';

    protected static ?string $slug = 'approvals';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('approval_status', Deck::STATUS_PENDING);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'warning';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Deck Info')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Deck Name'),

                        TextEntry::make('author')
                            ->label('Author'),

                        TextEntry::make('user.email')
                            ->label('User Email'),

                        TextEntry::make('archetype.name')
                            ->label('Archetype'),

                        TextEntry::make('difficulty')
                            ->badge(),

                        TextEntry::make('submitted_at')
                            ->label('Submitted At')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('total_genesys_points')
                            ->label('Total Genesys Points')
                            ->suffix(' GP'),

                        TextEntry::make('description')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Cards')
                    ->schema([
                        ViewEntry::make('cards')
                            ->view('filament.approval-cards')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('author')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('User Email')
                    ->searchable(),

                Tables\Columns\TextColumn::make('archetype.name')
                    ->label('Archetype')
                    ->searchable(),

                Tables\Columns\TextColumn::make('difficulty')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Submitted At')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('submitted_at')
            ->recordUrl(fn (Deck $record): string => static::getUrl('view', ['record' => $record]))
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Review'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApprovals::route('/'),
            'view' => Pages\ViewApproval::route('/{record}'),
        ];
    }

    public static function approveDeck(Deck $deck): void
    {
        $deck->update([
            'approval_status' => Deck::STATUS_APPROVED,
            'is_active' => true,
            'reviewed_at' => now(),
        ]);

        Notification::make()
            ->title('Deck approved')
            ->body($deck->name . ' is now published on the website.')
            ->success()
            ->send();
    }

    public static function rejectDeck(Deck $deck): void
    {
        $deck->update([
            'approval_status' => Deck::STATUS_REJECTED,
            'reviewed_at' => now(),
        ]);

        Notification::make()
            ->title('Deck rejected')
            ->body($deck->name . ' was rejected and stays private.')
            ->danger()
            ->send();
    }
}
