<?php

namespace App\Http\Controllers;

use App\Mail\UserInvitationMail;
use App\Models\CostCenter;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\MicrosoftDirectory;
use App\Support\FindingAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Superadministrador: invita por correo a registrarse y acepta o deniega las solicitudes. */
class UserInvitationController extends Controller
{
    /** Cada correo tarda cerca de un segundo y Microsoft 365 limita los envíos por minuto: el resto queda por enviar. */
    private const BATCH = 20;

    private const BATCH_SECONDS = 25;

    public function index(MicrosoftDirectory $directory): View
    {
        return view('users.invitations', [
            'requests' => UserInvitation::with('costCenter')->where('status', UserInvitation::PENDING)->orderBy('registered_at')->get(),
            'invitations' => UserInvitation::with('resolver')->where('status', '!=', UserInvitation::PENDING)->latest('id')->paginate(50),
            'unsent' => $this->unsent()->count(),
            'directoryEmails' => $directory->suggestions(),
            'departments' => UserController::departments(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['emails' => ['required', 'string', 'max:20000']], ['emails.required' => 'Escribe al menos un correo.']);
        $emails = FindingAlert::parse($request->input('emails'));
        foreach ($emails as $email) {
            if (Validator::make(['email' => $email], ['email' => 'email|max:190'])->fails()) {
                return back()->withInput()->withErrors(['emails' => '«'.$email.'» no es un correo válido. No se envió ninguna invitación.']);
            }
        }

        // Una persona rechazada se puede volver a invitar; las demás ya tienen invitación, solicitud o cuenta.
        $known = UserInvitation::whereIn('email', $emails)->where('status', '!=', UserInvitation::REJECTED)->pluck('email')->all();
        foreach (array_diff($emails, $known) as $email) {
            UserInvitation::create(['email' => $email, 'invited_by' => $request->user()->id] + UserInvitation::freshLink());
        }

        return back()->with('status', $this->sendUnsent()
            .($known ? ' Se omitieron por estar ya en la lista: '.implode(', ', $known).'.' : ''));
    }

    public function sendPending(): RedirectResponse
    {
        return back()->with('status', $this->sendUnsent());
    }

    public function resend(UserInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->status === UserInvitation::INVITED, 404);
        $invitation->update(['sent_at' => null] + UserInvitation::freshLink());

        return back()->with('status', $this->send($invitation)
            ? 'Invitación reenviada a '.$invitation->email.'. El enlace anterior ya no sirve.'
            : 'No se pudo enviar el correo a '.$invitation->email.'. Quedó por enviar.');
    }

    /** Anula el enlace de quien todavía no se registra. */
    public function destroy(UserInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->status === UserInvitation::INVITED, 404);
        $invitation->delete();

        return back()->with('status', 'Invitación de '.$invitation->email.' cancelada; su enlace ya no sirve.');
    }

    public function show(UserInvitation $invitation): View|RedirectResponse
    {
        if ($invitation->status !== UserInvitation::PENDING) {
            return redirect()->route('user-invitations.index')->with('status', 'Esa solicitud ya fue resuelta.');
        }

        return view('users.invitation-review', [
            'invitation' => $invitation,
            'roles' => UserController::roles(),
            'departments' => UserController::departments(),
            'costCenters' => CostCenter::where('active', true)->orderBy('name')->get(),
            'moduleOptions' => User::modulePermissionLabels(),
            'moduleCatalog' => User::modules(),
        ]);
    }

    public function accept(Request $request, UserInvitation $invitation): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:191', 'unique:users,username'],
            'role' => ['required', Rule::in(array_keys(UserController::roles()))],
            'department' => ['required', Rule::in(array_keys(UserController::departments()))],
            'cost_center_ids' => ['required', 'array', 'min:1'],
            'cost_center_ids.*' => ['integer', Rule::exists('cost_centers', 'id')->where('active', true)],
            'module_permissions' => ['nullable', 'array'],
            'module_permissions.*' => ['string', Rule::in(array_keys(User::modulePermissionLabels()))],
        ], [
            'username.unique' => 'Ese usuario ya está ocupado: cámbialo antes de aceptar. El correo de aviso le dirá con cuál entrar.',
            'cost_center_ids.required' => 'Marca al menos un centro de costos.',
        ]);

        $user = DB::transaction(function () use ($request, $invitation, $data) {
            $locked = UserInvitation::whereKey($invitation->id)->lockForUpdate()->first();
            if ($locked?->status !== UserInvitation::PENDING) {
                return null;
            }
            $user = User::create([
                'name' => $data['name'], 'username' => $data['username'], 'role' => $data['role'], 'department' => $data['department'],
                'password' => $locked->password, // ya viene cifrada; la eligió la persona, así que no es temporal
                'must_change_password' => false,
                'active' => true,
                'module_permissions' => array_values(array_unique($data['module_permissions'] ?? [])),
                'module_actions' => UserController::sanitizeModuleActions($request->input('module_actions', []), array_keys(User::modules())),
            ]);
            $user->costCenters()->sync($data['cost_center_ids']);
            $locked->update(['status' => UserInvitation::ACCEPTED, 'user_id' => $user->id, 'name' => $user->name, 'username' => $user->username,
                'password' => null, 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);

            return $user;
        });

        return $this->resolved($invitation, $user !== null, 'Usuario '.$data['username'].' creado.');
    }

    public function reject(Request $request, UserInvitation $invitation): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']]);
        $done = DB::transaction(function () use ($request, $invitation, $data) {
            $locked = UserInvitation::whereKey($invitation->id)->lockForUpdate()->first();

            return $locked?->status === UserInvitation::PENDING && $locked->update($data + ['status' => UserInvitation::REJECTED,
                'password' => null, 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);
        });

        return $this->resolved($invitation, $done, 'Solicitud denegada; no se creó ninguna cuenta.');
    }

    private function resolved(UserInvitation $invitation, bool $done, string $message): RedirectResponse
    {
        if (! $done) {
            $message = 'Esa solicitud ya había sido resuelta.';
        } else {
            $message .= $this->mail($invitation->refresh())
                ? ' Se avisó a '.$invitation->email.'.'
                : ' No se pudo enviar el aviso a '.$invitation->email.'; avísale tú.';
        }

        return redirect()->route('user-invitations.index')->with('status', $message);
    }

    private function unsent()
    {
        return UserInvitation::where('status', UserInvitation::INVITED)->whereNull('sent_at');
    }

    private function sendUnsent(): string
    {
        $started = microtime(true);
        $sent = $failed = 0;
        foreach ($this->unsent()->orderBy('id')->limit(self::BATCH)->get() as $invitation) {
            $this->send($invitation) ? $sent++ : $failed++;
            if (microtime(true) - $started > self::BATCH_SECONDS) {
                break;
            }
        }
        $left = $this->unsent()->count();

        return 'Invitaciones enviadas: '.$sent.'.'
            .($failed ? ' Fallaron '.$failed.'.' : '')
            .($left ? ' Quedan '.$left.' por enviar: pulsa «Enviar las pendientes».' : '');
    }

    private function send(UserInvitation $invitation): bool
    {
        return $this->mail($invitation) && $invitation->update(['sent_at' => now()]);
    }

    private function mail(UserInvitation $invitation): bool
    {
        try {
            Mail::to($invitation->email)->send(new UserInvitationMail($invitation));

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
