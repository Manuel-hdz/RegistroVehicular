<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\WarehouseMaterialExit;
use App\Services\SystemAudit;
use App\Support\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reglas comunes de las entradas de almacén: centros de costos del usuario, identidad
 * de materiales y control de duplicados. Las usan las entradas manuales y la recepción
 * de pedidos.
 */
trait ManagesWarehouseEntries
{
    private function normalizeCharacteristics(string $rawCharacteristics): array
    {
        return Part::normalizeCharacteristics($rawCharacteristics);
    }

    private function validateDuplicateMaterials(array $materials, int $costCenterId): array
    {
        $baseNames = collect($materials)->map(fn ($material) => Part::normalizeBaseName($material['name']))->unique();
        $known = Part::whereIn('base_name', $baseNames)
            ->whereHas('entryMaterials.entry', fn ($query) => $query->where('cost_center_id', $costCenterId))
            ->lockForUpdate()->get()
            ->groupBy(fn (Part $part) => Part::normalizeBaseName($part->name))
            ->map(fn ($parts) => $parts->map(fn (Part $part) => $this->partIdentity($part))->all())
            ->all();

        foreach ($materials as $index => &$material) {
            $baseName = Part::normalizeBaseName($material['name']);
            if ($baseName === '') {
                throw ValidationException::withMessages(["materials.$index.name" => 'Escribe el nombre del material.']);
            }
            $identity = Part::identityKey($material['name'], $material['characteristics'] ?? '');
            $identities = $known[$baseName] ?? [];
            $isDuplicate = $identities !== [] && ! in_array($identity, $identities, true);
            $authorizedBy = (string) Str::of($material['duplicate_authorized_by'] ?? '')->squish();
            if ($isDuplicate && $authorizedBy === '') {
                throw ValidationException::withMessages([
                    "materials.$index.duplicate_authorized_by" => 'Material duplicado: ya existe un material con el mismo nombre base. Selecciona el existente o captura el nombre de quien autoriza agregar el duplicado.',
                ]);
            }
            $material['duplicate_authorized_by'] = $isDuplicate ? $authorizedBy : null;
            $known[$baseName][] = $identity;
        }
        unset($material);

        return $materials;
    }

    private function resolveMaterialPart(array $materialData, array $characteristics): Part
    {
        $name = (string) Str::of($materialData['name'])->squish();
        $identityKey = Part::identityKey($name, $characteristics);

        if (! empty($materialData['part_id'])) {
            $selectedPart = Part::find((int) $materialData['part_id']);
            if ($selectedPart && $this->partIdentity($selectedPart) === $identityKey) {
                return $selectedPart;
            }
        }

        $clave = $this->generateMaterialClave($name, $characteristics);
        $matchingPart = Part::where('identity_key', $identityKey)->first();

        return $matchingPart ?? Part::create([
            'clave' => $clave,
            'name' => $name,
            'characteristics' => $characteristics,
            'unit_cost' => 0,
            'active' => true,
        ]);
    }

    private function partIdentity(Part $part): string
    {
        return Part::identityKey($part->name, $part->characteristics);
    }

    private function generateMaterialClave(string $name, array $characteristics = []): string
    {
        $cleanName = Str::of($name)
            ->ascii()
            ->upper()
            ->replaceMatches('/[^A-Z0-9\s]/', '')
            ->trim();

        $prefix = $cleanName
            ->replaceMatches('/\s+/', '')
            ->substr(0, 6)
            ->padRight(6, 'X');

        $identity = (string) $cleanName.'|'.implode('|', $characteristics);
        $hash = 0;
        for ($index = 0; $index < strlen($identity); $index++) {
            $hash = (($hash << 5) - $hash + ord($identity[$index])) & 0xFFFFFFFF;
        }
        $suffix = strtoupper(substr(str_pad(dechex($hash), 6, '0', STR_PAD_LEFT), 0, 6));

        return 'MAT-'.$prefix.'-'.$suffix;
    }

    private function warehouseContext(Request $request): array
    {
        $costCenters = $request->user()->costCenters()
            ->where('cost_centers.active', true)
            ->orderBy('cost_centers.name')
            ->get();

        if ($costCenters->isEmpty()) {
            $defaultCostCenter = CostCenter::query()
                ->where('code', 'INDIRECTOS-MATRIZ')
                ->where('active', true)
                ->first();

            if ($defaultCostCenter) {
                $costCenters = collect([$defaultCostCenter]);
            }
        }

        abort_if($costCenters->isEmpty(), 403, 'El usuario no tiene centros de costos asignados.');

        $hasExplicitSelection = $request->has('cost_center_id');
        $requestedId = (int) ($hasExplicitSelection
            ? $request->input('cost_center_id')
            : $request->session()->get('warehouse.cost_center_id', 0));
        $selectedCostCenter = $requestedId > 0
            ? $costCenters->firstWhere('id', $requestedId)
            : null;

        if ($hasExplicitSelection) {
            abort_unless($selectedCostCenter, 403, 'No tienes acceso al centro de costos seleccionado.');
        }

        $selectedCostCenter ??= $costCenters->first();

        $request->session()->put('warehouse.cost_center_id', $selectedCostCenter->id);

        return [$costCenters, $selectedCostCenter];
    }

    /**
     * Marca como entregadas las salidas de un vale; si viene la firma de quien recibe, la guarda en todas.
     *
     * @param  Collection<int, WarehouseMaterialExit>  $lines
     */
    private function registerDelivery(Request $request, Collection $lines, string $voucher): bool
    {
        $data = $request->validate([
            'signature' => ['nullable', 'required_with:signing', 'string', 'max:500000'],
            'received_by' => ['nullable', 'required_with:signing', 'string', 'max:180'],
        ], [
            'signature.required_with' => 'Dibuja la firma antes de guardar.',
            'received_by.required_with' => 'Indica el nombre de quien recibe.',
        ]);
        $ids = $lines->pluck('id');
        $signed = $request->boolean('signing');

        if ($signed) {
            $path = Signature::store($data['signature'], 'warehouse/signatures', Str::slug($voucher));
            if (! $path) {
                throw ValidationException::withMessages(['signature' => 'No se pudo leer la firma, vuelve a dibujarla.']);
            }
            // Solo firma si nadie firmó antes: la firma del vale no se reemplaza.
            $updated = WarehouseMaterialExit::whereIn('id', $ids)->whereNull('receiver_signed_at')
                ->update(['receiver_signature_path' => $path, 'received_by' => $data['received_by'], 'receiver_signed_at' => now()]);
            if (! $updated) {
                Storage::disk('local')->delete($path);
                throw ValidationException::withMessages(['signature' => 'Este vale ya estaba firmado.']);
            }
            app(SystemAudit::class)->record('updated', 'Vale '.$voucher.' firmado de recibido por '.$data['received_by'].'.', ['subject_type' => 'warehouse_material_exits']);
        }

        WarehouseMaterialExit::whereIn('id', $ids)->where('status', 'en_curso')->update(['status' => 'entregado', 'delivered_at' => now()]);

        return $signed;
    }

    private function authorizedCostCenter(Request $request, int $costCenterId): CostCenter
    {
        [$costCenters] = $this->warehouseContext($request);
        $costCenter = $costCenters->firstWhere('id', $costCenterId);

        abort_unless($costCenter, 403, 'No tienes acceso al centro de costos seleccionado.');

        return $costCenter;
    }
}
