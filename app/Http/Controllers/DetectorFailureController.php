<?php

namespace App\Http\Controllers;

use App\Models\DetectorFailure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Fallas, reparaciones y reincidencias de los detectores de gas. Solo personal de Sistemas. */
class DetectorFailureController extends Controller
{
    public function index(Request $request): View
    {
        $failures = DetectorFailure::with('progressNotes')
            ->when($request->filled('serie'), fn ($q) => $q->where('serial', 'like', '%'.mb_strtoupper($request->string('serie')->trim()).'%'))
            ->when($request->filled('centro'), fn ($q) => $q->where('cost_center', $request->string('centro')))
            ->when($request->filled('estado'), fn ($q) => $q->where('status', $request->string('estado')))
            ->when($request->boolean('reincidencias'), fn ($q) => $q->recurrent())
            ->orderByDesc('failed_on')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('detector-failures.index', [
            'failures' => $failures,
            'recurrent' => DetectorFailure::recurrent()->whereIn('id', $failures->pluck('id'))->pluck('id')->all(),
            'failure' => new DetectorFailure(['failed_on' => today(), 'status' => DetectorFailure::REPAIRED]),
            'serials' => $this->serials(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $failure = DetectorFailure::create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('detector-failures.index')->with('status', 'Falla del detector '.$failure->serial.' registrada'
            .(DetectorFailure::recurrent()->whereKey($failure->id)->exists() ? ' como reincidencia.' : '.'));
    }

    public function edit(DetectorFailure $failure): View
    {
        return view('detector-failures.edit', ['failure' => $failure, 'serials' => $this->serials()]);
    }

    public function update(Request $request, DetectorFailure $failure): RedirectResponse
    {
        $failure->update($this->validated($request));

        return redirect()->route('detector-failures.index')->with('status', 'Falla del detector '.$failure->serial.' actualizada.');
    }

    private function serials(): \Illuminate\Support\Collection
    {
        return DetectorFailure::distinct()->orderBy('serial')->pluck('serial');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'failed_on' => ['required', 'date', 'before_or_equal:today'],
            'serial' => ['required', 'string', 'max:40'],
            'failure' => ['required', Rule::in(DetectorFailure::FAILURES)],
            'repair' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(DetectorFailure::STATUSES)],
            'closed_on' => ['nullable', 'date', 'after_or_equal:failed_on', 'before_or_equal:today'],
            'cost_center' => ['required', Rule::in(DetectorFailure::COST_CENTERS)],
        ]);
        $data['serial'] = mb_strtoupper(trim($data['serial']));

        return $data;
    }
}
