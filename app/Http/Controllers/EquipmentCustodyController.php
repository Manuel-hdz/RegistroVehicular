<?php

namespace App\Http\Controllers;

use App\Mail\EquipmentCustodyAssignedMail;
use App\Mail\EquipmentCustodySignedMail;
use App\Models\EquipmentCustody;
use App\Services\MicrosoftDirectory;
use App\Support\Signature;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentCustodyController extends Controller
{
    public function index(MicrosoftDirectory $directory): View
    {
        $records = EquipmentCustody::query()
            ->with('cancelledBy')
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get();

        $types = EquipmentCustody::typeLabels();
        $recordsByType = [];

        foreach (array_keys($types) as $type) {
            $recordsByType[$type] = $records->where('equipment_type', $type)->values();
        }

        return view('equipment-custodies.index', [
            'equipmentTypes' => $types,
            'directoryEmails' => $directory->suggestions(),
            'recordsByType' => $recordsByType,
            'registeredByDefault' => request()->user()?->username ?? request()->user()?->name ?? '',
            'personnel' => \App\Models\Personnel::where('active', true)->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name', 'position', 'department']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $types = array_keys(EquipmentCustody::typeLabels());

        $data = $request->validate([
            'equipment_type' => ['required', Rule::in($types)],
            'brand' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'serial_number' => ['required', 'string', 'max:120'],
            'accessories' => ['nullable', 'string', 'max:1000'],
            'assigned_at' => ['required', 'date'],
            'responsible' => ['required', 'string', 'max:180'],
            'position' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'employee_number' => ['nullable', 'string', 'max:40'],
            'personnel_id' => ['nullable', 'integer', 'exists:personnels,id'],
            'physical_condition' => ['nullable', Rule::in(EquipmentCustody::CONDITIONS)],
            'observations' => ['nullable', 'string', 'max:1000'],
            'systems_signature' => ['nullable', 'string', 'max:500000'],
            'notification_email' => ['nullable', 'email', 'max:190'],
            'physical_record' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $user = $request->user();
        $physicalRecordPath = $this->storePhysicalRecord($request);
        $systemsSignature = Signature::store($data['systems_signature'] ?? null, 'equipment-custodies/signatures', 'sistemas');
        unset($data['physical_record'], $data['systems_signature']);

        $equipmentCustody = EquipmentCustody::create([
            ...$data,
            'sign_token' => Str::random(48),
            'systems_signature_path' => $systemsSignature,
            'registered_by_user_id' => $user?->id,
            'registered_by_username' => $user?->username ?: ($user?->name ?? 'Sistema'),
            'physical_record_path' => $physicalRecordPath,
        ]);

        $statusMessage = 'Resguardo registrado correctamente.';

        if ($equipmentCustody->notification_email) {
            $statusMessage = $this->sendForSignature($equipmentCustody)
                ? 'Resguardo registrado y enviado a firma por correo.'
                : 'Resguardo registrado, pero no se pudo enviar el correo de notificación.';
        }

        return redirect()
            ->route('equipment-custodies.index')
            ->with('status', $statusMessage);
    }

    /** Envía o reenvía el enlace de firma; sirve también para los que se registraron sin correo. */
    public function resend(Request $request, EquipmentCustody $equipmentCustody): RedirectResponse
    {
        $data = $request->validate(['notification_email' => ['required', 'email', 'max:190']]);

        if ($error = $this->closedReason($equipmentCustody)) {
            return redirect()->route('equipment-custodies.index')->withErrors(['notification_email' => $error]);
        }

        // Con otro correo el enlace anterior deja de servir: pudo llegarle a la persona equivocada.
        if (! $equipmentCustody->sign_token || $equipmentCustody->notification_email !== $data['notification_email']) {
            $equipmentCustody->update(['notification_email' => $data['notification_email'], 'sign_token' => Str::random(48)]);
        }

        return $this->sendForSignature($equipmentCustody)
            ? redirect()->route('equipment-custodies.index')->with('status', 'Resguardo '.$equipmentCustody->folio().' enviado a firma a '.$data['notification_email'].'.')
            : redirect()->route('equipment-custodies.index')->withErrors(['notification_email' => 'No se pudo enviar el correo. Intenta de nuevo en unos minutos.']);
    }

    /** Resguardo firmado en papel. Si se reemplaza, el archivo anterior se conserva en el servidor. */
    public function uploadPhysicalRecord(Request $request, EquipmentCustody $equipmentCustody): RedirectResponse
    {
        $request->validate(['physical_record' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']], [
            'physical_record.required' => 'Elige el archivo del resguardo escaneado.',
            'physical_record.mimes' => 'El resguardo escaneado debe ser PDF, JPG o PNG.',
            'physical_record.max' => 'El resguardo escaneado no debe pasar de 10 MB.',
        ]);

        if ($error = $this->closedReason($equipmentCustody)) {
            return redirect()->route('equipment-custodies.index')->withErrors(['physical_record' => $error]);
        }

        $equipmentCustody->update(['physical_record_path' => $this->storePhysicalRecord($request)]);

        return redirect()->route('equipment-custodies.index')
            ->with('status', 'Resguardo '.$equipmentCustody->folio().' escaneado guardado.');
    }

    private function closedReason(EquipmentCustody $custody): ?string
    {
        return match (true) {
            (bool) $custody->cancelled_at => 'Este resguardo está cancelado.',
            (bool) $custody->signed_at => 'Este resguardo ya se firmó en línea.',
            default => null,
        };
    }

    private function sendForSignature(EquipmentCustody $custody): bool
    {
        try {
            Mail::to($custody->notification_email)->send(new EquipmentCustodyAssignedMail($custody));

            return true;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }

    public function cancel(Request $request, EquipmentCustody $equipmentCustody): RedirectResponse
    {
        if ($equipmentCustody->cancelled_at) {
            return redirect()
                ->route('equipment-custodies.index')
                ->with('status', 'Este resguardo ya había sido cancelado.');
        }

        $equipmentCustody->update([
            'cancelled_at' => now(),
            'cancelled_by_user_id' => $request->user()?->id,
        ]);

        return redirect()
            ->route('equipment-custodies.index')
            ->with('status', 'Resguardo cancelado correctamente.');
    }

    public function exportExcel(Request $request, string $type): StreamedResponse
    {
        $type = $this->resolveTypeOrFail($type);
        $typeLabels = EquipmentCustody::typeLabels();
        $label = $typeLabels[$type];

        $rows = EquipmentCustody::query()
            ->with('cancelledBy')
            ->where('equipment_type', $type)
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="resguardos-' . Str::slug($type) . '.xls"',
        ];

        $callback = function () use ($rows, $label) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, '<html><head><meta charset="UTF-8"></head><body>');
            fwrite($out, '<table border="1" cellspacing="0" cellpadding="2">');
            fwrite($out, '<tr><th colspan="13">Resguardos de ' . e($label) . '</th></tr>');
            fwrite($out, '<tr><th>#</th><th>Marca</th><th>Modelo</th><th>Número de serie</th><th>Accesorios</th><th>Fecha</th><th>Responsable</th><th>Registro sistemas</th><th>Correo notificación</th><th>Resguardo físico</th><th>Estatus</th><th>Cancelado por</th><th>Fecha cancelación</th></tr>');

            foreach ($rows as $index => $row) {
                $status = $row->cancelled_at ? 'Cancelado' : 'Activo';
                $cells = [
                    e((string) ($index + 1)),
                    e($row->brand),
                    e($row->model),
                    e($row->serial_number),
                    e($row->accessories ?: ''),
                    e(optional($row->assigned_at)->format('d/m/Y')),
                    e($row->responsible),
                    e($row->registered_by_username),
                    e($row->notification_email ?: ''),
                    e($row->physical_record_path ? 'Adjunto' : ''),
                    e($status),
                    e($row->cancelledBy?->username ?? ''),
                    e(optional($row->cancelled_at)->format('d/m/Y H:i:s')),
                ];

                fwrite($out, '<tr><td>' . implode('</td><td>', $cells) . '</td></tr>');
            }

            fwrite($out, '</table></body></html>');
            fclose($out);
        };

        return response()->stream($callback, Response::HTTP_OK, $headers);
    }

    public function document(EquipmentCustody $equipmentCustody): View|Response
    {
        if ($equipmentCustody->signed_document_path && Storage::disk('local')->exists($equipmentCustody->signed_document_path)) {
            return response(Storage::disk('local')->get($equipmentCustody->signed_document_path), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return view('equipment-custodies.document', ['custody' => $equipmentCustody, 'signing' => false]);
    }

    /** Página pública: el responsable abre el enlace del correo, revisa el resguardo y firma. */
    public function signForm(string $token): View
    {
        $custody = $this->custodyByToken($token);

        return view('equipment-custodies.document', ['custody' => $custody, 'signing' => ! $custody->signed_at]);
    }

    public function sign(Request $request, string $token): RedirectResponse
    {
        $custody = $this->custodyByToken($token);
        if ($custody->signed_at) {
            return redirect()->route('equipment-custodies.sign', $token);
        }

        $request->validate([
            'signature' => ['required', 'string', 'max:500000'],
            'accept' => ['accepted'],
        ], ['signature.required' => 'Dibuja tu firma antes de enviar.', 'accept.accepted' => 'Debes aceptar las condiciones del resguardo.']);

        $path = Signature::store($request->input('signature'), 'equipment-custodies/signatures', 'responsable-'.$custody->id);
        if (! $path) {
            return back()->withErrors(['signature' => 'No se pudo leer la firma, vuelve a dibujarla.']);
        }

        $custody->update(['signature_path' => $path, 'signed_at' => now(), 'signed_ip' => $request->ip()]);

        // Formato firmado fijo: una copia del documento tal como quedó al firmar, aunque después cambie el registro.
        $documentPath = 'equipment-custodies/signed/resguardo-'.$custody->folio().'-'.Str::uuid().'.html';
        Storage::disk('local')->put($documentPath, view('equipment-custodies.document', ['custody' => $custody, 'signing' => false])->render());
        $custody->update(['signed_document_path' => $documentPath]);

        try {
            Mail::to(config('mail.from.address'))->send(new EquipmentCustodySignedMail($custody));
        } catch (\Throwable $exception) {
            report($exception); // la firma ya quedó guardada; solo falló el aviso
        }

        return redirect()->route('equipment-custodies.sign', $token)->with('status', 'Resguardo firmado. Gracias.');
    }

    private function custodyByToken(string $token): EquipmentCustody
    {
        return EquipmentCustody::query()->where('sign_token', $token)->whereNull('cancelled_at')->firstOrFail();
    }

    public function physicalRecord(EquipmentCustody $equipmentCustody): BinaryFileResponse
    {
        if (!$equipmentCustody->physical_record_path) {
            abort(404);
        }

        if (!Storage::disk('local')->exists($equipmentCustody->physical_record_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($equipmentCustody->physical_record_path));
    }

    private function storePhysicalRecord(Request $request): ?string
    {
        if (!$request->hasFile('physical_record')) {
            return null;
        }

        $extension = $request->file('physical_record')->getClientOriginalExtension();
        $fileName = 'custody-' . Str::uuid()->toString() . '.' . $extension;
        $request->file('physical_record')->storeAs('equipment-custodies/physical-records', $fileName, 'local');

        return 'equipment-custodies/physical-records/' . $fileName;
    }

    private function resolveTypeOrFail(string $type): string
    {
        $normalized = Str::lower(trim($type));
        if (!array_key_exists($normalized, EquipmentCustody::typeLabels())) {
            abort(404);
        }

        return $normalized;
    }
}
