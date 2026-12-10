<?php

namespace App\Http\Controllers;

use App\Services\MicrosoftDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class DirectoryController extends Controller
{
    public function index(Request $request, MicrosoftDirectory $directory): View
    {
        $search = trim($request->string('q')->toString());
        $department = $request->string('area')->toString();
        $users = [];
        $fetchedAt = null;
        $error = null;

        if ($directory->configured()) {
            try {
                // Recargar al momento solo lo pide Sistemas; los demás usan la copia de la última hora.
                $data = $directory->all($request->boolean('actualizar') && $request->user()->isSystemsUser());
                $users = $data['users'];
                $fetchedAt = $data['fetched_at'];
            } catch (RuntimeException $e) {
                report($e);
                $error = $request->user()->isSystemsUser() ? $e->getMessage() : 'No se pudo consultar Microsoft 365. Avisa a Sistemas.';
            }
        }

        $departments = collect($users)->pluck('department')->filter()->unique()->sort()->values();
        $needle = Str::of($search)->ascii()->lower()->toString();
        $filtered = collect($users)
            ->when($department !== '', fn ($c) => $c->where('department', $department))
            ->when($needle !== '', fn ($c) => $c->filter(fn ($u) => str_contains(
                Str::of(implode(' ', [$u['name'], $u['email'], $u['title'], $u['department'], $u['office'], $u['mobile'], ...$u['phones']]))->ascii()->lower()->toString(),
                $needle
            )))
            ->values();

        return view('directory.index', [
            'configured' => $directory->configured(),
            'users' => $filtered,
            'total' => count($users),
            'departments' => $departments,
            'search' => $search,
            'department' => $department,
            'fetchedAt' => $fetchedAt,
            'error' => $error,
        ]);
    }
}
