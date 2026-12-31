<?php

namespace App\Http\Controllers;

use App\Models\HrUnit;
use App\Models\JobProfile;
use App\Models\Personnel;
use App\Models\SalaryScale;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Catálogos de reclutamiento: perfiles de puesto, tabuladores de sueldo y unidades con quién captura en cada una. */
class RecruitmentCatalogController extends Controller
{
    public function profiles(Request $request): View
    {
        return view('recruitment.profiles', [
            'profiles' => JobProfile::orderByDesc('active')->orderBy('name')->get(),
            'editing' => JobProfile::find($request->integer('editar')) ?? new JobProfile(['active' => true]),
            'canEdit' => $request->user()->canPerform('reclutamiento', 'catalogos'),
        ]);
    }

    public function saveProfile(Request $request, ?JobProfile $profile = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('job_profiles', 'name')->ignore($profile)],
            'area' => ['nullable', 'string', 'max:120'],
            'education_level' => ['nullable', Rule::in(Personnel::EDUCATION_LEVELS)],
            'experience' => ['nullable', 'string', 'max:255'],
            'functions' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:5000'],
        ], ['name.unique' => 'Ya existe un perfil con ese nombre.']) + ['active' => $request->boolean('active')];
        $profile ? $profile->update($data) : JobProfile::create($data);

        return redirect()->route('recruitment.profiles.index')->with('status', 'Perfil de puesto guardado.');
    }

    public function scales(Request $request): View
    {
        return view('recruitment.scales', [
            'scales' => HrUnit::limit(SalaryScale::query(), $request->user())->with(['unit', 'profile'])
                ->when($request->integer('unidad'), fn ($q, $id) => $q->where('hr_unit_id', $id))->get()
                ->sortBy([fn ($a, $b) => strcmp($a->unit->name, $b->unit->name), fn ($a, $b) => strcmp($a->profile->name, $b->profile->name)]),
            'units' => HrUnit::visibleTo($request->user())->get(),
            'profiles' => JobProfile::where('active', true)->orderBy('name')->get(),
        ]);
    }

    /** Un tabulador por unidad y puesto: volver a capturarlo lo actualiza. */
    public function saveScale(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hr_unit_id' => ['required', Rule::in(HrUnit::options($request->user())->pluck('id')->all())],
            'job_profile_id' => ['required', 'exists:job_profiles,id'],
            'daily_min' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'daily_max' => ['required', 'numeric', 'gte:daily_min', 'max:999999'],
            'effective_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], ['daily_max.gte' => 'El sueldo máximo no puede ser menor que el mínimo.']);
        SalaryScale::updateOrCreate(['hr_unit_id' => $data['hr_unit_id'], 'job_profile_id' => $data['job_profile_id']], $data);

        return redirect()->route('recruitment.scales.index')->with('status', 'Tabulador guardado.');
    }

    public function destroyScale(Request $request, SalaryScale $scale): RedirectResponse
    {
        HrUnit::authorize($request->user(), $scale->hr_unit_id);
        $scale->delete();

        return back()->with('status', 'Tabulador eliminado.');
    }

    public function units(Request $request): View
    {
        abort_unless(HrUnit::seesAll($request->user()), 403);

        return view('recruitment.units', [
            'units' => HrUnit::with('users:id,name')->orderByDesc('active')->orderBy('name')->get(),
            'users' => $this->assignable(),
            // Centros de costos del personal activo que todavía no son unidad.
            'missing' => Personnel::where('active', true)->whereNotNull('cost_control_name')->where('cost_control_name', '!=', '')
                ->whereNotIn('cost_control_name', HrUnit::pluck('name'))->distinct()->orderBy('cost_control_name')->pluck('cost_control_name'),
            'canEdit' => $request->user()->canPerform('reclutamiento', 'catalogos'),
        ]);
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        abort_unless(HrUnit::seesAll($request->user()), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:120', 'unique:hr_units,name']], ['name.unique' => 'Esa unidad ya existe.']);
        HrUnit::create($data);

        return back()->with('status', 'Unidad agregada.');
    }

    public function updateUnit(Request $request, HrUnit $unit): RedirectResponse
    {
        abort_unless(HrUnit::seesAll($request->user()), 403);
        $request->validate(['users' => ['array'], 'users.*' => [Rule::in($this->assignable()->pluck('id')->all())]]);
        $unit->update(['active' => $request->boolean('active')]);
        $unit->users()->sync($request->input('users', []));

        return back()->with('status', "Unidad {$unit->name} actualizada.");
    }

    /** Usuarios con permiso de Reclutamiento que no ven todas las unidades: a ellos se les asigna la suya. */
    private function assignable()
    {
        return User::where('active', true)->orderBy('name')->get()
            ->filter(fn (User $user) => ($user->canAccessModule('reclutamiento') || $user->canAccessModule('prenomina')) && ! HrUnit::seesAll($user))->values();
    }
}
