<?php

namespace App\Http\Controllers;

use App\Mail\FindingAlertMail;
use App\Models\AppSetting;
use App\Services\SystemAudit;
use App\Support\FindingAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Superadministrador: a qué correos llega cada aviso. */
class NotificationSettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.notifications', ['emails' => array_map(fn ($kind) => implode(', ', FindingAlert::recipients($kind)), array_combine(array_keys(FindingAlert::KINDS), array_keys(FindingAlert::KINDS)))]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['emails' => ['required', 'array'], 'emails.*' => ['nullable', 'string', 'max:1000']]);
        $lists = [];
        foreach (FindingAlert::KINDS as $kind => [$title]) {
            $lists[$kind] = FindingAlert::parse($request->input('emails.'.$kind));
            foreach ($lists[$kind] as $email) {
                if (Validator::make(['email' => $email], ['email' => 'email'])->fails()) {
                    return back()->withInput()->withErrors(['emails.'.$kind => $title.': «'.$email.'» no es un correo válido.']);
                }
            }
        }
        foreach ($lists as $kind => $list) {
            if ($list !== FindingAlert::recipients($kind)) {
                AppSetting::set(FindingAlert::settingKey($kind), implode(',', $list));
                app(SystemAudit::class)->record('updated', 'Notificaciones, '.FindingAlert::KINDS[$kind][0].': '.(implode(', ', $list) ?: 'sin correos (apagado)').'.', ['subject_type' => 'app_settings']);
            }
        }

        return back()->with('status', 'Notificaciones guardadas.');
    }

    /** Correo de prueba a los destinatarios guardados; aquí sí se espera el resultado para mostrarlo. */
    public function test(string $kind): RedirectResponse
    {
        abort_unless(isset(FindingAlert::KINDS[$kind]), 404);
        if (! $to = FindingAlert::recipients($kind)) {
            return back()->withErrors(['emails.'.$kind => 'Guarda primero al menos un correo.']);
        }
        try {
            Mail::to($to)->send(new FindingAlertMail('Prueba: '.FindingAlert::KINDS[$kind][0], ['Mensaje' => 'Si recibes este correo, los avisos de este tipo llegarán aquí.'], []));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['emails.'.$kind => 'No se pudo enviar el correo de prueba. Revisa la configuración de correo del servidor.']);
        }

        return back()->with('status', 'Correo de prueba enviado a '.implode(', ', $to).'.');
    }
}
