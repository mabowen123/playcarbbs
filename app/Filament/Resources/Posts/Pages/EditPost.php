<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Enums\Content\PostStatus;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openAuthor')
                ->label('查看作者')
                ->url(fn (): ?string => ContentPresentation::userUrl($this->record->user))
                ->visible(fn (): bool => (bool) $this->record->user)
                ->openUrlInNewTab(false),
            Action::make('hide')
                ->label('下架')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === PostStatus::Published
                    && (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false))
                ->action(function (): void {
                    $this->record->update(['status' => PostStatus::Hidden]);
                    $this->refreshFormData(['status']);
                }),
            Action::make('publish')
                ->label('恢复发布')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === PostStatus::Hidden
                    && (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false))
                ->action(function (): void {
                    $this->record->update(['status' => PostStatus::Published]);
                    $this->refreshFormData(['status']);
                }),
            DeleteAction::make()
                ->label('删除')
                ->visible(fn (): bool => auth('admin')->user()?->canDo(Permissions::POSTS_DELETE) ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Post $record */
        $record = $this->record;

        // 保护系统字段与结构；正文禁止后台改写
        unset(
            $data['content'],
            $data['likes_count'],
            $data['comments_count'],
            $data['reposts_count'],
            $data['type'],
            $data['repost_of_id'],
            $data['root_post_id'],
            $data['user_id'],
        );

        if (! (
            (auth('admin')->user()?->canDo(Permissions::POSTS_HIDE) ?? false)
            || (auth('admin')->user()?->canDo(Permissions::POSTS_UPDATE) ?? false)
        )) {
            unset($data['status']);
        }

        return $data;
    }
}
