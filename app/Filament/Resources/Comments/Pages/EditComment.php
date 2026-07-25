<?php

namespace App\Filament\Resources\Comments\Pages;

use App\Enums\Content\CommentStatus;
use App\Filament\Resources\Comments\CommentResource;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditComment extends EditRecord
{
    protected static string $resource = CommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openPost')
                ->label('查看帖子')
                ->url(fn (): ?string => ContentPresentation::postUrl($this->record->post))
                ->visible(fn (): bool => (bool) $this->record->post),
            Action::make('openUser')
                ->label('查看用户')
                ->url(fn (): ?string => ContentPresentation::userUrl($this->record->user))
                ->visible(fn (): bool => (bool) $this->record->user),
            Action::make('hide')
                ->label('隐藏')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === CommentStatus::Published
                    && (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false))
                ->action(function (): void {
                    $this->record->update(['status' => CommentStatus::Hidden]);
                    $this->refreshFormData(['status']);
                }),
            Action::make('publish')
                ->label('恢复')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === CommentStatus::Hidden
                    && (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false))
                ->action(function (): void {
                    $this->record->update(['status' => CommentStatus::Published]);
                    $this->refreshFormData(['status']);
                }),
            DeleteAction::make()
                ->label('删除')
                ->visible(fn (): bool => auth('admin')->user()?->canDo(Permissions::COMMENTS_DELETE) ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset(
            $data['content'],
            $data['post_id'],
            $data['user_id'],
            $data['parent_id'],
            $data['root_id'],
            $data['path'],
            $data['depth'],
            $data['likes_count'],
            $data['replies_count'],
        );

        if (! (auth('admin')->user()?->canDo(Permissions::COMMENTS_HIDE) ?? false)) {
            unset($data['status']);
        }

        return $data;
    }
}
