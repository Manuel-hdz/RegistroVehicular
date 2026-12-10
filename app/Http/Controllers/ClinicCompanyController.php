<?php

namespace App\Http\Controllers;

use App\Models\ClinicCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Clínica: catálogo de empresas externas a las que se da servicio. */
class ClinicCompanyController extends Controller
{
    public function index(Request $request): View
    {
        return view('clinic.companies', [
            'companies' => ClinicCompany::orderByDesc('active')->orderBy('name')->get(),
            'editing' => ClinicCompany::find($request->integer('editar')) ?? new ClinicCompany(['active' => true]),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = ClinicCompany::create($this->validated($request));

        return redirect()->route('clinic.companies.index')->with('status', 'Empresa '.$company->name.' registrada.');
    }

    public function update(Request $request, ClinicCompany $company): RedirectResponse
    {
        $company->update($this->validated($request, $company));

        return redirect()->route('clinic.companies.index')->with('status', 'Empresa '.$company->name.' actualizada.');
    }

    private function validated(Request $request, ?ClinicCompany $company = null): array
    {
        $request->merge(['name' => mb_strtoupper(trim((string) $request->input('name')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('clinic_companies', 'name')->ignore($company)],
            'legal_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        return $data + ['active' => $request->boolean('active')];
    }
}
