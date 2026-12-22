<?php

namespace App\Http\Controllers;

use App\Models\DetectorFailure;
use App\Models\ItService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Avances y cierre de los reportes de Sistemas (servicios y fallas de detectores). */
class SystemsProgressController extends Controller
{
    public function service(Request $request, ItService $service): RedirectResponse
    {
        return $this->store($request, $service, 'reported_on', 'Servicio '.$service->folio);
    }

    public function detector(Request $request, DetectorFailure $failure): RedirectResponse
    {
        return $this->store($request, $failure, 'failed_on', 'Detector '.$failure->serial);
    }

    private function store(Request $request, ItService|DetectorFailure $report, string $startedOn, string $label): RedirectResponse
    {
        $complete = $request->boolean('complete');
        $data = $request->validate([
            'noted_on' => ['nullable', 'date', 'after_or_equal:'.$report->$startedOn->toDateString(), 'before_or_equal:today'],
            'note' => [$complete ? 'nullable' : 'required', 'string', 'max:5000'],
            'new_status' => [$complete ? 'nullable' : 'required', Rule::in($report::openStatuses())],
        ], ['noted_on.after_or_equal' => 'La fecha no puede ser anterior a la del reporte.'], ['noted_on' => 'fecha', 'note' => 'avance', 'new_status' => 'estado']);

        $date = $data['noted_on'] ?? today()->toDateString();
        $status = $complete ? $report::COMPLETED : $data['new_status'];

        $saved = DB::transaction(function () use ($request, $report, $complete, $data, $date, $status) {
            $report = $report::lockForUpdate()->findOrFail($report->id);
            if ($report->isClosed()) {
                return false;
            }
            $report->progressNotes()->create(['noted_on' => $date, 'note' => $data['note'] ?? 'Marcado como completo.', 'status' => $status, 'user_id' => $request->user()->id]);
            $report->update(['status' => $status, 'closed_on' => $complete ? $date : null]
                + ($report instanceof ItService && $report->requester_id ? ['it_unread' => false, 'requester_unread' => true] : []));

            return true;
        });

        return back()->with('status', $label.match (true) {
            ! $saved => ' ya estaba cerrado: para reabrirlo, cambia su estado en Editar.',
            $complete => ' marcado como '.mb_strtolower($status).'.',
            default => ': avance registrado.',
        });
    }
}
