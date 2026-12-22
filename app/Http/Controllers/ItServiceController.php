<?php

namespace App\Http\Controllers;

use App\Models\DetectorFailure;
use App\Models\ItService;
use App\Services\SystemsWorkbookImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** Servicios y solicitudes que atiende Sistemas. Solo personal de Sistemas. */
class ItServiceController extends Controller
{
    public function index(Request $request): View
    {
        return view('it-services.index', [
            'services' => ItService::with(['progressNotes', 'requester:id,name'])
                ->when($request->boolean('tickets'), fn ($q) => $q->whereNotNull('requester_id'))
                ->when($request->filled('centro'), fn ($q) => $q->where('cost_center', $request->string('centro')))
                ->when($request->filled('categoria'), fn ($q) => $q->where('category', $request->string('categoria')))
                ->when($request->filled('estado'), fn ($q) => $q->where('status', $request->string('estado')))
                ->when($request->filled('buscar'), function ($q) use ($request) {
                    $like = '%'.$request->string('buscar')->trim().'%';
                    $q->where(fn ($w) => $w->where('request', 'like', $like)->orWhere('asset', 'like', $like)
                        ->orWhere('type', 'like', $like)->orWhere('responsible', 'like', $like));
                })
                ->orderByDesc('it_unread')->orderByDesc('reported_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'service' => new ItService(['reported_on' => today(), 'status' => 'Pendiente']),
            'types' => $this->types(),
            'canImport' => $this->canImport(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = ItService::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('it-services.index')->with('status', 'Servicio '.$service->folio.' registrado.');
    }

    public function edit(Request $request, ItService $service): View
    {
        if ($service->it_unread && ! $request->attributes->get('preview_user')) {
            ItService::whereKey($service->id)->toBase()->update(['it_unread' => false]);
        }

        return view('it-services.edit', ['service' => $service, 'types' => $this->types()]);
    }

    public function update(Request $request, ItService $service): RedirectResponse
    {
        $service->fill($this->validated($request));
        if ($service->requester_id && $service->isDirty('status')) {
            $service->requester_unread = true;
        }
        $service->save();

        return redirect()->route('it-services.index')->with('status', 'Servicio '.$service->folio.' actualizado.');
    }

    /** Carga única del Excel que llevaba Sistemas; solo con servicios y detectores vacíos, para no duplicar. */
    public function import(Request $request, SystemsWorkbookImport $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'max:5120']]);
        if (! $this->canImport()) {
            return back()->withErrors(['file' => 'Ya hay registros capturados: la carga del Excel solo se hace una vez, al inicio.']);
        }
        try {
            $done = $import->import($request->file('file')->getRealPath(), $request->user()->id);
        } catch (RuntimeException $e) {
            // Un error de base de datos también es RuntimeException: ese no se muestra al usuario.
            throw_if($e instanceof \PDOException, $e);

            return back()->withErrors(['file' => 'No se cargó nada. '.$e->getMessage()]);
        }

        return redirect()->route('it-services.index')->with('status',
            "Excel cargado: {$done['servicios']} servicios, {$done['detectores']} fallas de detectores".($done['procesos'] ? " y el proyecto Documentación de procesos con {$done['procesos']} departamentos." : '.'));
    }

    private function canImport(): bool
    {
        return ! ItService::whereNull('requester_id')->exists() && ! DetectorFailure::exists();
    }

    private function types(): Collection
    {
        return ItService::whereNotNull('type')->distinct()->orderBy('type')->pluck('type');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'reported_on' => ['required', 'date', 'before_or_equal:today'],
            'cost_center' => ['required', Rule::in(ItService::COST_CENTERS)],
            'category' => ['required', Rule::in(ItService::CATEGORIES)],
            'type' => ['nullable', 'string', 'max:60'],
            'asset' => ['nullable', 'string', 'max:120'],
            'request' => ['required', 'string', 'max:255'],
            'modality' => ['nullable', Rule::in(ItService::MODALITIES)],
            'action' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(ItService::STATUSES)],
            'closed_on' => ['nullable', 'required_if:status,'.ItService::RESOLVED, 'date', 'after_or_equal:reported_on', 'before_or_equal:today'],
            'responsible' => ['nullable', 'string', 'max:120'],
            'evidence' => ['nullable', 'string', 'max:5000'],
        ], ['closed_on.required_if' => 'Un servicio resuelto necesita fecha de cierre.']);
        $data['modality'] ??= ItService::defaultModality($data['category']);

        return $data;
    }
}
