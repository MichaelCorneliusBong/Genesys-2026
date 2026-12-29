<?php

namespace App\Filament\Admin\Resources\ApprovalResource\Pages;

use App\Filament\Admin\Resources\ApprovalResource;
use App\Models\Deck;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewApproval extends ViewRecord
{
    protected static string $resource = ApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve Deck')
                ->modalDescription('This deck will be visible on the website and can be bookmarked by users.')
                ->modalSubmitActionLabel('Approve')
                ->action(function (Deck $record) {
                    ApprovalResource::approveDeck($record);

                    $this->redirect(ApprovalResource::getUrl('index'));
                }),

            Actions\Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Reject Deck')
                ->modalDescription('This deck stays private. The owner can edit it and publish it again.')
                ->modalSubmitActionLabel('Reject')
                ->action(function (Deck $record) {
                    ApprovalResource::rejectDeck($record);

                    $this->redirect(ApprovalResource::getUrl('index'));
                }),

            Actions\Action::make('back')
                ->label('Back to Approvals')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(ApprovalResource::getUrl('index')),
        ];
    }
}
