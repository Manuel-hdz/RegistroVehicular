@php($mine = $message->user_id === $me->id)
<div class="chat-msg {{ $mine ? 'mine' : '' }}" data-id="{{ $message->id }}">
    <div class="chat-bubble">
        @unless($mine)<div class="chat-author">{{ $message->user?->name ?? 'Usuario eliminado' }}</div>@endunless
        @if($message->body)<div class="chat-body">{{ $message->body }}</div>@endif
        @if($message->attachment_path)
            @if($message->isImage())
                <a href="{{ route('chat.attachment', $message) }}" target="_blank"><img src="{{ route('chat.attachment', $message) }}" alt="{{ $message->attachment_name }}" class="chat-image" loading="lazy"></a>
            @else
                <a href="{{ route('chat.attachment', $message) }}" target="_blank" class="chat-file"><i class="bi bi-file-earmark-pdf"></i> {{ $message->attachment_name }}</a>
            @endif
        @endif
        <div class="chat-time">{{ $message->created_at->format('d/m/Y H:i') }}</div>
    </div>
</div>
