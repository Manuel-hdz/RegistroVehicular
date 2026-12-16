<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierEvaluation;
use App\Services\SystemAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $activity = $request->string('activo')->toString() ?: 'si';

        $suppliers = Supplier::query()
            ->withCount('purchaseOrders')
            ->with('latestEvaluation')
            ->when($activity !== 'todos', fn ($query) => $query->where('active', $activity === 'si'))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('business_name', 'like', '%'.$search.'%')
                ->orWhere('rfc', 'like', '%'.$search.'%')
                ->orWhere('supplies', 'like', '%'.$search.'%')
                ->orWhere('contact_name', 'like', '%'.$search.'%')))
            ->orderBy('business_name')
            ->paginate(25)
            ->appends($request->query());

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'activity' => $activity,
            'canManage' => $request->user()->canPerform('compras', 'proveedores'),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = Supplier::create($this->validated($request));
        $this->audit('created', 'Proveedor '.$supplier->business_name.' registrado.', $supplier);

        return redirect()->route('suppliers.index', ['search' => $supplier->rfc])
            ->with('status', 'Proveedor registrado.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));
        $this->audit('updated', 'Proveedor '.$supplier->business_name.' actualizado.', $supplier);

        return redirect()->route('suppliers.index', ['search' => $supplier->rfc, 'activo' => 'todos'])
            ->with('status', 'Proveedor actualizado.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        $request->merge(['rfc' => Str::upper(preg_replace('/\s+/', '', (string) $request->input('rfc')))]);

        // Los RFC importados de SISAD pueden no cumplir el formato: si no se cambia, se respeta.
        $rfcRules = ['required', 'string', 'max:13', Rule::unique('suppliers', 'rfc')->ignore($supplier?->id)];
        if (! $supplier || $request->input('rfc') !== $supplier->rfc) {
            $rfcRules[] = 'regex:/^[A-Z&Ñ]{3,4}\d{6}[A-Z0-9]{3}$/u';
        }

        $data = $request->validate([
            'rfc' => $rfcRules,
            'business_name' => ['required', 'string', 'max:150'],
            'street' => ['nullable', 'string', 'max:100'],
            'exterior_number' => ['nullable', 'string', 'max:20'],
            'interior_number' => ['nullable', 'string', 'max:20'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone_alt' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'email_alt' => ['nullable', 'email', 'max:120'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'supplies' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'bank' => ['nullable', Rule::in(Supplier::BANKS)],
            // Solo se valida y guarda el dato con el que se le paga según su banco.
            'account_number' => [Rule::excludeIf($request->input('bank') !== Supplier::BBVA), 'required', 'digits:10'],
            'clabe' => [Rule::excludeIf(blank($request->input('bank')) || $request->input('bank') === Supplier::BBVA), 'required', 'digits:18',
                fn ($attribute, $value, $fail) => Supplier::validClabe((string) $value) ?: $fail('La CLABE no es válida: revisa los 18 dígitos.')],
        ], [
            'account_number.required' => 'Con BBVA captura el número de cuenta.',
            'account_number.digits' => 'El número de cuenta BBVA tiene 10 dígitos.',
            'clabe.required' => 'Con otro banco captura la CLABE interbancaria.',
            'clabe.digits' => 'La CLABE tiene 18 dígitos.',
            'rfc.regex' => 'El RFC no tiene un formato válido (12 o 13 caracteres).',
            'rfc.unique' => 'Ya existe un proveedor con ese RFC.',
        ]);

        $data += ['account_number' => null, 'clabe' => null];
        $data['is_critical'] = $request->boolean('is_critical');
        $data['active'] = $request->boolean('active');

        return $data;
    }

    public function importBanks(Request $request): RedirectResponse
    {
        $request->validate(['archivo' => ['required', 'file', 'max:2048']], ['archivo.required' => 'Elige el archivo de datos bancarios.']);
        $rows = json_decode((string) file_get_contents($request->file('archivo')->getRealPath()), true);
        if (! is_array($rows) || ! array_is_list($rows)) {
            return back()->withErrors(['archivo' => 'El archivo no es una lista de datos bancarios válida (JSON).']);
        }

        $apply = $request->boolean('aplicar');
        $summary = Supplier::importBanks($rows, $apply);
        if ($apply) {
            app(SystemAudit::class)->record('updated', 'Carga de datos bancarios de proveedores: '.$summary['cargado'].' cargados.', ['subject_type' => 'suppliers']);
        }

        return back()->with('bankImport', ['applied' => $apply, 'summary' => $summary]);
    }

    public function evaluations(Request $request, Supplier $supplier): View
    {
        return view('suppliers.evaluations', [
            'supplier' => $supplier,
            'evaluations' => $supplier->evaluations()->with('evaluatedBy')->get(),
            'canManage' => $request->user()->canPerform('compras', 'proveedores'),
        ]);
    }

    public function storeEvaluation(Request $request, Supplier $supplier): RedirectResponse
    {
        $rules = collect(SupplierEvaluation::CRITERIA)->map(fn ($criterion) => ['required', 'integer', Rule::in(array_keys($criterion[1]))])->all();
        $data = $request->validate($rules + [
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ], ['period_end.after_or_equal' => 'El fin del periodo no puede ser antes del inicio.']);

        $evaluation = $supplier->evaluations()->create($data + [
            'total_points' => $data['delivery_points'] + $data['quality_points'] + $data['certificate_points'],
            'evaluated_on' => now()->toDateString(),
            'evaluated_by_user_id' => $request->user()->id,
        ]);
        $this->audit('created', 'Evaluación del proveedor '.$supplier->business_name.': '.$evaluation->total_points.' de '.SupplierEvaluation::MAX_POINTS.' puntos.', $supplier);

        return redirect()->route('suppliers.evaluations', $supplier)->with('status', 'Evaluación guardada: '.$evaluation->total_points.' de '.SupplierEvaluation::MAX_POINTS.' puntos.');
    }

    public function importEvaluations(Request $request): RedirectResponse
    {
        $request->validate(['archivo_evaluaciones' => ['required', 'file', 'max:2048']], ['archivo_evaluaciones.required' => 'Elige el archivo de evaluaciones.']);
        $data = json_decode((string) file_get_contents($request->file('archivo_evaluaciones')->getRealPath()), true);
        $rows = $data['evaluations'] ?? null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            return back()->withErrors(['archivo_evaluaciones' => 'El archivo no es una exportación de evaluaciones de SISAD válida (JSON).']);
        }

        $apply = $request->boolean('aplicar');
        $summary = SupplierEvaluation::importSisad($rows, $apply);
        if ($apply) {
            app(SystemAudit::class)->record('created', 'Carga de evaluaciones de proveedores de SISAD: '.$summary['cargada'].' cargadas.', ['subject_type' => 'suppliers']);
        }

        return back()->with('evaluationImport', ['applied' => $apply, 'summary' => $summary]);
    }

    private function audit(string $action, string $description, Supplier $supplier): void
    {
        app(SystemAudit::class)->record($action, $description, [
            'subject_type' => 'suppliers',
            'subject_id' => $supplier->id,
        ]);
    }
}
