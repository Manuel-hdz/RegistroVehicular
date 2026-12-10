<?php

namespace App\Http\Controllers;

use App\Models\StarlinkTerminal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Sistemas: estado de las antenas Starlink de cada sitio. */
class StarlinkMonitorController extends Controller
{
    public function index(): View
    {
        $since = now()->subDay();
        $stats = DB::table('starlink_readings')->where('reported_at', '>=', $since)
            ->selectRaw("starlink_terminal_id, COUNT(*) AS reports, SUM(CASE WHEN state = ? THEN 1 ELSE 0 END) AS connected, AVG(latency_ms) AS latency, MAX(obstruction) AS obstruction",
                [StarlinkTerminal::CONNECTED])
            ->groupBy('starlink_terminal_id')->get()->keyBy('starlink_terminal_id');

        return view('starlink.index', [
            'terminals' => StarlinkTerminal::orderBy('site')->orderBy('name')->get(),
            'stats' => $stats,
            // 288 reportes esperados en 24 h (uno cada 5 minutos).
            'expected' => 24 * 60 / 5,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:starlink_terminals,name'],
            'site' => ['nullable', 'string', 'max:120'],
        ]);
        $token = Str::random(48);
        $terminal = StarlinkTerminal::create($data + ['token_hash' => hash('sha256', $token)]);

        return redirect()->route('starlink.index')->with('starlinkToken', ['name' => $terminal->name, 'token' => $token]);
    }

    /** Clave nueva (por ejemplo si se perdió o se cambió la PC del sitio): la anterior deja de servir. */
    public function regenerate(StarlinkTerminal $terminal): RedirectResponse
    {
        $token = Str::random(48);
        $terminal->update(['token_hash' => hash('sha256', $token)]);

        return redirect()->route('starlink.index')->with('starlinkToken', ['name' => $terminal->name, 'token' => $token]);
    }
}
