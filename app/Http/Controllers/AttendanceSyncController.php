<?php

namespace App\Http\Controllers;

use App\Services\AttendancePunchIngest;
use App\Services\SystemAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Recibe las checadas que manda la PC de la red interna (checador:enviar). Protegido con ATTENDANCE_SYNC_TOKEN. */
class AttendanceSyncController extends Controller
{
    public function last(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        return response()->json(['ultima' => DB::table('attendance_punches')->max('punched_at')]);
    }

    public function store(Request $request, AttendancePunchIngest $ingest): JsonResponse
    {
        $this->authorizeToken($request);
        $data = $request->validate([
            'checadas' => ['required', 'array', 'max:5000'],
            'checadas.*.empleado' => ['required'],
            'checadas.*.fecha' => ['required', 'string'],
            'checadas.*.hora' => ['required', 'string'],
        ]);

        $result = $ingest->store($data['checadas']);
        if ($result['stored'] > 0) {
            app(SystemAudit::class)->record('imported', $result['stored'].' checadas recibidas del reloj.', ['subject_type' => 'attendance_punches']);
        }

        return response()->json($result);
    }

    private function authorizeToken(Request $request): void
    {
        $token = (string) config('attendance.sync_token');
        abort_if($token === '' || ! hash_equals($token, (string) $request->bearerToken()), 401, 'Clave de checador inválida.');
    }
}
