<?php

namespace App\Http\Controllers;

use App\Models\SafetyFinding;
use App\Models\SafetyInspection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Recorridos de seguridad con sus anomalías; cada anomalía se cierra al corregirse. */
class SafetyInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $open = fn ($q) => $q->whereNull('closed_on');

        return view('safety.inspections.index', [
            'inspections' => SafetyInspection::withCount(['findings', 'findings as open_count' => $open])
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', '%'.$request->q.'%')
                    ->orWhere('responsible', 'like', '%'.$request->q.'%')
                    ->orWhereHas('findings', fn ($f) => $f->where('finding', 'like', '%'.$request->q.'%')->orWhere('area', 'like', '%'.$request->q.'%'))))
                ->when($request->boolean('abiertas'), fn ($q) => $q->whereHas('findings', $open))
                ->orderByDesc('inspected_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'openTotal' => SafetyFinding::whereNull('closed_on')->count(),
            'canEdit' => $request->user()->canPerform('seguridad', 'recorridos'),
        ]);
    }

    public function create(): View
    {
        return view('safety.inspections.form', ['inspection' => new SafetyInspection(['inspected_on' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $inspection = DB::transaction(function () use ($data, $request) {
            $inspection = SafetyInspection::create($data + ['folio' => SafetyInspection::nextFolio(now()->parse($data['inspected_on'])), 'user_id' => $request->user()->id]);
            $this->syncFindings($inspection, $data['findings']);

            return $inspection;
        });

        return redirect()->route('safety.inspections.show', $inspection)->with('status', 'Recorrido '.$inspection->folio.' registrado.');
    }

    public function show(Request $request, SafetyInspection $inspection): View
    {
        return view('safety.inspections.show', ['inspection' => $inspection->load('findings'), 'canEdit' => $request->user()->canPerform('seguridad', 'recorridos')]);
    }

    public function edit(SafetyInspection $inspection): View
    {
        return view('safety.inspections.form', ['inspection' => $inspection->load('findings')]);
    }

    public function update(Request $request, SafetyInspection $inspection): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($inspection, $data) {
            $inspection->update($data);
            $this->syncFindings($inspection, $data['findings']);
        });

        return redirect()->route('safety.inspections.show', $inspection)->with('status', 'Recorrido actualizado.');
    }

    public function closeFinding(Request $request, SafetyFinding $finding): RedirectResponse
    {
        $data = $request->validate(['correction' => ['required', 'string', 'max:2000']], ['correction.required' => 'Describe cómo se corrigió.']);
        $finding->update($data + ['closed_on' => now()->toDateString()]);

        return back()->with('status', 'Anomalía cerrada.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'inspected_on' => ['required', 'date', 'before_or_equal:today'],
            'responsible' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'findings' => ['required', 'array', 'min:1'],
            'findings.*.id' => ['nullable', 'integer'],
            'findings.*.area' => ['nullable', 'string', 'max:80'],
            'findings.*.place' => ['nullable', 'string', 'max:80'],
            'findings.*.finding' => ['nullable', 'string', 'max:2000'],
            'findings.*.responsible' => ['nullable', 'string', 'max:120'],
            'findings.*.due_on' => ['nullable', 'date'],
            'findings.*.correction' => ['nullable', 'string', 'max:2000'],
        ]) + ['findings' => []];
    }

    /** Actualiza las anomalías enviadas, crea las nuevas y borra las que se quitaron del formulario; las filas sin texto se ignoran. */
    private function syncFindings(SafetyInspection $inspection, array $rows): void
    {
        $keep = [];
        foreach (array_filter($rows, fn ($r) => filled($r['finding'] ?? null)) as $row) {
            $values = array_intersect_key($row, array_flip(['area', 'place', 'finding', 'responsible', 'due_on', 'correction']));
            $finding = $inspection->findings()->whereKey($row['id'] ?? 0)->first();
            // Con corrección anotada la anomalía queda cerrada; se conserva la fecha original si ya lo estaba.
            $values['closed_on'] = filled($row['correction'] ?? null) ? ($finding?->closed_on ?? now()->toDateString()) : null;
            $finding ? $finding->update($values) : $finding = $inspection->findings()->create($values);
            $keep[] = $finding->id;
        }
        $inspection->findings()->whereNotIn('id', $keep)->delete();
    }
}
