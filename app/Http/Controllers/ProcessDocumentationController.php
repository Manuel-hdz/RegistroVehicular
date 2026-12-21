<?php

namespace App\Http\Controllers;

use App\Models\ProcessDocumentation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Avance de la documentación de procesos por departamento. Solo personal de Sistemas. */
class ProcessDocumentationController extends Controller
{
    public function index(): View
    {
        return view('process-documentations.index', ['processes' => ProcessDocumentation::orderBy('department')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['department' => ['required', 'string', 'max:60', 'unique:process_documentations,department']] + $this->rules());
        ProcessDocumentation::create($data);

        return back()->with('status', 'Departamento agregado.');
    }

    public function update(Request $request, ProcessDocumentation $process): RedirectResponse
    {
        $process->update($request->validate($this->rules()));

        return back()->with('status', 'Avance de '.$process->department.' actualizado.');
    }

    private function rules(): array
    {
        return ['total' => ['required', 'integer', 'min:1', 'max:999'], 'documented' => ['required', 'integer', 'min:0', 'lte:total']];
    }
}
