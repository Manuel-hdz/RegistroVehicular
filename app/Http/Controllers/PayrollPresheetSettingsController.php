<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\PayrollPresheetDesignee;
use App\Models\User;
use App\Services\SystemAudit;
use App\Support\PresheetDeadline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** RH designa quién captura la pre-nómina de cada unidad y hasta cuándo se envía. */
class PayrollPresheetSettingsController extends Controller
{
    public function index(): View
    {
        return view('presheets.settings', [
            'rule' => PresheetDeadline::rule(),
            'units' => HrUnit::where('active', true)->orderBy('name')->get(),
            'designees' => PayrollPresheetDesignee::with('user')->get()->sortBy('user.name')->groupBy('hr_unit_id'),
            'users' => User::where('active', true)->orderBy('name')->get(['id', 'name', 'username', 'department']),
        ]);
    }

    public function rule(Request $request): RedirectResponse
    {
        $data = $request->validate(['day' => ['required', Rule::in(array_keys(PresheetDeadline::DAYS))], 'time' => ['required', 'date_format:H:i'], 'notice' => ['required', 'integer', 'between:1,3']]);
        PresheetDeadline::saveRule((int) $data['day'], $data['time'], (int) $data['notice']);

        return back()->with('status', 'Fecha límite guardada.');
    }

    /** Fecha límite de una sola semana; vacía vuelve a la de siempre. */
    public function week(Request $request, string $week): RedirectResponse
    {
        abort_unless(Carbon::canBeCreatedFromFormat($week, 'Y-m-d') && PresheetDeadline::rule(), 404);
        $start = Carbon::createFromFormat('Y-m-d', $week)->startOfDay();
        abort_unless($start->isThursday(), 404);
        $data = $request->validate(['deadline' => ['nullable', 'date', 'after:'.$start->toDateString(), 'before:'.$start->copy()->addDays(14)->toDateString()]],
            ['deadline.after' => 'La fecha límite debe ser posterior al inicio de la semana.', 'deadline.before' => 'La fecha límite no puede pasar de una semana después del cierre.']);
        PresheetDeadline::saveWeek($start, ($data['deadline'] ?? null) ? Carbon::parse($data['deadline']) : null);

        return back()->with('status', ($data['deadline'] ?? null) ? 'Fecha límite cambiada solo para esta semana.' : 'La semana vuelve a la fecha límite de siempre.');
    }

    /** Designa a un usuario (o cambia su correo) y le da el permiso de capturar. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_unit_id' => ['required', Rule::exists('hr_units', 'id')->where('active', true)],
            'user_id' => ['required', Rule::exists('users', 'id')->where('active', true)],
            'email' => ['nullable', 'email', 'max:255'],
        ], ['user_id.required' => 'Elige al usuario.', 'hr_unit_id.required' => 'Elige la unidad.'], ['email' => 'correo']);
        $user = User::findOrFail($data['user_id']);
        DB::transaction(function () use ($data, $user) {
            PayrollPresheetDesignee::updateOrCreate(['hr_unit_id' => $data['hr_unit_id'], 'user_id' => $user->id], ['email' => $data['email'] ?? null]);
            $this->permissions($user, fn (array $actions) => array_values(array_unique([...$actions, 'ver', 'capturar'])));
        });

        return back()->with('status', $user->name.' ya puede capturar la pre-nómina de '.HrUnit::find($data['hr_unit_id'])->name.'.');
    }

    /** Quita la designación; si era su última unidad, también el permiso. */
    public function destroy(PayrollPresheetDesignee $designee): RedirectResponse
    {
        $user = $designee->user;
        DB::transaction(function () use ($designee, $user) {
            $designee->delete();
            if (! PayrollPresheetDesignee::seesAll($user) && ! PayrollPresheetDesignee::where('user_id', $user->id)->exists()) {
                $this->permissions($user, fn (array $actions) => array_values(array_diff($actions, ['ver', 'capturar'])));
            }
        });

        return back()->with('status', $user->name.' ya no captura la pre-nómina de '.$designee->unit->name.'.');
    }

    private function permissions(User $user, callable $change): void
    {
        $before = is_array($user->module_actions) ? $user->module_actions : [];
        $after = array_filter(['prenomina' => $change($before['prenomina'] ?? [])] + $before);
        if ($after == $before) {
            return;
        }
        $user->update(['module_actions' => $after]);
        app(SystemAudit::class)->record('updated', 'Permiso de pre-nómina actualizado al designar quién captura.', [
            'subject_type' => 'users', 'subject_id' => $user->id, 'before_values' => ['module_actions' => $before], 'after_values' => ['module_actions' => $after],
        ]);
    }
}
