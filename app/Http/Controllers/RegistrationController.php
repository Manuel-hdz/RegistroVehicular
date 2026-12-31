<?php

namespace App\Http\Controllers;

use App\Models\CostCenter;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Página pública del enlace de invitación: la persona pide su cuenta. No crea el usuario; lo decide un superadministrador. */
class RegistrationController extends Controller
{
    public function form(string $token): Response
    {
        $invitation = UserInvitation::where('token', $token)->first();

        return response()->view('auth.register', [
            'invitation' => $invitation,
            'departments' => UserController::departments(),
            'costCenters' => $invitation?->isOpen() ? CostCenter::where('active', true)->orderBy('name')->get(['id', 'name']) : collect(),
        ], $invitation ? 200 : 404);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        if (! UserInvitation::where('token', $token)->first()?->isOpen()) {
            return redirect()->route('registration.form', $token); // la página explica por qué ya no sirve
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username',
                Rule::unique('user_invitations', 'username')->where('status', UserInvitation::PENDING)],
            'cost_center_id' => ['required', Rule::exists('cost_centers', 'id')->where('active', true)],
            'department' => ['required', Rule::in(array_keys(UserController::departments()))],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ], [
            'required' => 'Falta capturar: :attribute.',
            'username.min' => 'El usuario debe tener al menos 3 caracteres.',
            'username.max' => 'El usuario debe tener 60 caracteres como máximo.',
            'username.regex' => 'El usuario solo puede llevar letras sin acento, números, punto, guion y guion bajo, sin espacios.',
            'username.unique' => 'Ese usuario ya está ocupado, elige otro.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max' => 'La contraseña debe tener 72 caracteres como máximo.',
            'password.letters' => 'La contraseña debe llevar al menos una letra.',
            'password.numbers' => 'La contraseña debe llevar al menos un número.',
        ], ['name' => 'nombre', 'username' => 'usuario', 'cost_center_id' => 'centro de costos', 'department' => 'departamento', 'password' => 'contraseña']);

        // Con bloqueo: dos envíos a la vez no pueden cambiar una solicitud ya registrada.
        DB::transaction(function () use ($token, $data) {
            $invitation = UserInvitation::where('token', $token)->lockForUpdate()->first();
            if ($invitation?->isOpen()) {
                $invitation->update($data + ['status' => UserInvitation::PENDING, 'registered_at' => now()]);
            }
        });

        return redirect()->route('registration.form', $token);
    }
}
