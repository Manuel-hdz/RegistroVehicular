<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Superadministrador: enciende o apaga el chat interno y decide quién lo usa. */
class ChatSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('buscar')->toString());

        return view('chat.settings', [
            'enabled' => AppSetting::chatEnabled(),
            'search' => $search,
            'users' => User::query()->where('active', true)
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")->orWhere('department', 'like', "%{$search}%")))
                ->orderBy('department')->orderBy('name')->get(['id', 'name', 'username', 'department', 'chat_enabled']),
            'disabledCount' => User::where('active', true)->where('chat_enabled', false)->count(),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        AppSetting::set(AppSetting::CHAT_ENABLED, $enabled ? '1' : '0');
        app(SystemAudit::class)->record('updated', 'Chat interno '.($enabled ? 'encendido' : 'apagado').'.', ['subject_type' => 'app_settings']);

        return back()->with('status', 'Chat interno '.($enabled ? 'encendido.' : 'apagado: nadie lo ve hasta que se vuelva a encender.'));
    }

    /** Guarda las casillas de las personas que se ven en la lista (las demás no cambian). */
    public function updateUsers(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shown' => ['required', 'array'],
            'shown.*' => ['integer'],
            'enabled' => ['nullable', 'array'],
            'enabled.*' => ['integer'],
        ]);
        $shown = collect($data['shown'])->map(fn ($id) => (int) $id);
        $enabled = collect($data['enabled'] ?? [])->map(fn ($id) => (int) $id)->intersect($shown);

        User::whereIn('id', $enabled)->update(['chat_enabled' => true]);
        $off = User::whereIn('id', $shown->diff($enabled))->update(['chat_enabled' => false]);
        app(SystemAudit::class)->record('updated', 'Chat interno: '.$enabled->count().' personas con chat y '.$off.' sin chat en la lista revisada.', ['subject_type' => 'users']);

        return back()->with('status', 'Personas con chat actualizadas.');
    }
}
