<?php

namespace App\Services\Sisad;

use App\Console\Commands\SisadExportPurchasing;
use App\Models\PurchaseOrder;
use App\Models\Requisition;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga proveedores y pedidos exportados de SISAD. Repetible: los proveedores se
 * actualizan por RFC y los pedidos por folio de SISAD.
 */
class SisadPurchasingImporter
{
    /**
     * @return array{suppliers: array<string, int>, orders: array<string, int>, unknown_states: array<string, int>, missing_suppliers: array<string, int>, unlinked_requisitions: int}
     */
    public function import(array $suppliers, array $orders, bool $apply): array
    {
        $config = config('sisad.purchasing');
        $activeSince = now()->subYears((int) $config['active_supplier_years'])->toDateString();

        $result = [
            'suppliers' => ['nuevo' => 0, 'actualizado' => 0, 'sin cambios' => 0, 'omitido' => 0],
            'orders' => ['nuevo' => 0, 'actualizado' => 0, 'sin cambios' => 0, 'omitido' => 0],
            'unknown_states' => [],
            'missing_suppliers' => [],
            'unlinked_requisitions' => 0,
        ];

        $run = function () use ($suppliers, $orders, $apply, $config, $activeSince, &$result) {
            $supplierIds = $this->importSuppliers($suppliers, $apply, $activeSince, $result);
            $this->importOrders($orders, $apply, $config, $supplierIds, $result);
        };

        $apply ? DB::transaction($run) : $run();

        ksort($result['unknown_states']);
        ksort($result['missing_suppliers']);

        return $result;
    }

    /** @return array<string, int|null> RFC normalizado => id (null en simulación para los nuevos) */
    private function importSuppliers(array $records, bool $apply, string $activeSince, array &$result): array
    {
        $existing = Supplier::query()->get()->keyBy(fn (Supplier $supplier) => SisadExportPurchasing::key($supplier->rfc));
        $ids = $existing->map(fn (Supplier $supplier) => $supplier->id)->all();

        $seen = [];
        foreach ($records as $record) {
            $key = SisadExportPurchasing::key($record['rfc'] ?? '');
            if ($key === '' || isset($seen[$key])) {
                // Sin RFC, o RFC repetido dentro del mismo archivo (se queda el primero).
                $result['suppliers']['omitido']++;

                continue;
            }
            $seen[$key] = true;

            $attributes = [
                'code' => $this->limit($record['id_prov'] ?? null, 20),
                'business_name' => $this->limit($record['razon_social'] ?? null, 150) ?? 'Proveedor '.$key,
                'street' => $this->limit($record['calle'] ?? null, 100),
                'exterior_number' => $this->limit($record['numero_ext'] ?? null, 20),
                'interior_number' => $this->limit($record['numero_int'] ?? null, 20),
                'neighborhood' => $this->limit($record['colonia'] ?? null, 100),
                'postal_code' => $this->limit($record['cp'] ?? null, 10),
                'city' => $this->limit($record['ciudad'] ?? null, 80),
                'state' => $this->limit($record['estado'] ?? null, 80),
                'phone' => $this->limit($record['telefono'] ?? null, 30),
                'phone_alt' => $this->limit($record['telefono2'] ?? null, 30),
                'email' => $this->limit($record['correo'] ?? null, 120),
                'email_alt' => $this->limit($record['correo2'] ?? null, 120),
                'contact_name' => $this->limit($record['contacto'] ?? null, 120),
                'supplies' => $this->limit($record['mat_servicio'] ?? null, 255),
                'is_critical' => Str::upper(trim((string) ($record['relevancia'] ?? ''))) === 'CRITICO',
                'notes' => $this->limit($record['observaciones'] ?? null, 2000),
                'active' => ! empty($record['ultimo_pedido']) && $record['ultimo_pedido'] >= $activeSince,
            ];

            $supplier = $existing->get($key);
            if ($supplier) {
                if ($supplier->legacy_source !== 'sisad') {
                    // Proveedor dado de alta en este sistema: no se pisa.
                    $result['suppliers']['sin cambios']++;

                    continue;
                }
                $supplier->fill($attributes);
                if (! $supplier->isDirty()) {
                    $result['suppliers']['sin cambios']++;

                    continue;
                }
                if ($apply) {
                    $supplier->save();
                }
                $result['suppliers']['actualizado']++;

                continue;
            }

            $ids[$key] = $apply
                ? Supplier::create($attributes + ['rfc' => $key, 'legacy_source' => 'sisad'])->id
                : null;
            $result['suppliers']['nuevo']++;
        }

        return $ids;
    }

    private function importOrders(array $records, bool $apply, array $config, array &$supplierIds, array &$result): void
    {
        // Requisiciones de SISAD por folio original, con sus partidas por número de línea.
        $requisitions = Requisition::query()
            ->where('legacy_source', 'sisad')
            ->with('items:id,requisition_id,line_number')
            ->get(['id', 'folio', 'legacy_folio', 'department'])
            ->groupBy('legacy_folio');

        $existing = PurchaseOrder::query()
            ->where('legacy_source', $config['source'])
            ->with('items:id,purchase_order_id,line_number,status')
            ->get()
            ->keyBy('legacy_folio');

        foreach ($records as $record) {
            $legacyFolio = trim((string) ($record['folio'] ?? ''));
            // Un pedido sin RFC se liga a un proveedor genérico "SIN-RFC".
            $rfc = SisadExportPurchasing::key($record['rfc'] ?? '') ?: 'SIN-RFC';
            if ($legacyFolio === '' || empty($record['fecha'])) {
                $result['orders']['omitido']++;

                continue;
            }

            if (! array_key_exists($rfc, $supplierIds)) {
                // Pedido con un RFC que no está en el catálogo de SISAD: se crea inactivo.
                $result['missing_suppliers'][$rfc] = ($result['missing_suppliers'][$rfc] ?? 0) + 1;
                $supplierIds[$rfc] = $apply
                    ? Supplier::create(['rfc' => $rfc, 'business_name' => 'Proveedor '.$rfc, 'active' => false, 'legacy_source' => 'sisad'])->id
                    : null;
            }

            $state = Str::upper(trim(Str::ascii((string) ($record['estado'] ?? ''))));
            [$status, $paymentStatus] = $config['states'][$state] ?? [PurchaseOrder::STATUS_AUTHORIZED, 'unpaid'];
            if (! isset($config['states'][$state])) {
                $result['unknown_states'][$state] = ($result['unknown_states'][$state] ?? 0) + 1;
            }

            $requisition = $this->matchRequisition($requisitions, $record['requisicion'] ?? null);
            if (! empty($record['requisicion']) && ! $requisition) {
                $result['unlinked_requisitions']++;
            }
            $requisitionItems = $requisition ? $requisition->items->keyBy('line_number') : collect();

            $items = [];
            foreach (array_values($record['partidas'] ?? []) as $index => $partida) {
                $itemStatus = $status === PurchaseOrder::STATUS_CANCELLED
                    ? 'cancelled'
                    : ($config['item_states'][(int) ($partida['estado'] ?? 1)] ?? 'pending');
                $requisitionLine = (int) ($partida['partida_requisicion'] ?? 0) ?: null;
                $account = implode('-', array_filter([$partida['id_control_costos'] ?? null, $partida['id_cuentas'] ?? null, $partida['id_subcuentas'] ?? null]));

                $items[] = [
                    'requisition_item_id' => $requisitionLine ? $requisitionItems->get($requisitionLine)?->id : null,
                    'line_number' => (int) ($partida['partida'] ?? 0) ?: $index + 1,
                    'description' => $this->limit($partida['descripcion'] ?? null, 400) ?? 'Sin descripción',
                    'unit' => $this->limit($partida['unidad'] ?? null, 20),
                    'quantity' => round((float) ($partida['cantidad'] ?? 0), 2),
                    'unit_price' => round((float) ($partida['precio_unitario'] ?? 0), 4),
                    'amount' => round((float) ($partida['importe'] ?? 0), 2),
                    'received_quantity' => round((float) ($partida['cantidad_real'] ?? 0), 2),
                    'status' => $itemStatus,
                    'equipment' => $this->meaningful($partida['equipo'] ?? null, 30),
                    'cost_account' => $account !== '' ? Str::limit($account, 40, '') : null,
                    'legacy_requisition_line' => $requisitionLine,
                ];
            }
            usort($items, fn ($a, $b) => $a['line_number'] <=> $b['line_number']);

            if ($status === PurchaseOrder::STATUS_AUTHORIZED && $items !== [] && collect($items)->every(fn ($item) => $item['status'] === 'received')) {
                $status = PurchaseOrder::STATUS_RECEIVED;
            }

            $subtotal = round((float) ($record['subtotal'] ?? 0), 2);
            $discountPercent = round((float) ($record['pctje_descto'] ?? 0), 2);
            $discount = round($subtotal * $discountPercent / 100, 2);
            $tax = round((float) ($record['iva'] ?? 0), 2);
            $base = $subtotal - $discount;
            $date = Carbon::parse($record['fecha']);

            $attributes = [
                'supplier_id' => $supplierIds[$rfc] ?? null,
                'requisition_id' => $requisition?->id,
                'department' => $requisition?->department,
                'requesting_area' => $this->limit($record['depto_solicitor'] ?? null, 100),
                'ordered_on' => $date->toDateString(),
                'status' => $status,
                'payment_status' => $paymentStatus,
                'currency' => $config['currencies'][Str::upper((string) ($record['tipo_moneda'] ?? ''))] ?? 'MXN',
                'tax_rate' => $base > 0 ? round($tax / $base, 4) : (float) config('compras.tax_rate', 0.16),
                'discount_percent' => $discountPercent,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total' => round((float) ($record['total'] ?? 0), 2),
                'delivery_terms' => $this->limit($record['cond_entrega'] ?? null, 120),
                'payment_terms' => $this->limit($record['cond_pago'] ?? null, 150),
                'delivery_time' => $this->limit($record['plazo_entrega'] ?? null, 40),
                'payment_method' => $this->limit($record['forma_pago'] ?? null, 40),
                'order_channel' => $this->channel($record['via_pedido'] ?? null),
                'expected_delivery_on' => $this->date($record['fecha_entrega'] ?? null),
                'paid_on' => $this->date($record['fecha_pago'] ?? null),
                'comments' => $record['comentarios'] ?? null,
                'prepared_by_name' => $this->limit($record['solicitor'] ?? null, 150),
                'reviewed_by_name' => $this->limit($record['revisor'] ?? null, 150),
                'authorized_by_name' => $this->limit($record['autorizador'] ?? null, 150),
                'authorized_at' => $date->copy()->startOfDay(),
            ];

            $attributes['paid_amount'] = $paymentStatus === 'paid' ? $attributes['total'] : 0;

            $order = $existing->get($legacyFolio);
            if ($order) {
                // Lo capturado en este sistema manda: un pago registrado aquí no se deshace, y si
                // el pedido ya se recibió aquí en almacén no se tocan sus partidas ni su estatus.
                if ($order->payment_status !== 'unpaid' && $paymentStatus === 'unpaid') {
                    $paymentStatus = $order->payment_status;
                    unset($attributes['payment_status'], $attributes['paid_amount'], $attributes['paid_on']);
                }
                $receivedHere = $order->warehouseEntries()->exists();
                if ($receivedHere) {
                    $status = $order->status;
                    $attributes['status'] = $order->status;
                }

                $itemsChanged = ! $receivedHere
                    && $order->items->pluck('status', 'line_number')->sortKeys()->all() !== collect($items)->pluck('status', 'line_number')->sortKeys()->all();
                $changed = $order->status !== $status || $order->payment_status !== $paymentStatus || $itemsChanged;
                if (! $changed) {
                    $result['orders']['sin cambios']++;

                    continue;
                }
                if ($apply) {
                    $order->update($attributes);
                    if ($itemsChanged) {
                        $order->items()->delete();
                        $order->items()->createMany($items);
                    }
                }
                $result['orders']['actualizado']++;

                continue;
            }

            if ($apply) {
                $order = new PurchaseOrder($attributes + [
                    'folio' => $this->availableFolio($legacyFolio),
                    'legacy_source' => $config['source'],
                    'legacy_folio' => $legacyFolio,
                ]);
                $order->created_at = $date;
                $order->save();
                $order->items()->createMany($items);
            }
            $result['orders']['nuevo']++;
        }
    }

    private function matchRequisition($requisitions, ?string $legacyFolio): ?Requisition
    {
        $candidates = $requisitions->get(trim((string) $legacyFolio));
        if (! $candidates || $candidates->isEmpty()) {
            return null;
        }

        // Si el folio existe en varias bases se prefiere la que lo conserva tal cual.
        return $candidates->firstWhere('folio', $legacyFolio) ?? $candidates->first();
    }

    private function availableFolio(string $legacyFolio): string
    {
        if (! PurchaseOrder::where('folio', $legacyFolio)->exists()) {
            return $legacyFolio;
        }

        for ($n = 2; $n <= 9; $n++) {
            $candidate = Str::limit($legacyFolio, 17, '').'-'.$n;
            if (! PurchaseOrder::where('folio', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException("No hay folio libre para el pedido {$legacyFolio}.");
    }

    private function channel(?string $value): ?string
    {
        $key = Str::lower(trim(Str::ascii((string) $value)));

        return array_key_exists($key, PurchaseOrder::ORDER_CHANNELS) ? $key : null;
    }

    private function date(?string $value): ?string
    {
        return $value && ! str_starts_with($value, '0000') ? substr($value, 0, 10) : null;
    }

    private function meaningful(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' || in_array(Str::upper($value), ['N/A', 'NA', '-'], true) ? null : Str::limit($value, $max, '');
    }

    private function limit(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $max, '');
    }
}
