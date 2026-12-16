<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    protected $fillable = ['name', 'is_group', 'created_by_user_id', 'last_message_at'];

    protected $casts = ['is_group' => 'boolean', 'last_message_at' => 'datetime'];

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_participants')->withPivot('last_read_message_id')->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->whereKey($user->id)->exists();
    }

    /** Conversación directa entre dos personas: la existente o una nueva. */
    public static function directBetween(User $a, User $b): self
    {
        $existing = self::query()->where('is_group', false)
            ->whereHas('participants', fn ($query) => $query->whereKey($a->id))
            ->whereHas('participants', fn ($query) => $query->whereKey($b->id))
            ->first();
        if ($existing) {
            return $existing;
        }
        $conversation = self::create(['is_group' => false, 'created_by_user_id' => $a->id]);
        $conversation->participants()->attach([$a->id, $b->id]);

        return $conversation;
    }

    /** Nombre que ve $viewer: el del grupo o el de la otra persona. */
    public function titleFor(User $viewer): string
    {
        if ($this->is_group) {
            return (string) $this->name;
        }

        return $this->participants->firstWhere('id', '!=', $viewer->id)?->name ?? 'Conversación';
    }

    /** Mensajes de otros que $user aún no ha visto, por conversación. */
    public static function unreadCounts(User $user): array
    {
        return ChatMessage::query()
            ->join('chat_participants as p', fn ($join) => $join->on('p.chat_conversation_id', '=', 'chat_messages.chat_conversation_id')->where('p.user_id', $user->id))
            ->whereColumn('chat_messages.id', '>', 'p.last_read_message_id')
            ->where(fn ($query) => $query->whereNull('chat_messages.user_id')->orWhere('chat_messages.user_id', '!=', $user->id))
            ->groupBy('chat_messages.chat_conversation_id')
            ->selectRaw('chat_messages.chat_conversation_id AS conversation_id, COUNT(*) AS unread')
            ->pluck('unread', 'conversation_id')->map(fn ($count) => (int) $count)->all();
    }
}
