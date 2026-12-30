<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChatController extends Controller
{
    /** Mensajes que se muestran al abrir una conversación; los anteriores se piden con ?antes=. */
    public const PAGE = 60;

    public function index(Request $request, ?ChatConversation $conversation = null): View
    {
        $user = $request->user();
        if ($conversation) {
            $this->authorizeParticipant($conversation, $user);
        }

        $conversations = $user->chatConversations()->with('participants:id,name')
            ->orderByDesc(DB::raw('COALESCE(chat_conversations.last_message_at, chat_conversations.created_at)'))->get();
        $unread = ChatConversation::unreadCounts($user);

        $messages = collect();
        $hasOlder = false;
        if ($conversation) {
            $before = $request->integer('antes');
            $messages = $conversation->messages()->with('user:id,name')
                ->when($before > 0, fn ($query) => $query->where('id', '<', $before))
                ->orderByDesc('id')->limit(self::PAGE + 1)->get();
            $hasOlder = $messages->count() > self::PAGE;
            $messages = $messages->take(self::PAGE)->reverse()->values();
            $this->markRead($conversation, $user);
            $unread[$conversation->id] = 0;
        }

        return view('chat.index', [
            'conversations' => $conversations,
            'current' => $conversation?->load('participants:id,name,department'),
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'unread' => $unread,
            'people' => User::query()->where('active', true)->where('chat_enabled', true)->whereKeyNot($user->id)
                ->orderBy('name')->get(['id', 'name', 'department']),
        ]);
    }

    /** Lista de conversaciones para la ventana flotante (y personas para iniciar una, si se piden). */
    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();
        $unread = ChatConversation::unreadCounts($user);
        $conversations = $user->chatConversations()->with('participants:id,name')
            ->orderByDesc(DB::raw('COALESCE(chat_conversations.last_message_at, chat_conversations.created_at)'))->limit(50)->get()
            ->map(fn (ChatConversation $conversation) => [
                'id' => $conversation->id,
                'title' => $conversation->titleFor($user),
                'group' => $conversation->is_group,
                'when' => $conversation->last_message_at?->format('d/m/Y H:i'),
                'unread' => $unread[$conversation->id] ?? 0,
                'poll' => route('chat.poll', $conversation),
                'send' => route('chat.send', $conversation),
                'url' => route('chat.show', $conversation),
            ]);

        return response()->json([
            'conversations' => $conversations,
            'unread' => array_sum($unread),
            'people' => $request->boolean('personas')
                ? User::query()->where('active', true)->where('chat_enabled', true)->whereKeyNot($user->id)->orderBy('name')->get(['id', 'name'])
                : null,
        ]);
    }

    public function startDirect(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', Rule::exists('users', 'id')->where('active', true)->where('chat_enabled', true)]],
            ['user_id.exists' => 'Esa persona no tiene el chat disponible.']);
        abort_if((int) $data['user_id'] === $request->user()->id, 422, 'Elige a otra persona.');

        $conversation = ChatConversation::directBetween($request->user(), User::findOrFail($data['user_id']));
        if ($request->expectsJson()) {
            return response()->json(['id' => $conversation->id]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'members' => ['required', 'array', 'min:1'],
            'members.*' => ['integer', Rule::exists('users', 'id')->where('active', true)->where('chat_enabled', true)],
        ], ['members.required' => 'Elige al menos a una persona para el grupo.']);

        $conversation = DB::transaction(function () use ($data, $request) {
            $conversation = ChatConversation::create(['name' => $data['name'], 'is_group' => true, 'created_by_user_id' => $request->user()->id]);
            $conversation->participants()->attach(collect($data['members'])->push($request->user()->id)->unique()->all());

            return $conversation;
        });
        app(SystemAudit::class)->record('created', 'Grupo de chat "'.$conversation->name.'" creado.', ['subject_type' => 'chat_conversations', 'subject_id' => $conversation->id]);

        return redirect()->route('chat.show', $conversation)->with('status', 'Grupo creado.');
    }

    public function addMembers(Request $request, ChatConversation $conversation): RedirectResponse
    {
        $this->authorizeParticipant($conversation, $request->user());
        abort_unless($conversation->is_group, 404);
        $data = $request->validate([
            'members' => ['required', 'array', 'min:1'],
            'members.*' => ['integer', Rule::exists('users', 'id')->where('active', true)->where('chat_enabled', true)],
        ]);
        $conversation->participants()->syncWithoutDetaching($data['members']);

        return back()->with('status', 'Personas agregadas al grupo.');
    }

    public function leave(Request $request, ChatConversation $conversation): RedirectResponse
    {
        $this->authorizeParticipant($conversation, $request->user());
        abort_unless($conversation->is_group, 404);
        $conversation->participants()->detach($request->user()->id);

        return redirect()->route('chat.index')->with('status', 'Saliste del grupo '.$conversation->name.'.');
    }

    public function send(Request $request, ChatConversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($conversation, $user);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], ['body.required_without' => 'Escribe un mensaje o adjunta un archivo.', 'attachment.mimes' => 'Solo se adjuntan fotos o PDF.']);

        $file = $request->file('attachment');
        $message = $conversation->messages()->create([
            'user_id' => $user->id,
            'body' => filled($data['body'] ?? null) ? trim($data['body']) : null,
            'attachment_path' => $file?->store('chat/'.$conversation->id, 'local'),
            'attachment_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 150) : null,
            'attachment_mime' => $file?->getMimeType(),
        ]);
        $conversation->update(['last_message_at' => $message->created_at]);
        $this->markRead($conversation, $user, $message->id);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    /** Mensajes nuevos de una conversación abierta (la pantalla la consulta cada pocos segundos). */
    public function poll(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($conversation, $user);
        $after = $request->integer('despues');
        // despues=0 (ventana recién abierta): los últimos mensajes, no los primeros de la historia.
        $messages = $after > 0
            ? $conversation->messages()->with('user:id,name')->where('id', '>', $after)->orderBy('id')->limit(100)->get()
            : $conversation->messages()->with('user:id,name')->orderByDesc('id')->limit(self::PAGE)->get()->reverse()->values();
        if ($messages->isNotEmpty()) {
            $this->markRead($conversation, $user, $messages->last()->id);
        }

        return response()->json([
            'last_id' => $messages->last()?->id,
            'html' => $messages->map(fn (ChatMessage $message) => view('chat.message', ['message' => $message, 'me' => $user])->render())->implode(''),
        ]);
    }

    /** Total de mensajes sin leer, para el aviso del encabezado. */
    public function unread(Request $request): JsonResponse
    {
        return response()->json(['unread' => array_sum(ChatConversation::unreadCounts($request->user()))]);
    }

    public function attachment(Request $request, ChatMessage $message)
    {
        $this->authorizeParticipant($message->conversation, $request->user());
        abort_unless($message->attachment_path && Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response($message->attachment_path, $message->attachment_name);
    }

    private function authorizeParticipant(ChatConversation $conversation, User $user): void
    {
        abort_unless($conversation->hasParticipant($user), 403, 'No participas en esta conversación.');
    }

    private function markRead(ChatConversation $conversation, User $user, ?int $messageId = null): void
    {
        $messageId ??= (int) $conversation->messages()->max('id');
        DB::table('chat_participants')->where('chat_conversation_id', $conversation->id)->where('user_id', $user->id)
            ->where('last_read_message_id', '<', $messageId)->update(['last_read_message_id' => $messageId]);
    }
}
