<?php

namespace App\Http\Controllers;

use App\Mail\FindingAlertMail;
use App\Models\AppSetting;
use App\Services\MicrosoftDirectory;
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
    public function index(MicrosoftDirectory $directory): View
    {
        $kinds = FindingAlert::kinds();

        return view('admin.notifications', [
            'kinds' => $kinds,
            'directoryEmails' => $directory->suggestions(),
            'emails' => collect($kinds)->map(fn ($info, $kind) => implode("\n", FindingAlert::recipients($kind)))->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['emails' => ['required', 'array'], 'emails.*' => ['nullable', 'string', 'max:1000']]);
        $kinds = FindingAlert::kinds();
        $lists = [];
        foreach ($kinds as $kind => [$title]) {
            // Un almacén dado de alta con la pantalla ya abierta no viene en el formulario: no se toca.
            if (! $request->has('emails.'.$kind)) {
                continue;
            }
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
                app(SystemAudit::class)->record('updated', 'Notificaciones, '.$kinds[$kind][0].': '.(implode(', ', $list) ?: 'sin correos (apagado)').'.', ['subject_type' => 'app_settings']);
            }
        }

        return back()->with('status', 'Notificaciones guardadas.');
    }

    /** Correo de prueba a los destinatarios guardados; aquí sí se espera el resultado para mostrarlo. */
    public function test(string $kind): RedirectResponse
    {
        $kinds = FindingAlert::kinds();
        abort_unless(isset($kinds[$kind]), 404);
        if (! $to = FindingAlert::recipients($kind)) {
            return back()->withErrors(['emails.'.$kind => 'Guarda primero al menos un correo.']);
        }
        try {
            Mail::to($to)->send(new FindingAlertMail('Prueba: '.$kinds[$kind][0], ['Mensaje' => 'Si recibes este correo, los avisos de este tipo llegarán aquí.'], []));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['emails.'.$kind => 'No se pudo enviar el correo de prueba. Revisa la configuración de correo del servidor.']);
        }

        return back()->with('status', 'Correo de prueba enviado a '.implode(', ', $to).'.');
    }
}
