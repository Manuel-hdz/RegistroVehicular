<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\Vehicle;
use App\Services\PreventiveSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Lo que se abre al escanear el QR pegado en el equipo, y las etiquetas para imprimir esos QR. */
class EquipmentQrController extends Controller
{
    public function show(Request $request, string $identifier, PreventiveSchedule $schedule): View
    {
        $vehicle = Vehicle::whereRaw('UPPER(TRIM(identifier)) = ?', [mb_strtoupper(trim($identifier))])->first();
        abort_unless($vehicle, 404, 'El equipo «'.$identifier.'» no está en el catálogo de unidades.');
        $user = $request->user();

        return view('equipment-qr.show', [
            'vehicle' => $vehicle,
            'preventive' => $schedule->rows(collect([$vehicle]))->first(),
            'lastReading' => $vehicle->meterReadings()->latest('read_on')->latest('id')->first(),
            'openOrders' => $vehicle->repairs()->whereIn('status', Repair::OPEN)->latest('started_at')->get(),
            'canReadings' => $user->canPerform('mantenimiento', 'preventivo'),
            'canChecklist' => $user->canPerform('mantenimiento', 'checklist'),
            'todayChecklist' => \App\Models\EquipmentChecklist::where('vehicle_id', $vehicle->id)->where('checked_at', '>=', today())->latest('checked_at')->first(),
            'canWorkOrders' => $user->canPerform('mantenimiento', 'reparaciones'),
            'canPhoto' => $user->canAccessSection('administracion'),
        ]);
    }

    /** Pantalla de solo escanear: se instala en el celular como app web y manda a la página del equipo. */
    public function scan(): View
    {
        return view('equipment-qr.scan');
    }

    /** Manifiesto de la app web; público porque el navegador lo pide sin la sesión. */
    public function manifest(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'name' => 'Escáner de equipos CLF', 'short_name' => 'Escáner', 'lang' => 'es-MX',
            'start_url' => route('equipment-qr.scan'), 'scope' => url('/mantenimiento').'/', 'display' => 'standalone',
            'background_color' => '#0f6b4a', 'theme_color' => '#0f6b4a',
            'icons' => [
                ['src' => \App\Providers\AppServiceProvider::publicAsset('images/escaner-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => \App\Providers\AppServiceProvider::publicAsset('images/escaner-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    public function labels(Request $request): View
    {
        $vehicles = Vehicle::where('active', true)
            ->when($request->filled('area'), fn ($q) => $q->where('area', $request->string('area')->toString()))
            ->when($request->filled('familia'), fn ($q) => $q->where('family', $request->string('familia')->toString()))
            ->when($request->filled('buscar'), fn ($q) => $q->where(fn ($q) => $q->where('identifier', 'like', '%'.$request->string('buscar').'%')->orWhere('unit_name', 'like', '%'.$request->string('buscar').'%')))
            ->orderBy('identifier')->get(['id', 'identifier', 'unit_name', 'family', 'area']);

        return view('equipment-qr.labels', [
            'vehicles' => $vehicles,
            'areas' => Vehicle::where('active', true)->whereNotNull('area')->distinct()->orderBy('area')->pluck('area'),
            'families' => Vehicle::where('active', true)->whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
        ]);
    }
}
