<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Mi equipo": el administrador de un módulo asigna acciones a los auxiliares
 * de su mismo departamento, solo dentro de los módulos de ese departamento.
 */
class TeamPermissionController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user();
        $modules = $this->managedModules($manager);
        abort_if($modules === [], 403, 'Solo los administradores de módulo tienen equipo.');

        $members = User::query()
            ->where('role', 'user')
            ->whereKeyNot($manager->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (User $member) => $manager->canManageTeamMember($member))
            ->values();

        return view('team.index', [
            'members' => $members,
            'modules' => $modules,
            'selectedMember' => $members->firstWhere('id', (int) $request->input('member')),
        ]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $manager = $request->user();
        $modules = $this->managedModules($manager);
        abort_unless($modules !== [] && $manager->canManageTeamMember($member), 403);

        // Solo se reemplazan las acciones de los módulos que administra; lo demás se conserva.
        $current = is_array($member->module_actions) ? $member->module_actions : [];
        $submitted = UserController::sanitizeModuleActions($request->input('module_actions', []), array_keys($modules));
        foreach (array_keys($modules) as $module) {
            unset($current[$module]);
            if (isset($submitted[$module])) {
                $current[$module] = $submitted[$module];
            }
        }

        $before = $member->module_actions;
        $member->update(['module_actions' => $current]);

        app(SystemAudit::class)->record('updated', 'Permisos de auxiliar actualizados por su administrador de módulo.', [
            'subject_type' => 'users',
            'subject_id' => $member->id,
            'before_values' => ['module_actions' => $before],
            'after_values' => ['module_actions' => $current],
        ]);

        return redirect()->route('team.index', ['member' => $member->id])->with('status', 'Permisos de '.$member->name.' actualizados.');
    }

    private function managedModules(User $manager): array
    {
        return array_intersect_key(User::modules(), array_flip($manager->managedTeamModules()));
    }
}
