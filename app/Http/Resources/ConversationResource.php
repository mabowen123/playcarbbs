<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Conversation */
class ConversationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $user = $request->user();
        $other = $this->otherUser($user);

        return [
            'id' => $this->id,
            'other_user' => new UserSummaryResource($other),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'unread_count' => $this->when(isset($this->unread_count), $this->unread_count),
            'last_message' => $this->when(
                $this->relationLoaded('lastMessage') && $this->lastMessage,
                fn () => new MessageResource($this->lastMessage)
            ),
        ];
    }
}
