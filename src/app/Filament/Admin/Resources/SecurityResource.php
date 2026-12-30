<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SecurityResource\Pages;
use App\Models\SecurityWarning;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SecurityResource extends Resource
{
    protected static ?string $model = SecurityWarning::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Security';

    protected static ?string $modelLabel = 'Security Warning';

    protected static ?string $pluralModelLabel = 'Security Warnings';

    protected static ?string $slug = 'security';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::whereNull('resolved_at')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'danger';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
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
                Section::make('Warning')
                    ->schema([
                        TextEntry::make('event_label')
                            ->label('Event'),
                        TextEntry::make('severity')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => ucfirst($state))
                            ->color(fn (string $state): string => match ($state) {
                                'high' => 'danger',
                                'medium' => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('description')
                            ->columnSpanFull(),
                        TextEntry::make('email')
                            ->label('Email')
                            ->placeholder('-'),
                        TextEntry::make('user.name')
                            ->label('User')
                            ->placeholder('-'),
                        TextEntry::make('ip_address')
                            ->label('IP Address')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Detected At')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('resolved_at')
                            ->label('Resolved At')
                            ->dateTime('d M Y H:i')
                            ->placeholder('Open'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('severity')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'high' => 'danger',
                        'medium' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('event_label')
                    ->label('Event')
                    ->searchable(query: fn ($query, string $search) => $query->where('event', 'like', "%{$search}%")),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP Address')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Detected At')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('resolved_at')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Resolved' : 'Open')
                    ->color(fn ($state): string => $state ? 'success' : 'danger')
                    ->placeholder('Open'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')
                    ->label('Event')
                    ->options(SecurityWarning::EVENTS),
                Tables\Filters\TernaryFilter::make('resolved')
                    ->label('Status')
                    ->placeholder('All')
                    ->trueLabel('Resolved')
                    ->falseLabel('Open')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('resolved_at'),
                        false: fn ($query) => $query->whereNull('resolved_at'),
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('resolve')
                    ->label('Mark Resolved')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (SecurityWarning $record): bool => $record->resolved_at === null)
                    ->requiresConfirmation()
                    ->action(function (SecurityWarning $record): void {
                        $record->update(['resolved_at' => now()]);

                        Notification::make()
                            ->title('Warning marked as resolved')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSecurity::route('/'),
            'view' => Pages\ViewSecurity::route('/{record}'),
        ];
    }
}
