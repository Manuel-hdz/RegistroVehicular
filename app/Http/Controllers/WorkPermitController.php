<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\WorkPermit;
use App\Support\Signature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Permisos para trabajos de riesgo (alturas, flama, espacios confinados, eléctrico y maniobras). */
class WorkPermitController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('estado')->toString();

        return view('safety.permits.index', [
            'permits' => WorkPermit::query()
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', '%'.$request->q.'%')->orWhere('place', 'like', '%'.$request->q.'%')
                    ->orWhere('description', 'like', '%'.$request->q.'%')->orWhere('supervisor', 'like', '%'.$request->q.'%')->orWhere('contractor', 'like', '%'.$request->q.'%')))
                ->when($request->filled('tipo'), fn ($q) => $q->whereJsonContains('types', $request->string('tipo')->toString()))
                ->when(isset(WorkPermit::STATUSES[$status]), fn ($q) => $q->where('status', $status))
                ->when($status === 'vigente', fn ($q) => $q->active())
                ->when($status === 'vencido', fn ($q) => $q->expired())
                ->orderByDesc('starts_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'expired' => WorkPermit::expired()->count(),
            'canEdit' => $request->user()->canPerform('seguridad', 'permisos'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new WorkPermit(['types' => [], 'workers' => [], 'checklist' => [], 'starts_at' => now()->startOfHour()->addHour(), 'ends_at' => now()->startOfHour()->addHours(9)]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $permit = DB::transaction(fn () => WorkPermit::create($data + ['folio' => WorkPermit::nextFolio(now()), 'status' => WorkPermit::DRAFT, 'user_id' => $request->user()->id]));

        return redirect()->route('safety.permits.show', $permit)->with('status', 'Permiso '.$permit->folio.' guardado. Falta autorizarlo.');
    }

    public function show(Request $request, WorkPermit $permit): View
    {
        return view('safety.permits.show', [
            'permit' => $permit->load(['user:id,name', 'authorizer:id,name']),
            'canEdit' => $request->user()->canPerform('seguridad', 'permisos'),
            'canAuthorize' => $request->user()->canPerform('seguridad', 'autorizar_permisos'),
        ]);
    }

    public function edit(WorkPermit $permit): View
    {
        $this->only($permit, WorkPermit::DRAFT);

        return $this->form($permit);
    }

    public function update(Request $request, WorkPermit $permit): RedirectResponse
    {
        $data = $this->validated($request);
        $this->change($permit, WorkPermit::DRAFT, fn (WorkPermit $permit) => $permit->update($data));

        return redirect()->route('safety.permits.show', $permit)->with('status', 'Permiso actualizado.');
    }

    public function authorizePermit(Request $request, WorkPermit $permit): RedirectResponse
    {
        $this->change($permit, WorkPermit::DRAFT, function (WorkPermit $permit) use ($request) {
            if ($blockers = $permit->blockers()) {
                throw ValidationException::withMessages(['permit' => $blockers]);
            }
            $signature = Signature::store($request->input('signature'), 'safety/permits', $permit->folio)
                ?? throw ValidationException::withMessages(['signature' => 'Dibuja tu firma para autorizar.']);
            $permit->update(['status' => WorkPermit::AUTHORIZED, 'authorized_by' => $request->user()->id, 'authorized_at' => now(), 'signature_path' => $signature]);
        });

        return back()->with('status', 'Permiso '.$permit->folio.' autorizado.');
    }

    /** Fin del trabajo: el área queda segura. */
    public function close(Request $request, WorkPermit $permit): RedirectResponse
    {
        $data = $request->validate([
            'safe' => ['accepted'],
            'closing_notes' => ['nullable', 'string', 'max:1000'],
            'closing_photo' => ['nullable', 'image', 'max:8192'],
        ], ['safe.accepted' => 'Confirma que el área quedó limpia, segura y sin fuego.', 'closing_photo.*' => 'La foto debe ser JPG, PNG o WebP de hasta 8 MB.']);
        $this->change($permit, WorkPermit::AUTHORIZED, fn (WorkPermit $permit) => $permit->update(['status' => WorkPermit::CLOSED, 'closed_at' => now(),
            'closing_notes' => $data['closing_notes'] ?? null, 'closing_photo_path' => $request->file('closing_photo')?->store('safety/permits', 'local')]));

        return back()->with('status', 'Permiso '.$permit->folio.' cerrado.');
    }

    /** Cancela un permiso o suspende uno autorizado; hay que elaborar otro para continuar. */
    public function cancel(Request $request, WorkPermit $permit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], ['reason.required' => 'Escribe el motivo.']);
        $this->change($permit, [WorkPermit::DRAFT, WorkPermit::AUTHORIZED], fn (WorkPermit $permit) => $permit->update(['status' => WorkPermit::CANCELLED, 'closed_at' => now(), 'closing_notes' => $data['reason']]));

        return back()->with('status', 'Permiso '.$permit->folio.' cancelado.');
    }

    public function print(WorkPermit $permit): View
    {
        return view('safety.permits.print', ['permit' => $permit->load('authorizer:id,name'), 'company' => config('compras.company')]);
    }

    public function photo(WorkPermit $permit): StreamedResponse
    {
        abort_unless($permit->closing_photo_path && Storage::disk('local')->exists($permit->closing_photo_path), 404);

        return Storage::disk('local')->response($permit->closing_photo_path);
    }

    private function form(WorkPermit $permit): View
    {
        return view('safety.permits.form', ['permit' => $permit, 'people' => Personnel::where('active', true)->orderBy('first_name')->get()->pluck('full_name')]);
    }

    private function only(WorkPermit $permit, string|array $status): void
    {
        abort_unless(in_array($permit->status, (array) $status, true), 409, 'El permiso ya está '.mb_strtolower(WorkPermit::STATUSES[$permit->status]).'.');
    }

    /** Cambia el permiso bloqueando la fila, para que dos personas no lo autoricen, editen o cierren a la vez. */
    private function change(WorkPermit $permit, string|array $status, callable $change): void
    {
        DB::transaction(function () use ($permit, $status, $change) {
            $locked = WorkPermit::lockForUpdate()->findOrFail($permit->id);
            $this->only($locked, $status);
            $change($locked);
        });
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'types' => ['required', 'array'],
            'types.*' => [Rule::in(array_keys(WorkPermit::TYPES))],
            'place' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'supervisor' => ['required', 'string', 'max:120'],
            'contractor' => ['nullable', 'string', 'max:120'],
            'workers' => ['required', 'array', 'max:40'],
            'workers.*' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'answers' => ['nullable', 'array'],
            'answers.*.*' => ['nullable', Rule::in(array_keys(WorkPermit::ANSWERS))],
        ], ['types.required' => 'Elige al menos un tipo de trabajo.', 'ends_at.after' => 'El término debe ser después del inicio.']);

        $data['types'] = array_values(array_unique($data['types']));
        $data['workers'] = array_values(array_unique(array_filter(array_map(fn ($name) => trim((string) $name), $data['workers']))));
        if ($data['workers'] === []) {
            throw ValidationException::withMessages(['workers' => 'Anota al menos a una persona que hará el trabajo.']);
        }
        $data['checklist'] = [];
        foreach (['general', ...$data['types']] as $group) {
            foreach (WorkPermit::CHECKLIST[$group] as $i => $text) {
                $data['checklist'][] = ['group' => $group, 'text' => $text, 'answer' => $data['answers'][$group][$i] ?? ''];
            }
        }
        unset($data['answers']);

        return $data;
    }
}
