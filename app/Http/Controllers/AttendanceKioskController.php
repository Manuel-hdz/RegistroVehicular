<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDevice;
use App\Models\AttendancePunch;
use App\Models\Personnel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

/**
 * Checador web. RH da de alta cada dispositivo y lo activa abriendo un enlace de un solo uso en él;
 * desde entonces ese dispositivo (y solo ese) puede registrar checadas sin iniciar sesión.
 */
class AttendanceKioskController extends Controller
{
    /** Una checada guardada sin conexión se acepta hasta estos días después. */
    private const OFFLINE_DAYS = 7;

    private const INVALID_LINK = 'El enlace de activación no es válido, ya se usó o venció. Pide uno nuevo a Recursos Humanos.';

    public function devices(Request $request): View
    {
        return view('attendance.devices', [
            'devices' => AttendanceDevice::withCount([
                'punches as today_count' => fn ($q) => $q->where('punched_at', '>=', today()),
                'punches as today_photo_count' => fn ($q) => $q->where('punched_at', '>=', today())->whereNotNull('photo_path'),
            ])
                ->orderBy('name')->get(),
            'canEdit' => $request->user()->canPerform('rrhh', 'personal'),
        ]);
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']], ['name.required' => 'Escribe el nombre del dispositivo.']);
        $device = AttendanceDevice::create(['name' => trim($data['name']), 'created_by' => $request->user()->id]);

        return $this->withLink($device);
    }

    public function newLink(AttendanceDevice $device): RedirectResponse
    {
        return $this->withLink($device);
    }

    public function revoke(AttendanceDevice $device): RedirectResponse
    {
        $device->revoke();

        return back()->with('status', 'Dispositivo '.$device->name.' revocado: ya no puede registrar checadas.');
    }

    /** Solo muestra el botón: las vistas previas de WhatsApp o del correo abren el enlace y no deben gastarlo. */
    public function activationForm(string $token): View
    {
        $device = AttendanceDevice::findByActivationToken($token);

        return view('attendance.kiosk-blocked', $device
            ? ['device' => $device, 'token' => $token, 'message' => 'Vas a activar este dispositivo como checador "'.$device->name.'".']
            : ['message' => self::INVALID_LINK]);
    }

    public function activate(string $token): RedirectResponse|View
    {
        $device = AttendanceDevice::findByActivationToken($token);
        if (! $device) {
            return view('attendance.kiosk-blocked', ['message' => self::INVALID_LINK]);
        }

        $secret = $device->activate();

        return redirect()->route('attendance.kiosk')
            ->withCookie(Cookie::forever(AttendanceDevice::COOKIE, $secret, null, null, null, true, false, 'strict'));
    }

    public function kiosk(Request $request): View|\Illuminate\Http\Response
    {
        $device = $this->device($request);
        if (! $device) {
            return response()->view('attendance.kiosk-blocked', ['message' => 'Este dispositivo no está autorizado como checador. Recursos Humanos debe activarlo.'], 403);
        }

        return view('attendance.kiosk', ['device' => $device]);
    }

    public function punch(Request $request): JsonResponse
    {
        $device = $this->device($request);
        if (! $device) {
            return response()->json(['ok' => false, 'mensaje' => 'DISPOSITIVO NO AUTORIZADO'], 403);
        }

        $data = $request->validate([
            'numero' => ['required', 'string', 'max:50'],
            'en' => ['nullable', 'integer'], // milisegundos; solo en checadas guardadas sin conexión
            'foto' => ['nullable', 'string', 'max:1500000'], // data URI JPEG de la cámara
        ]);

        $at = now();
        if (isset($data['en'])) {
            $at = Carbon::createFromTimestampMs($data['en'])->setTimezone(config('app.timezone'));
            if ($at->gt(now()->addMinutes(5)) || $at->lt(now()->subDays(self::OFFLINE_DAYS))) {
                return response()->json(['ok' => false, 'mensaje' => 'FECHA FUERA DE RANGO'], 422);
            }
        }

        $number = trim($data['numero']);
        $person = Personnel::where('employee_number', $number)->where('active', true)->first();
        if (! $person) {
            return response()->json(['ok' => false, 'mensaje' => 'NO VERIFICADO'], 422);
        }

        $punch = AttendancePunch::firstOrCreate(
            ['employee_number' => $person->employee_number, 'punched_at' => $at->copy()->startOfSecond()],
            ['personnel_id' => $person->id, 'source' => 'dispositivo', 'attendance_device_id' => $device->id],
        );
        if ($punch->wasRecentlyCreated && ($jpeg = $this->jpeg($data['foto'] ?? null))) {
            $path = 'attendance/photos/'.$at->format('Y-m').'/'.Str::slug($person->employee_number).'-'.Str::uuid().'.jpg';
            Storage::disk('local')->put($path, $jpeg);
            $punch->update(['photo_path' => $path]);
        }

        $photo = $person->photoFile();

        return response()->json([
            'ok' => true,
            'nombre' => $person->full_name,
            'fecha' => $at->format('d/m/Y'),
            'hora' => $at->format('H:i:s'),
            'foto' => $photo && filesize($photo) <= 2 * 1024 * 1024
                ? 'data:'.(mime_content_type($photo) ?: 'image/jpeg').';base64,'.base64_encode((string) file_get_contents($photo))
                : null,
        ]);
    }

    public function photo(AttendancePunch $punch): BinaryFileResponse
    {
        abort_unless($punch->photo_path && Storage::disk('local')->exists($punch->photo_path), 404);

        return response()->file(Storage::disk('local')->path($punch->photo_path));
    }

    /** Bytes del JPEG de un data URI de la cámara, o null si no es una imagen JPEG válida. */
    private function jpeg(?string $dataUri): ?string
    {
        $prefix = 'data:image/jpeg;base64,';
        if (! $dataUri || ! str_starts_with($dataUri, $prefix)) {
            return null;
        }
        $bytes = base64_decode(substr($dataUri, strlen($prefix)), true);

        return $bytes !== false && str_starts_with($bytes, "\xFF\xD8") && @getimagesizefromstring($bytes) ? $bytes : null;
    }

    private function device(Request $request): ?AttendanceDevice
    {
        $device = AttendanceDevice::findBySecret($request->cookie(AttendanceDevice::COOKIE));
        if ($device && (! $device->last_seen_at || $device->last_seen_at->lt(now()->subMinutes(10)))) {
            $device->forceFill(['last_seen_at' => now()])->save();
        }

        return $device;
    }

    private function withLink(AttendanceDevice $device): RedirectResponse
    {
        return redirect()->route('attendance.devices')
            ->with('status', 'Abre este enlace en el dispositivo '.$device->name.' dentro de las próximas '.AttendanceDevice::ACTIVATION_HOURS.' horas. Solo sirve una vez.')
            ->with('activation_link', route('attendance.kiosk.activate', $device->newActivationToken()));
    }
}
