<?php

namespace App\Http\Controllers;

use App\Services\TailscaleNetwork;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Sistemas: equipos y unidades conectados por Tailscale (solo lectura). */
class TailscaleController extends Controller
{
    public function index(Request $request, TailscaleNetwork $network): View
    {
        $data = ['configured' => $network->configured(), 'error' => null, 'devices' => collect(), 'fetchedAt' => null];
        if ($data['configured']) {
            try {
                $result = $network->devices($request->boolean('actualizar'));
                $data['devices'] = collect($result['devices']);
                $data['fetchedAt'] = $result['fetched_at'];
            } catch (RuntimeException $e) {
                $data['error'] = $e->getMessage();
            }
        }
        $all = $data['devices'];
        $status = (string) $request->query('estado', '');
        $search = mb_strtolower(trim((string) $request->query('buscar', '')));
        $data['devices'] = $all->filter(fn ($d) => ($status === '' || ($status === 'en-linea') === $d['online'])
            && ($search === '' || str_contains(mb_strtolower($d['name'].' '.$d['ip'].' '.implode(' ', $d['tags']).' '.implode(' ', array_column($d['routes'], 'cidr'))), $search)));

        return view('tailscale.index', $data + [
            'status' => $status, 'search' => $search,
            'totals' => ['all' => $all->count(), 'online' => $all->where('online', true)->count(),
                'expiring' => $all->filter(fn ($d) => $d['expires']?->lt(now()->addDays(30)))->count(), 'updates' => $all->where('update', true)->count()],
        ]);
    }
}
