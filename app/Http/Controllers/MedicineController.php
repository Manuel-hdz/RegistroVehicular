<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Medicamentos y material de curación de la clínica, por lote y caducidad. */
class MedicineController extends Controller
{
    public function index(Request $request): View
    {
        $low = Medicine::low()->pluck('id');
        $filter = $request->string('ver')->toString();

        return view('clinic.medicines.index', [
            'medicines' => Medicine::withStock()->withMin(['batches as next_expiry' => fn ($q) => $q->usable()], 'expires_on')
                ->withSum(['batches as expired' => fn ($q) => $q->expired()], 'quantity')
                ->when($request->filled('buscar'), fn ($q) => $q->where('name', 'like', '%'.$request->string('buscar')->trim().'%'))
                ->when($filter === 'minimo', fn ($q) => $q->whereIn('id', $low))
                ->when($filter === 'por_caducar', fn ($q) => $q->whereHas('batches', fn ($b) => $b->expiring()))
                ->when($filter === 'caducado', fn ($q) => $q->whereHas('batches', fn ($b) => $b->expired()))
                ->orderByDesc('active')->orderBy('name')->paginate(50)->withQueryString(),
            'low' => $low,
            'tiles' => ['minimo' => ['En el mínimo', $low->count()], 'por_caducar' => ['Por caducar (60 días)', MedicineBatch::expiring()->distinct()->count('medicine_id')],
                'caducado' => ['Con lote caducado', MedicineBatch::expired()->distinct()->count('medicine_id')]],
            'canEdit' => $request->user()->canPerform('clinica', 'medicamentos'),
        ]);
    }

    public function show(Request $request, Medicine $medicine): View
    {
        return view('clinic.medicines.show', [
            'medicine' => $medicine,
            'batches' => $medicine->batches()->where('quantity', '>', 0)->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')->get(),
            'movements' => $medicine->movements()->with(['batch:id,lot,expires_on', 'consultation:id,folio', 'user:id,name'])->paginate(30),
            'canEdit' => $request->user()->canPerform('clinica', 'medicamentos'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $medicine = Medicine::create($this->validated($request) + ['active' => true]);

        return redirect()->route('clinic.medicines.show', $medicine)->with('status', 'Registrado. Ahora captura su entrada.');
    }

    public function update(Request $request, Medicine $medicine): RedirectResponse
    {
        $medicine->update($this->validated($request, $medicine) + ['active' => $request->boolean('active')]);

        return back()->with('status', 'Cambios guardados.');
    }

    public function entry(Request $request, Medicine $medicine): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lot' => ['nullable', 'string', 'max:60'],
            'expires_on' => [Rule::requiredIf($medicine->kind === 'medicamento'), 'nullable', 'date', 'after:today'],
            'note' => ['nullable', 'string', 'max:250'],
        ], ['expires_on.after' => 'Ese lote ya está caducado.', 'expires_on.required' => 'Escribe la caducidad del medicamento.']);
        DB::transaction(fn () => $medicine->batches()->create(['lot' => $data['lot'] ?? null, 'expires_on' => $data['expires_on'] ?? null, 'quantity' => 0])
            ->move('entrada', (int) $data['quantity'], $request->user()->id, $data['note'] ?? null));

        return back()->with('status', 'Entrada registrada.');
    }

    /** Deja el lote en lo que se contó (0 para dar de baja lo caducado). */
    public function adjust(Request $request, MedicineBatch $batch): RedirectResponse
    {
        $data = $request->validate(['counted' => ['required', 'integer', 'min:0', 'max:100000'], 'note' => ['required', 'string', 'max:250']], ['note.required' => 'Escribe el motivo del ajuste.']);
        DB::transaction(function () use ($batch, $data, $request) {
            $batch = MedicineBatch::lockForUpdate()->findOrFail($batch->id);
            if ($batch->quantity === (int) $data['counted']) {
                throw ValidationException::withMessages(['counted' => 'El lote ya tiene esa existencia.']);
            }
            $batch->move('ajuste', (int) $data['counted'] - $batch->quantity, $request->user()->id, $data['note']);
        });

        return back()->with('status', 'Existencia ajustada.');
    }

    private function validated(Request $request, ?Medicine $medicine = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('medicines', 'name')->ignore($medicine)],
            'kind' => ['required', Rule::in(array_keys(Medicine::KINDS))],
            'unit' => ['required', 'string', 'max:30'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ], ['name.unique' => 'Ese medicamento ya está registrado.']);
    }
}
