<?php

namespace App\Http\Controllers;

use App\Models\ItConsumable;
use App\Models\ItConsumableMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Existencias de consumibles de impresión y sus entradas y entregas. Solo personal de Sistemas. */
class ItConsumableController extends Controller
{
    public function index(Request $request): View
    {
        return view('it-consumables.index', [
            'consumables' => ItConsumable::orderBy('description')->get(),
            'movements' => ItConsumableMovement::with('consumable:id,description,color')
                ->when($request->filled('consumible'), fn ($q) => $q->where('it_consumable_id', $request->integer('consumible')))
                ->orderByDesc('moved_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'departments' => ItConsumableMovement::whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:60'],
            'type' => ['nullable', 'string', 'max:30'],
            'color' => ['nullable', 'string', 'max:20'],
            'printer' => ['nullable', 'string', 'max:60'],
        ]);
        ItConsumable::create(array_map(fn ($v) => $v === null ? null : mb_strtoupper(trim($v)), $data));

        return back()->with('status', 'Consumible agregado.');
    }

    public function move(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'it_consumable_id' => ['required', 'exists:it_consumables,id'],
            'direction' => ['required', 'in:entrada,salida'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'moved_on' => ['required', 'date', 'before_or_equal:today'],
            'department' => ['required_if:direction,salida', 'nullable', 'string', 'max:40'],
            'employee' => ['nullable', 'string', 'max:120'],
        ], ['department.required_if' => 'Indica a qué departamento se entrega.']);

        $consumable = DB::transaction(function () use ($data, $request) {
            $consumable = ItConsumable::lockForUpdate()->findOrFail($data['it_consumable_id']);
            $delta = $data['direction'] === 'entrada' ? $data['quantity'] : -$data['quantity'];
            if ($consumable->stock + $delta < 0) {
                throw ValidationException::withMessages(['quantity' => 'Solo hay '.$consumable->stock.' en existencia.']);
            }
            $consumable->increment('stock', $delta);
            $consumable->movements()->create(['department' => isset($data['department']) ? mb_strtoupper(trim($data['department'])) : null]
                + $data + ['user_id' => $request->user()->id]);

            return $consumable;
        });

        return back()->with('status', ucfirst($data['direction']).' registrada: '.$consumable->description.'. Existencia: '.$consumable->stock.'.');
    }
}
