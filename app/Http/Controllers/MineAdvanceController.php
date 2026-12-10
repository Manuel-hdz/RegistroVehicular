<?php

namespace App\Http\Controllers;

use App\Models\MineAdvance;
use App\Models\Repair;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Bitácora de avance de obra en mina, con totales por obra y explosivos del periodo. */
class MineAdvanceController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('desde') ?? now()->startOfMonth();
        $to = $request->date('hasta') ?? now();
        $filtered = MineAdvance::whereDate('advanced_on', '>=', $from)->whereDate('advanced_on', '<=', $to)
            ->when($request->filled('obra'), fn ($q) => $q->where('work', 'like', '%'.$request->obra.'%'));

        return view('mine.index', [
            'advances' => (clone $filtered)->withSum('explosives', 'quantity')->orderByDesc('advanced_on')->orderByDesc('id')->paginate(30)->withQueryString(),
            'byWork' => (clone $filtered)->select('work', DB::raw('SUM(advance) AS meters'), DB::raw('COUNT(*) AS entries'), DB::raw('SUM(shots) AS shots'))
                ->groupBy('work')->orderByDesc('meters')->get(),
            'explosives' => DB::table('mine_advance_explosives')->whereIn('mine_advance_id', (clone $filtered)->select('id'))
                ->select('product', 'unit', DB::raw('SUM(quantity) AS total'))->groupBy('product', 'unit')->orderBy('product')->get(),
            'from' => $from, 'to' => $to,
            'canEdit' => $request->user()->canPerform('desarrollo', 'capturar'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new MineAdvance(['advanced_on' => now(), 'client' => MineAdvance::latest('id')->value('client')]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request) {
            $advance = MineAdvance::create($data + ['folio' => MineAdvance::nextFolio(now()->parse($data['advanced_on'])), 'user_id' => $request->user()->id]);
            $this->syncExplosives($advance, $data['explosives']);
        });

        return redirect()->route('mine.index')->with('status', number_format($data['advance'], 1).' m de avance registrados en '.$data['work'].'.');
    }

    public function edit(MineAdvance $advance): View
    {
        return $this->form($advance->load('explosives'));
    }

    public function update(Request $request, MineAdvance $advance): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($advance, $data) {
            $advance->update($data);
            $this->syncExplosives($advance, $data['explosives']);
        });

        return redirect()->route('mine.index')->with('status', 'Avance '.$advance->folio.' actualizado.');
    }

    private function form(MineAdvance $advance): View
    {
        $places = MineAdvance::select('client', 'area', 'block', 'work')->distinct()->get();

        return view('mine.form', ['advance' => $advance, 'places' => $places]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'advanced_on' => ['required', 'date', 'before_or_equal:today'],
            'shift' => ['nullable', Rule::in(array_keys(Repair::SHIFTS))],
            'client' => ['nullable', 'string', 'max:60'],
            'area' => ['nullable', 'string', 'max:60'],
            'block' => ['nullable', 'string', 'max:60'],
            'work' => ['required', 'string', 'max:120'],
            'section' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'advance' => ['required', 'numeric', 'min:0', 'max:999'],
            'shots' => ['nullable', 'integer', 'min:0', 'max:999'],
            'hole_length' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'holes_drilled' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'anchors' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:300'],
            'explosives' => ['nullable', 'array'],
            'explosives.*.product' => ['nullable', 'string', 'max:60'],
            'explosives.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]) + ['explosives' => []];
        foreach (['client', 'area', 'block', 'work'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? mb_strtoupper(trim($data[$field])) : null;
        }

        return $data;
    }

    /** Reemplaza los explosivos con los del formulario; la unidad sale del catálogo cuando el producto es conocido. */
    private function syncExplosives(MineAdvance $advance, array $rows): void
    {
        $advance->explosives()->delete();
        foreach ($rows as $row) {
            $product = mb_strtoupper(trim((string) ($row['product'] ?? '')));
            if ($product !== '' && (float) ($row['quantity'] ?? 0) > 0) {
                $advance->explosives()->create(['product' => $product, 'unit' => MineAdvance::EXPLOSIVES[$product] ?? null, 'quantity' => $row['quantity']]);
            }
        }
    }
}
