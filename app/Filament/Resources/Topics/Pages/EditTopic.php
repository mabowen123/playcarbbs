<?php

namespace App\Filament\Resources\Topics\Pages;

use App\Filament\Resources\Topics\TopicResource;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTopic extends EditRecord
{
    protected static string $resource = TopicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('block')
                ->label('拉黑')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => ! $this->record->is_blocked
                    && (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false))
                ->action(function (): void {
                    $this->record->update(['is_blocked' => true]);
                    $this->refreshFormData(['is_blocked']);
                }),
            Action::make('unblock')
                ->label('取消拉黑')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => (bool) $this->record->is_blocked
                    && (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false))
                ->action(function (): void {
                    $this->record->update(['is_blocked' => false]);
                    $this->refreshFormData(['is_blocked']);
                }),
            DeleteAction::make()
                ->label('删除')
                ->visible(fn (): bool => auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['posts_count'], $data['hot_score'], $data['slug']);

        if (! (auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false)) {
            unset($data['name']);
        }

        if (! (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false)) {
            unset($data['is_blocked']);
        }

        return $data;
    }
}
