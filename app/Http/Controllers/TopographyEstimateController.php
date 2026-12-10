<?php

namespace App\Http\Controllers;

use App\Models\TopographyEstimate;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Histórico de estimaciones de Topografía (SISAD, 2012-2014). Solo consulta. */
class TopographyEstimateController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('anio') ?: null;
        $work = trim((string) $request->query('obra', ''));
        $filtered = TopographyEstimate::query()
            ->when($year, fn ($q) => $q->where('estimated_on', '>=', "$year-01-01")->where('estimated_on', '<', ($year + 1).'-01-01'))
            ->when($work !== '', fn ($q) => $q->where('work', 'like', "%{$work}%"));

        return view('mine.estimates', [
            'year' => $year, 'work' => $work,
            'years' => TopographyEstimate::selectRaw('DISTINCT substr(estimated_on, 1, 4) AS y')->orderBy('y')->pluck('y'),
            'totals' => (clone $filtered)->selectRaw('COUNT(*) AS entries, COUNT(DISTINCT work) AS works, SUM(total_mn) AS mn, SUM(total_usd) AS usd, SUM(amount) AS amount')->first(),
            'estimates' => $filtered->orderByDesc('estimated_on')->orderByDesc('legacy_id')->paginate(50)->withQueryString(),
        ]);
    }
}
