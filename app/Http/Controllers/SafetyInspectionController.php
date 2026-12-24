<?php

namespace App\Http\Controllers;

use App\Models\SafetyFinding;
use App\Support\FindingAlert;
use App\Models\SafetyInspection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Recorridos de seguridad con sus anomalías; cada anomalía se cierra al corregirse. */
class SafetyInspectionController extends Controller
{
    private const PHOTO_RULES = ['nullable', 'image', 'max:8192'];

    private const PHOTO_MESSAGES = [
        'image' => 'El archivo debe ser una foto (JPG, PNG o WebP).',
        'correction_photo.max' => 'La foto pesa más de 8 MB.',
        'findings.*.photo.max' => 'La foto pesa más de 8 MB.',
        'findings.*.correction_photo.max' => 'La foto pesa más de 8 MB.',
        'uploaded' => 'La foto no se pudo subir. Intenta con una más ligera.',
    ];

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

        $this->alertNew($inspection, $inspection->findings()->get());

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
        $before = $inspection->findings()->pluck('id');
        DB::transaction(function () use ($inspection, $data) {
            $inspection->update($data);
            $this->syncFindings($inspection, $data['findings']);
        });

        $this->alertNew($inspection, $inspection->findings()->whereNotIn('id', $before)->get());

        return redirect()->route('safety.inspections.show', $inspection)->with('status', 'Recorrido actualizado.');
    }

    /** Un solo correo con todas las anomalías nuevas del recorrido (Configuración › Notificaciones). */
    private function alertNew(SafetyInspection $inspection, \Illuminate\Support\Collection $findings): void
    {
        if ($findings->isEmpty()) {
            return;
        }
        $total = $findings->count();
        FindingAlert::send(FindingAlert::SAFETY, 'Seguridad: '.$total.($total === 1 ? ' hallazgo nuevo' : ' hallazgos nuevos').' en '.$inspection->folio, [
            'Recorrido' => $inspection->folio.' · '.$inspection->inspected_on->format('d/m/Y'), 'Lo hizo' => $inspection->responsible,
        ] + $findings->values()->mapWithKeys(fn (SafetyFinding $f, $i) => ['Hallazgo '.($i + 1) => implode("\n", array_filter([
            implode(' · ', array_filter([$f->area, $f->place])), $f->finding, $f->responsible ? 'Responsable: '.$f->responsible : null,
            $f->due_on ? 'Fecha compromiso: '.$f->due_on->format('d/m/Y') : null, $f->closed_on ? 'Ya corregido' : null,
        ]))])->all(), ['Ver el recorrido' => route('safety.inspections.show', $inspection)]);
    }

    public function closeFinding(Request $request, SafetyFinding $finding): RedirectResponse
    {
        $data = $request->validate(['correction' => ['required', 'string', 'max:2000'], 'correction_photo' => self::PHOTO_RULES],
            ['correction.required' => 'Describe cómo se corrigió.'] + self::PHOTO_MESSAGES);
        $finding->update($this->storePhotos($data) + ['closed_on' => now()->toDateString()]);

        return back()->with('status', 'Anomalía cerrada.');
    }

    public function photo(SafetyFinding $finding, string $side): StreamedResponse
    {
        $path = $side === 'anomalia' ? $finding->photo_path : $finding->correction_photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /** Guarda las fotos enviadas y las cambia por su ruta; sin foto nueva se conserva la anterior. */
    private function storePhotos(array $values): array
    {
        foreach (['photo', 'correction_photo'] as $field) {
            if ($values[$field] ?? null) {
                $values[$field.'_path'] = $values[$field]->store('safety/photos', 'local');
            }
            unset($values[$field]);
        }

        return $values;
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
            'findings.*.photo' => self::PHOTO_RULES,
            'findings.*.correction_photo' => self::PHOTO_RULES,
        ], self::PHOTO_MESSAGES) + ['findings' => []];
    }

    /** Actualiza las anomalías enviadas, crea las nuevas y borra las que se quitaron del formulario; las filas sin texto se ignoran. */
    private function syncFindings(SafetyInspection $inspection, array $rows): void
    {
        $keep = [];
        foreach (array_filter($rows, fn ($r) => filled($r['finding'] ?? null)) as $row) {
            $values = $this->storePhotos(array_intersect_key($row, array_flip(['area', 'place', 'finding', 'photo', 'responsible', 'due_on', 'correction', 'correction_photo'])));
            $finding = $inspection->findings()->whereKey($row['id'] ?? 0)->first();
            // Con corrección anotada la anomalía queda cerrada; se conserva la fecha original si ya lo estaba.
            $values['closed_on'] = filled($row['correction'] ?? null) ? ($finding?->closed_on ?? now()->toDateString()) : null;
            $finding ? $finding->update($values) : $finding = $inspection->findings()->create($values);
            $keep[] = $finding->id;
        }
        $inspection->findings()->whereNotIn('id', $keep)->get()->each->delete(); // uno por uno para que se borren sus fotos
    }
}
