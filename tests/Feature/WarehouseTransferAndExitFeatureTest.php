<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\Part;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use App\Models\WarehouseTransfer;
use App\Services\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseTransferAndExitFeatureTest extends TestCase
{
    use RefreshDatabase;

    private CostCenter $matriz;

    private CostCenter $charcas;

    private Part $dado;

    private Part $guante;

    protected function setUp(): void
    {
        parent::setUp();

        $this->matriz = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
        $this->charcas = CostCenter::firstOrCreate(['code' => 'ZARPEO-CHARCAS'], ['name' => 'Zarpeo Charcas', 'active' => true]);
        $this->dado = Part::create(['name' => 'Dado 9/16', 'clave' => 'DADO916', 'barcode' => '7501234567890', 'unit_cost' => 40, 'active' => true]);
        $this->guante = Part::create(['name' => 'Guante de carnaza', 'clave' => 'GUANTE', 'unit_cost' => 55, 'active' => true]);

        $entry = WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDay()]);
        $entry->materials()->create(['part_id' => $this->dado->id, 'quantity' => 10]);
        $entry->materials()->create(['part_id' => $this->guante->id, 'quantity' => 20]);
    }

    private function user(string $username, array $centers, array $actions = ['ver', 'entradas', 'salidas']): User
    {
        $user = User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'almacen', 'active' => true, 'module_actions' => ['almacen' => $actions],
        ]);
        $user->costCenters()->sync(collect($centers)->pluck('id')->all());

        return $user;
    }

    private function stock(CostCenter $center, Part $part): float
    {
        return (float) (WarehouseStock::forCostCenter($center->id)[$part->id] ?? 0);
    }

    public function test_exit_voucher_with_several_materials(): void
    {
        $user = $this->user('almacenista', [$this->matriz]);
        $jumbo = \App\Models\Vehicle::create(['identifier' => 'JUMBO-3', 'active' => true]);
        $order = \App\Models\Repair::create(['vehicle_id' => $jumbo->id, 'type' => 'correctivo', 'status' => 'abierta', 'started_at' => '2026-12-09 08:00']);

        $this->actingAs($user)->get(route('warehouse.exits.create', ['cost_center_id' => $this->matriz->id]))
            ->assertOk()->assertSee('DADO916')->assertSee('7501234567890');

        $response = $this->actingAs($user)->post(route('warehouse.exits.store'), [
            'cost_center_id' => $this->matriz->id, 'exit_date' => '2026-12-10 08:00', 'responsible' => 'Joaquín',
            'department' => 'Mantenimiento', 'destination' => 'CONT008', 'shift' => 'Primera', 'account' => 'Mantenimiento',
            'subaccount' => 'Refacciones', 'repair_id' => $order->id,
            'materials' => [
                ['part_id' => $this->dado->id, 'quantity' => 2],
                ['part_id' => $this->guante->id, 'quantity' => 5],
                ['part_id' => $this->dado->id, 'quantity' => 1],
            ],
        ]);
        $folio = 'SAL-'.now()->format('my').'-0001';
        $response->assertRedirect(route('warehouse.exits.voucher', $folio));

        $this->assertSame(2, WarehouseMaterialExit::where('exit_folio', $folio)->count());
        $this->assertSame(7.0, $this->stock($this->matriz, $this->dado));
        $this->assertSame(15.0, $this->stock($this->matriz, $this->guante));
        $this->assertSame('JUMBO-3', WarehouseMaterialExit::where('exit_folio', $folio)->value('equipment'));
        // Con la orden de trabajo, el equipo sale de la orden y las refacciones quedan cargadas a ella.
        $this->assertSame(2, WarehouseMaterialExit::where('exit_folio', $folio)->where('vehicle_id', $jumbo->id)->where('repair_id', $order->id)->count());

        $this->actingAs($user)->get(route('warehouse.exits.voucher', $folio))
            ->assertOk()->assertSee('Dado 9/16')->assertSee('Guante de carnaza')->assertSee('JUMBO-3');
        $this->actingAs($user)->patch(route('warehouse.exits.delivered', $folio))->assertRedirect();
        $this->assertSame(0, WarehouseMaterialExit::where('exit_folio', $folio)->where('status', 'en_curso')->count());

        // No deja sacar más de la existencia; no se guarda nada del vale.
        $this->actingAs($user)->post(route('warehouse.exits.store'), [
            'cost_center_id' => $this->matriz->id, 'exit_date' => '2026-12-10 09:00', 'responsible' => 'Ana', 'destination' => 'CONT004',
            'materials' => [['part_id' => $this->guante->id, 'quantity' => 1], ['part_id' => $this->dado->id, 'quantity' => 8]],
        ])->assertSessionHasErrors('materials');
        $this->assertSame(15.0, $this->stock($this->matriz, $this->guante));

        // Sin permiso de salidas no se puede.
        $viewer = $this->user('consulta', [$this->matriz], ['ver']);
        $this->actingAs($viewer)->post(route('warehouse.exits.store'), [])->assertForbidden();
    }

    public function test_transfer_is_received_with_difference(): void
    {
        $sender = $this->user('matriz', [$this->matriz]);
        $receiver = $this->user('charcas', [$this->charcas]);

        $this->actingAs($sender)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id,
            'sent_at' => '2026-12-10 08:00', 'carried_by' => 'Chofer',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 4], ['part_id' => $this->guante->id, 'quantity' => 10]],
        ])->assertRedirect();
        $transfer = WarehouseTransfer::firstOrFail();
        $this->assertSame('TRA-'.now()->format('my').'-0001', $transfer->folio);
        $this->assertTrue($transfer->isInTransit());

        // Sale del origen y aún no entra al destino.
        $this->assertSame(6.0, $this->stock($this->matriz, $this->dado));
        $this->assertSame(0.0, $this->stock($this->charcas, $this->dado));

        // El que envía no puede recibir; el destino sí ve el traspaso.
        $this->actingAs($sender)->patch(route('warehouse.transfers.receive', $transfer), [])->assertForbidden();
        $this->actingAs($receiver)->get(route('warehouse.transfers.index', ['cost_center_id' => $this->charcas->id]))->assertOk()->assertSee($transfer->folio);
        $this->actingAs($receiver)->get(route('warehouse.transfers.show', $transfer))->assertOk()->assertSee('Recibir traspaso');

        $items = $transfer->items()->orderBy('id')->get();
        $location = $this->charcas->warehouseLocations()->first();
        $this->actingAs($receiver)->patch(route('warehouse.transfers.receive', $transfer), [
            'received_at' => '2026-12-10 12:00',
            'items' => [$items[0]->id => ['quantity_received' => 5], $items[1]->id => ['quantity_received' => 10]],
        ])->assertSessionHasErrors("items.{$items[0]->id}.quantity_received");

        $this->actingAs($receiver)->patch(route('warehouse.transfers.receive', $transfer), [
            'received_at' => '2026-12-10 12:00', 'receipt_notes' => 'Faltó un dado',
            'items' => [
                $items[0]->id => ['quantity_received' => 3, 'warehouse_location_id' => $location?->id],
                $items[1]->id => ['quantity_received' => 10],
            ],
        ])->assertRedirect();

        $transfer->refresh();
        $this->assertSame(WarehouseTransfer::STATUS_RECEIVED_WITH_DIFFERENCE, $transfer->status);
        $this->assertSame(3.0, $this->stock($this->charcas, $this->dado));
        $this->assertSame(10.0, $this->stock($this->charcas, $this->guante));
        $this->assertSame('Traspaso', $transfer->entry->entry_type);
        $this->assertSame(1.0, $transfer->items()->orderBy('id')->first()->difference);

        // Ya recibido no se puede recibir ni cancelar otra vez.
        $this->actingAs($receiver)->patch(route('warehouse.transfers.receive', $transfer), [
            'received_at' => '2026-12-10 12:00', 'items' => [$items[0]->id => ['quantity_received' => 1]],
        ])->assertSessionHasErrors('transfer');
        $this->actingAs($sender)->patch(route('warehouse.transfers.cancel', $transfer), ['cancellation_reason' => 'x'])->assertSessionHasErrors('transfer');
        $this->assertSame(3.0, $this->stock($this->charcas, $this->dado));
    }

    public function test_cancel_transfer_returns_material_and_checks_stock(): void
    {
        $sender = $this->user('matriz', [$this->matriz]);

        $this->actingAs($sender)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id, 'sent_at' => '2026-12-10 08:00',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 11]],
        ])->assertSessionHasErrors('materials');
        $this->actingAs($sender)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->matriz->id, 'sent_at' => '2026-12-10 08:00',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('destination_cost_center_id');
        $this->assertSame(0, WarehouseTransfer::count());

        $this->actingAs($sender)->post(route('warehouse.transfers.store'), [
            'cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id, 'sent_at' => '2026-12-10 08:00',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 10]],
        ])->assertRedirect();
        $transfer = WarehouseTransfer::firstOrFail();
        $this->assertSame(0.0, $this->stock($this->matriz, $this->dado));

        // Un usuario de otro almacén no ve el traspaso.
        $other = $this->user('otro', [CostCenter::firstOrCreate(['code' => 'ZARPEO-ASIENTOS'], ['name' => 'Zarpeo Asientos', 'active' => true])]);
        $this->actingAs($other)->get(route('warehouse.transfers.show', $transfer))->assertForbidden();

        $this->actingAs($sender)->patch(route('warehouse.transfers.cancel', $transfer), ['cancellation_reason' => 'Se envió por error'])->assertRedirect();
        $this->assertSame(WarehouseTransfer::STATUS_CANCELLED, $transfer->fresh()->status);
        $this->assertSame(10.0, $this->stock($this->matriz, $this->dado));
    }

    public function test_material_returns_to_stock_from_exit_voucher(): void
    {
        $user = $this->user('almacenista', [$this->matriz]);
        $jumbo = \App\Models\Vehicle::create(['identifier' => 'JUMBO-5', 'active' => true]);
        $order = \App\Models\Repair::create(['vehicle_id' => $jumbo->id, 'type' => 'correctivo', 'status' => 'abierta', 'started_at' => now()]);
        $this->actingAs($user)->post(route('warehouse.exits.store'), [
            'cost_center_id' => $this->matriz->id, 'exit_date' => now()->format('Y-m-d H:i'), 'responsible' => 'Joaquín', 'destination' => 'CONT008', 'repair_id' => $order->id,
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 4], ['part_id' => $this->guante->id, 'quantity' => 2]],
        ]);
        $folio = WarehouseMaterialExit::value('exit_folio');
        $dadoLine = WarehouseMaterialExit::where('part_id', $this->dado->id)->first();
        $this->assertSame(6.0, $this->stock($this->matriz, $this->dado));

        $this->actingAs($user)->get(route('warehouse.exits.voucher', $folio))->assertOk()->assertSee('Registrar devolución al almacén');

        // No deja regresar más de lo que salió, ni sin motivo.
        $this->actingAs($user)->post(route('warehouse.exits.return', $folio), ['quantities' => [$dadoLine->id => 5], 'reason' => 'Sobró'])
            ->assertSessionHasErrors('quantities');
        $this->actingAs($user)->post(route('warehouse.exits.return', $folio), ['quantities' => [$dadoLine->id => 1]])
            ->assertSessionHasErrors('reason');

        $this->actingAs($user)->post(route('warehouse.exits.return', $folio), ['quantities' => [$dadoLine->id => 3], 'reason' => 'Sobró material'])
            ->assertRedirect(route('warehouse.exits.voucher', $folio));
        $this->assertSame(9.0, $this->stock($this->matriz, $this->dado));
        $return = WarehouseEntry::where('entry_type', WarehouseEntry::TYPE_RETURN)->firstOrFail();
        $this->assertSame($folio, $return->invoice_number);
        $this->assertSame('Sobró material', $return->notes);
        $this->assertSame(40.0, (float) $return->materials()->value('unit_cost')); // regresa al costo con que salió

        // El costo de la orden de trabajo y el reporte de costo de salidas descuentan lo devuelto: 4×40 + 2×55 − 3×40.
        $this->assertSame(120.0, (float) $dadoLine->fresh()->returned_cost);
        $this->assertSame(150.0, $order->fresh()->partsCost());
        $report = $this->actingAs($user)->get(route('warehouse.exit-costs', ['cost_center_id' => $this->matriz->id, 'agrupar' => 'material']))->assertOk();
        $this->assertSame([40.0, 120.0], [(float) $report->viewData('rows')->firstWhere('clave', 'DADO916')->amount, (float) $report->viewData('rows')->firstWhere('clave', 'DADO916')->returned]);
        $this->assertSame(150.0, (float) $report->viewData('totals')['MXN']);

        // Solo queda 1 por regresar.
        $this->actingAs($user)->post(route('warehouse.exits.return', $folio), ['quantities' => [$dadoLine->id => 2], 'reason' => 'Otra'])
            ->assertSessionHasErrors('quantities');

        // Sin permiso de entradas no se puede.
        $viewer = $this->user('consulta', [$this->matriz], ['ver', 'salidas']);
        $this->actingAs($viewer)->post(route('warehouse.exits.return', $folio), ['quantities' => [$dadoLine->id => 1], 'reason' => 'x'])->assertForbidden();
    }

    public function test_material_returns_to_stock_from_simple_exit(): void
    {
        $user = $this->user('almacenista', [$this->matriz]);
        $this->actingAs($user)->post(route('warehouse.material-exits.store'), ['cost_center_id' => $this->matriz->id, 'part_id' => $this->dado->id, 'quantity' => 4, 'carried_by' => 'Luis']);
        $exit = WarehouseMaterialExit::firstOrFail();
        $voucher = route('warehouse.material-exits.voucher', ['warehouseMaterialExit' => $exit, 'cost_center_id' => $this->matriz->id]);
        $return = route('warehouse.exits.return', $exit->voucher_number);
        $this->actingAs($user)->get($voucher)->assertOk()->assertSee('Registrar devolución al almacén')->assertSee($return);

        $this->actingAs($user)->post($return, ['quantities' => [$exit->id => 5], 'reason' => 'Sobró'])->assertSessionHasErrors('quantities');
        $this->actingAs($user)->post($return, ['quantities' => [$exit->id => 3], 'reason' => 'Sobró'])->assertRedirect($voucher);
        $this->assertSame(9.0, $this->stock($this->matriz, $this->dado));
        $this->assertSame(120.0, (float) $exit->fresh()->returned_cost);
        $this->actingAs($user)->get($voucher)->assertOk()->assertSee('Devuelto');

        // Todo devuelto: ya no ofrece el formulario.
        $this->actingAs($user)->post($return, ['quantities' => [$exit->id => 1], 'reason' => 'Error'])->assertRedirect($voucher);
        $this->actingAs($user)->get($voucher)->assertOk()->assertDontSee('</i> Registrar devolución al almacén', false);

        // Las salidas por ajuste de inventario o traspaso no se devuelven por aquí.
        $count = \App\Models\InventoryCount::create(['folio' => 'INV-1', 'cost_center_id' => $this->matriz->id]);
        $transfer = WarehouseTransfer::create(['folio' => 'TRA-1', 'origin_cost_center_id' => $this->matriz->id, 'destination_cost_center_id' => $this->charcas->id, 'status' => WarehouseTransfer::STATUS_CANCELLED, 'sent_at' => now()]);
        foreach (['INV-1-1' => ['inventory_count_id' => $count->id], 'TRA-1-1' => ['warehouse_transfer_id' => $transfer->id]] as $number => $origin) {
            $other = WarehouseMaterialExit::create(['cost_center_id' => $this->matriz->id, 'part_id' => $this->dado->id, 'quantity' => 1, 'exit_date' => now(),
                'source' => 'x', 'destination' => 'x', 'responsible' => 'x', 'status' => 'entregado', 'voucher_number' => $number, ...$origin]);
            $this->actingAs($user)->post(route('warehouse.exits.return', $number), ['quantities' => [$other->id => 1], 'reason' => 'x'])->assertNotFound();
        }
    }

    public function test_receiver_signs_exit_vouchers(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $user = $this->user('almacenista', [$this->matriz]);
        $this->actingAs($user)->post(route('warehouse.exits.store'), [
            'cost_center_id' => $this->matriz->id, 'exit_date' => now()->format('Y-m-d H:i'), 'responsible' => 'Joaquín', 'destination' => 'CONT008',
            'materials' => [['part_id' => $this->dado->id, 'quantity' => 1], ['part_id' => $this->guante->id, 'quantity' => 2]],
        ]);
        $folio = WarehouseMaterialExit::value('exit_folio');
        $url = route('warehouse.exits.delivered', $folio);
        $this->actingAs($user)->get(route('warehouse.exits.voucher', $folio))->assertOk()->assertSee('Firmar de recibido');

        // Sin firma o con algo que no es una imagen, no se guarda ni se entrega.
        $this->actingAs($user)->patch($url, ['signing' => 1, 'received_by' => 'Ana', 'signature' => ''])->assertSessionHasErrors('signature');
        $this->actingAs($user)->patch($url, ['signing' => 1, 'received_by' => 'Ana', 'signature' => 'data:image/png;base64,bm9wbmc='])->assertSessionHasErrors('signature');
        $this->assertSame(2, WarehouseMaterialExit::where('status', 'en_curso')->count());

        $this->actingAs($user)->patch($url, ['signing' => 1, 'received_by' => 'Ana Ruiz', 'signature' => $png])->assertRedirect(route('warehouse.exits.voucher', $folio));
        $this->assertSame(2, WarehouseMaterialExit::where('status', 'entregado')->where('received_by', 'Ana Ruiz')->whereNotNull('receiver_signed_at')->count());
        $this->actingAs($user)->get(route('warehouse.exits.voucher', $folio))->assertOk()->assertSee('Ana Ruiz')->assertSee('Firma de quien recibe')->assertDontSee('</i> Firmar de recibido', false);

        // La firma no se reemplaza, y no queda un archivo suelto del intento.
        $this->actingAs($user)->patch($url, ['signing' => 1, 'received_by' => 'Otro', 'signature' => $png])->assertSessionHasErrors('signature');
        $this->assertSame('Ana Ruiz', WarehouseMaterialExit::value('received_by'));
        $this->assertCount(1, \Illuminate\Support\Facades\Storage::disk('local')->allFiles('warehouse/signatures'));

        // También en la salida sencilla, aunque ya estuviera marcada como entregada.
        $this->actingAs($user)->post(route('warehouse.material-exits.store'), ['cost_center_id' => $this->matriz->id, 'part_id' => $this->dado->id, 'quantity' => 1, 'carried_by' => 'Luis']);
        $simple = WarehouseMaterialExit::whereNull('exit_folio')->firstOrFail();
        $this->actingAs($user)->patch(route('warehouse.material-exits.delivered', $simple))->assertRedirect();
        $this->assertSame('entregado', $simple->fresh()->status);
        $this->actingAs($user)->get(route('warehouse.material-exits.voucher', $simple))->assertOk()->assertSee('Firmar de recibido');
        $this->actingAs($user)->patch(route('warehouse.material-exits.delivered', $simple), ['signing' => 1, 'received_by' => 'Luis', 'signature' => $png])->assertRedirect();
        $this->actingAs($user)->get(route('warehouse.material-exits.voucher', $simple))->assertOk()->assertSee('Firma de quien recibe');

        // Solo consulta: ni ve el recuadro ni puede firmar.
        $viewer = $this->user('consulta', [$this->matriz], ['ver']);
        $this->actingAs($viewer)->patch($url, ['signing' => 1])->assertForbidden();
    }

    public function test_idle_report_lists_stock_without_recent_exits(): void
    {
        $this->travelTo('2026-12-12 10:00');
        $user = $this->user('almacenista', [$this->matriz]);
        $part = fn (string $clave) => Part::create(['name' => 'Material '.$clave, 'clave' => $clave, 'unit_cost' => 10, 'active' => true]);
        $entry = function (Part $part, string $date, float $quantity = 10) {
            WarehouseEntry::create(['cost_center_id' => $this->matriz->id, 'entry_type' => 'Compra', 'entry_date' => $date])
                ->materials()->create(['part_id' => $part->id, 'quantity' => $quantity]);
        };
        $exit = fn (Part $part, string $date, array $extra = []) => WarehouseMaterialExit::create([
            'cost_center_id' => $this->matriz->id, 'part_id' => $part->id, 'quantity' => 1, 'exit_date' => $date,
            'source' => 'x', 'destination' => 'x', 'responsible' => 'x', 'status' => 'entregado', ...$extra]);
        $legacy = fn (Part $part, string $type, string $date) => \App\Models\LegacyWarehouseMovement::create([
            'type' => $type, 'folio' => '1', 'moved_on' => $date, 'part_id' => $part->id, 'material_name' => $part->name, 'quantity' => 1]);

        $entry($old = $part('VIEJO'), '2025-01-10', 100);                                    // nunca ha salido
        $entry($used = $part('USADO'), '2025-01-10'); $exit($used, '2026-11-20');            // salió hace poco
        $entry($slow = $part('LENTO'), '2025-01-10'); $exit($slow, '2026-03-01');            // 9 meses sin salir
        $entry($part('NUEVO'), '2026-12-01');                                                // acaba de llegar
        $entry($empty = $part('AGOTADO'), '2025-01-10', 1); $exit($empty, '2025-02-01');     // sin existencia
        $entry($sisad = $part('SISADUSO'), '2026-12-01'); $legacy($sisad, 'salida', '2026-10-01');   // se usó en SISAD
        $entry($sisadOld = $part('SISADVIEJO'), '2026-12-01'); $legacy($sisadOld, 'entrada', '2020-05-01'); // detenido desde SISAD
        $entry($returned = $part('DEVUELTO'), '2025-01-10'); $line = $exit($returned, '2026-12-05', ['exit_folio' => 'SAL-X']);
        $this->actingAs($user)->post(route('warehouse.exits.return', 'SAL-X'), ['quantities' => [$line->id => 1], 'reason' => 'Error'])->assertSessionHasNoErrors();

        $keys = fn (array $query) => collect($this->actingAs($user)->get(route('warehouse.idle', ['cost_center_id' => $this->matriz->id, ...$query]))->assertOk()->viewData('rows')->items())->pluck('clave');
        $six = $keys(['meses' => 6]);
        $this->assertSame('VIEJO', $six->first()); // el más valioso primero
        $this->assertEqualsCanonicalizing(['VIEJO', 'LENTO', 'SISADVIEJO', 'DEVUELTO'], $six->all());
        $this->assertEqualsCanonicalizing(['VIEJO', 'SISADVIEJO', 'DEVUELTO'], $keys(['meses' => 12])->all());

        $csv = $this->actingAs($user)->get(route('warehouse.idle', ['cost_center_id' => $this->matriz->id, 'exportar' => 1]))->assertOk()->streamedContent();
        $this->assertStringContainsString('LENTO', $csv);
        $this->assertStringContainsString('2026-03-01', $csv);
        $this->assertStringNotContainsString('USADO', $csv);
    }
}
