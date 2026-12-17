<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesWarehouseEntries;
use App\Models\Part;
use App\Models\PartEquivalence;
use App\Models\WarehouseStockLevel;
use App\Services\SystemAudit;
use App\Services\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Ficha del material: datos del catálogo, foto, equivalencias y existencia por almacén. */
class WarehouseMaterialCardController extends Controller
{
    use ManagesWarehouseEntries;

    public function show(Request $request, Part $part): View
    {
        [$costCenters] = $this->warehouseContext($request);
        $levels = WarehouseStockLevel::where('part_id', $part->id)->get()->keyBy('cost_center_id');
        $warehouses = $costCenters->map(fn ($costCenter) => [
            'cost_center' => $costCenter,
            'stock' => (float) (WarehouseStock::forCostCenter($costCenter->id, [$part->id])[$part->id] ?? 0),
            'level' => $levels->get($costCenter->id),
        ]);

        return view('warehouse.material-card', [
            'part' => $part->load('equivalences'),
            'warehouses' => $warehouses,
            'categories' => Part::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'lines' => Part::whereNotNull('line')->distinct()->orderBy('line')->pluck('line'),
            'units' => Part::whereNotNull('unit')->distinct()->orderBy('unit')->pluck('unit'),
            'canEdit' => $request->user()->canPerform('almacen', 'materiales'),
        ]);
    }

    public function update(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'characteristics' => ['nullable', 'string', 'max:1000'],
            'clave' => ['nullable', 'string', 'max:30'],
            'unit' => ['nullable', 'string', 'max:20'],
            'category' => ['nullable', 'string', 'max:100'],
            'line' => ['nullable', 'string', 'max:60'],
            'barcode' => ['nullable', 'string', 'max:40'],
            'application' => ['nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:80'],
            'part_number' => ['nullable', 'string', 'max:60'],
            'compatible_models' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['MXN', 'USD', 'EUR'])],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        $characteristics = collect(preg_split('/[\r\n,]+/', (string) ($data['characteristics'] ?? '')))
            ->map(fn ($value) => trim((string) $value))->filter()->unique()->values()->all();
        $identity = Part::identityKey($data['name'], $characteristics);
        if (Part::where('identity_key', $identity)->whereKeyNot($part->id)->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya existe otro material con ese nombre y características.']);
        }
        if (! empty($data['barcode']) && Part::where('barcode', $data['barcode'])->whereKeyNot($part->id)->exists()) {
            throw ValidationException::withMessages(['barcode' => 'Ese código de barras ya lo tiene otro material.']);
        }

        $part->fill([...$data, 'characteristics' => $characteristics, 'active' => $request->boolean('active')]);
        $changes = array_keys($part->getDirty());
        $part->save();

        app(SystemAudit::class)->record('updated', 'Material '.$part->clave.' '.$part->name.' actualizado.', [
            'subject_type' => 'parts', 'subject_id' => $part->id, 'metadata' => ['fields' => $changes],
        ]);

        return back()->with('status', 'Material actualizado.');
    }

    public function photo(Request $request, Part $part): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $old = $part->photo_path;
        $part->update(['photo_path' => $request->file('photo')->store('materiales', 'public')]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('status', 'Foto del material actualizada.');
    }

    public function storeEquivalence(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('part_equivalences', 'code')->where('part_id', $part->id)],
            'description' => ['nullable', 'string', 'max:150'],
            'supplier' => ['nullable', 'string', 'max:120'],
        ], ['code.unique' => 'Esa equivalencia ya está registrada en este material.']);
        $part->equivalences()->create([...$data, 'code' => mb_strtoupper(trim($data['code']))]);

        return back()->with('status', 'Equivalencia agregada.');
    }

    public function destroyEquivalence(Part $part, PartEquivalence $equivalence): RedirectResponse
    {
        abort_unless($equivalence->part_id === $part->id, 404);
        $equivalence->delete();

        return back()->with('status', 'Equivalencia eliminada.');
    }
}
