<?php

namespace App\Http\Controllers;

use App\Models\FailureCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Mantenimiento: catálogo de problemas, causas y soluciones para clasificar las fallas. */
class FailureCodeController extends Controller
{
    public function index(Request $request): View
    {
        return view('failure-codes.index', [
            'codes' => FailureCode::withCount(['problemRepairs', 'causeRepairs', 'remedyRepairs'])->orderByDesc('active')->orderBy('name')->get()->groupBy('kind'),
            'canEdit' => $request->user()->canPerform('mantenimiento', 'reparaciones'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => mb_strtoupper(trim((string) $request->input('name')))]);
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(FailureCode::KINDS))],
            'name' => ['required', 'string', 'max:80', Rule::unique('failure_codes')->where('kind', $request->input('kind'))],
        ]);
        FailureCode::create($data);

        return redirect()->route('failure-codes.index')->with('status', FailureCode::KINDS[$data['kind']].' '.$data['name'].' agregado.');
    }

    /** Se desactiva en lugar de borrar: las órdenes ya clasificadas lo conservan. */
    public function toggle(FailureCode $failureCode): RedirectResponse
    {
        $failureCode->update(['active' => ! $failureCode->active]);

        return redirect()->route('failure-codes.index')->with('status', $failureCode->name.($failureCode->active ? ' activado.' : ' desactivado.'));
    }
}
