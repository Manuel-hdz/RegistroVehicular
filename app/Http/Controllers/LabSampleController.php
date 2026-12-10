<?php

namespace App\Http\Controllers;

use App\Models\LabBreak;
use App\Models\LabSample;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Muestras de concreto y sus rupturas a compresión. */
class LabSampleController extends Controller
{
    public function index(Request $request): View
    {
        // Rupturas que tocan en los próximos 3 días (o ya vencidas) de muestras coladas en los últimos 35 días.
        $due = LabSample::with('breaks')->where('cast_on', '>=', now()->subDays(35)->toDateString())->orderBy('cast_on')->get()
            ->flatMap(fn (LabSample $s) => collect(LabSample::AGES)
                ->reject(fn ($age) => $s->breaks->contains('age_days', $age))
                ->map(fn ($age) => ['sample' => $s, 'age' => $age, 'date' => $s->cast_on->copy()->addDays($age)])
                ->filter(fn ($row) => $row['date']->lte(now()->addDays(3)) && $row['date']->gte(now()->subDays(7))))
            ->sortBy('date')->values();

        return view('lab.index', [
            'samples' => LabSample::with('breaks')
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('folio', 'like', '%'.$request->q.'%')->orWhere('location', 'like', '%'.$request->q.'%')))
                ->when($request->filled('mezcla'), fn ($q) => $q->where('mix', $request->mezcla))
                ->orderByDesc('cast_on')->orderByDesc('id')->paginate(25)->withQueryString(),
            'due' => $due,
            'mixes' => LabSample::whereNotNull('mix')->distinct()->orderBy('mix')->pluck('mix'),
            'canEdit' => $request->user()->canPerform('laboratorio', 'capturar'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new LabSample(['cast_on' => now(), 'design_strength' => 250, 'diameter' => 7]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $sample = LabSample::create($data + ['folio' => LabSample::nextFolio(now()->parse($data['cast_on'])), 'user_id' => $request->user()->id]);

        return redirect()->route('lab.show', $sample)->with('status', 'Muestra '.$sample->folio.' registrada.');
    }

    public function show(Request $request, LabSample $sample): View
    {
        return view('lab.show', ['sample' => $sample->load('breaks'), 'canEdit' => $request->user()->canPerform('laboratorio', 'capturar')]);
    }

    public function edit(LabSample $sample): View
    {
        return $this->form($sample);
    }

    public function update(Request $request, LabSample $sample): RedirectResponse
    {
        $sample->update($this->validated($request));

        return redirect()->route('lab.show', $sample)->with('status', 'Muestra actualizada.');
    }

    public function storeBreak(Request $request, LabSample $sample): RedirectResponse
    {
        $data = $request->validate([
            'age_days' => ['required', 'integer', 'min:1', 'max:365'],
            'tested_on' => ['required', 'date', 'after_or_equal:'.$sample->cast_on->toDateString(), 'before_or_equal:today'],
            'load_kg' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $break = $sample->breaks()->create($data);

        return back()->with('status', 'Ruptura a '.$break->age_days.' días: '.number_format($break->strength($sample), 1).' kg/cm² ('.number_format($break->percent($sample), 1).'% de f\'c).');
    }

    public function destroyBreak(LabBreak $break): RedirectResponse
    {
        $break->delete();

        return back()->with('status', 'Ruptura eliminada.');
    }

    private function form(LabSample $sample): View
    {
        return view('lab.form', ['sample' => $sample, 'mixes' => LabSample::whereNotNull('mix')->distinct()->orderBy('mix')->pluck('mix')]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'location' => ['required', 'string', 'max:150'],
            'mix' => ['nullable', 'string', 'max:60'],
            'sample_type' => ['nullable', 'string', 'max:60'],
            'cast_on' => ['required', 'date', 'before_or_equal:today'],
            'slump' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'design_strength' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'diameter' => ['required', 'numeric', 'gt:0', 'max:999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
