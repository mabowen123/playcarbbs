<?php

namespace App\Filament\Resources\Topics\Schemas;

use App\Models\Topic;
use App\Support\Admin\ContentPresentation;
use App\Support\Rbac\Permissions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TopicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('话题信息')
                    ->description('可改展示名与拉黑；热度/帖量由系统统计。')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('话题名')
                            ->required()
                            ->maxLength(64)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Topic::makeSlug($state));
                                }
                            })
                            ->disabled(fn (): bool => ! (auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false))
                            ->helperText(fn (?string $state): string => filled($state)
                                ? '展示为 '.ContentPresentation::topicLabel($state)
                                : '例如：改装分享、新能源、保时捷'),
                        TextInput::make('slug')
                            ->label('系统标识')
                            ->required()
                            ->maxLength(80)
                            ->disabled(fn (string $operation): bool => $operation === 'edit'
                                || ! (auth('admin')->user()?->canDo(Permissions::TOPICS_UPDATE) ?? false))
                            ->dehydrated()
                            ->helperText(fn (string $operation): string => $operation === 'edit'
                                ? '系统内部标识，编辑时锁定，避免历史关联断裂。'
                                : '创建时根据话题名自动生成，一般无需手改。')
                            ->dehydrateStateUsing(fn (?string $state, callable $get): string => filled($state)
                                ? $state
                                : Topic::makeSlug((string) $get('name'))),
                        Toggle::make('is_blocked')
                            ->label('拉黑（不进热搜 / 限制曝光）')
                            ->inline(false)
                            ->disabled(fn (): bool => ! (auth('admin')->user()?->canDo(Permissions::TOPICS_BLOCK) ?? false))
                            ->helperText('拉黑后排除热搜统计；已有帖子仍保留话题关联。'),
                        TextEntry::make('display_preview')
                            ->label('前台展示')
                            ->state(fn (?Topic $record, callable $get): string => ContentPresentation::topicLabel(
                                (string) ($get('name') ?: $record?->name ?: '话题名')
                            ))
                            ->badge()
                            ->color(fn (callable $get, ?Topic $record): string => ($get('is_blocked') ?? $record?->is_blocked)
                                ? 'danger'
                                : 'success'),
                    ]),
                Section::make('运营数据（只读）')
                    ->columns(2)
                    ->visibleOn('edit')
                    ->schema([
                        TextInput::make('posts_count')
                            ->label('关联帖数')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('系统累计，不可手改。'),
                        TextInput::make('hot_score')
                            ->label('热度分')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('由定时任务按近 24h 发帖量重算。'),
                        TextEntry::make('created_at_display')
                            ->label('创建时间')
                            ->state(fn (?Topic $record): string => $record?->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '—'),
                        TextEntry::make('updated_at_display')
                            ->label('最近更新')
                            ->state(fn (?Topic $record): string => $record?->updated_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '—'),
                    ]),
            ]);
    }
}
