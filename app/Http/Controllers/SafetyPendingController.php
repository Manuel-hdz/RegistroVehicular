<?php

namespace App\Http\Controllers;

use App\Models\SafetyAction;
use App\Models\SafetyFinding;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendientes de seguridad: anomalías abiertas y acciones sin cumplir, primero lo que vence antes. */
class SafetyPendingController extends Controller
{
    public function index(Request $request): View
    {
        $like = '%'.trim((string) $request->query('q')).'%';
        $pending = fn ($query, string $closed) => $query->whereNull($closed)
            ->when($request->boolean('vencidos'), fn ($q) => $q->where('due_on', '<', today()->toDateString()))
            ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')->get();

        return view('safety.pending', [
            'findings' => $pending(SafetyFinding::with('inspection')->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('finding', 'like', $like)->orWhere('area', 'like', $like)->orWhere('place', 'like', $like)->orWhere('responsible', 'like', $like))), 'closed_on'),
            'actions' => $pending(SafetyAction::with('incident')->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('action', 'like', $like)->orWhere('responsible', 'like', $like)->orWhereHas('incident', fn ($i) => $i->where('area', 'like', $like)))), 'done_on'),
            'canCloseFindings' => $request->user()->canPerform('seguridad', 'recorridos'),
            'canCompleteActions' => $request->user()->canPerform('seguridad', 'accidentes'),
        ]);
    }
}
