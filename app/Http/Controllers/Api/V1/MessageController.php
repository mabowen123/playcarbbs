<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function conversations(Request $request)
    {
        $user = $request->user();
        $list = Conversation::query()
            ->where(function ($q) use ($user) {
                $q->where('user_low_id', $user->id)->orWhere('user_high_id', $user->id);
            })
            ->with(['userLow', 'userHigh'])
            ->orderByDesc('last_message_at')
            ->paginate(20);

        $list->getCollection()->transform(function (Conversation $c) use ($user) {
            $c->unread_count = Message::query()
                ->where('conversation_id', $c->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->count();

            $c->setRelation(
                'lastMessage',
                Message::query()
                    ->where('conversation_id', $c->id)
                    ->with('sender')
                    ->orderByDesc('id')
                    ->first()
            );

            return $c;
        });

        return ConversationResource::collection($list);
    }

    public function open(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'string']]);
        $me = $request->user();
        $other = User::query()->where('username', $data['username'])->where('is_active', true)->firstOrFail();
        if ($other->id === $me->id) {
            return response()->json(['message' => '不能与自己私信'], 422);
        }

        [$low, $high] = Conversation::pairIds($me->id, $other->id);
        $conversation = Conversation::query()->firstOrCreate(
            ['user_low_id' => $low, 'user_high_id' => $high],
        )->load(['userLow', 'userHigh']);

        return response()->json([
            'data' => (new ConversationResource($conversation))->resolve(),
        ], 201);
    }

    public function messages(Request $request, int $id)
    {
        $user = $request->user();
        $conversation = Conversation::query()->findOrFail($id);
        if (! $conversation->involves($user)) {
            abort(403);
        }

        $messages = $conversation->messages()->with('sender')->orderByDesc('id')->paginate(30);

        return MessageResource::collection($messages);
    }

    public function send(Request $request, int $id)
    {
        $user = $request->user();
        $conversation = Conversation::query()->findOrFail($id);
        if (! $conversation->involves($user)) {
            abort(403);
        }

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = DB::transaction(function () use ($conversation, $user, $data) {
            $message = Message::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'body' => $data['body'],
            ]);
            $conversation->update(['last_message_at' => now()]);

            return $message->load('sender');
        });

        return response()->json([
            'data' => (new MessageResource($message))->resolve(),
        ], 201);
    }

    public function read(Request $request, int $id)
    {
        $user = $request->user();
        $conversation = Conversation::query()->findOrFail($id);
        if (! $conversation->involves($user)) {
            abort(403);
        }

        Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['data' => null, 'message' => '已读']);
    }

    public function unreadCount(Request $request)
    {
        $user = $request->user();
        $count = Message::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $user->id)
            ->whereHas('conversation', function ($q) use ($user) {
                $q->where('user_low_id', $user->id)->orWhere('user_high_id', $user->id);
            })
            ->count();

        return response()->json(['data' => ['count' => $count]]);
    }
}
