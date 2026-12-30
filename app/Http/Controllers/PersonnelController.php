<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\Personnel;
use App\Services\VacationAccrualService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PersonnelController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('estado'), ['activos', 'bajas', 'todos'], true) ? $request->query('estado') : 'activos';
        $selectedPersonnelId = (int) $request->input('personnel_id');
        $filters = collect(['centro' => 'cost_control_name', 'departamento' => 'department'])
            ->map(fn (string $column, string $key) => ['column' => $column, 'value' => is_string($request->query($key)) ? trim($request->query($key)) : '']);
        // Opciones de cada filtro según activos, bajas o todos; la elegida se conserva aunque ya no tenga personal.
        $filterOptions = $filters->map(fn (array $filter) => Personnel::query()
            ->when($status !== 'todos', fn ($query) => $query->where('active', $status === 'activos'))
            ->whereNotNull($filter['column'])->distinct()->pluck($filter['column'])
            ->push($filter['value'])->filter()->unique()->sort()->values());
        $personnelList = Personnel::query()
            ->tap(fn ($query) => $filters->where('value', '!=', '')->each(fn (array $filter) => $query->where($filter['column'], $filter['value'])))
            ->when($status !== 'todos', fn ($query) => $query->where(fn ($q) => $q->where('active', $status === 'activos')
                ->when($selectedPersonnelId > 0, fn ($w) => $w->orWhere('id', $selectedPersonnelId))))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        // Sin elegir a nadie, o si el elegido queda fuera de los filtros, se abre el primero de la lista.
        $filtered = $filters->contains(fn (array $filter) => $filter['value'] !== '');
        if ($personnelList->isNotEmpty() && ($selectedPersonnelId <= 0 || ($filtered && ! $personnelList->contains('id', $selectedPersonnelId)))) {
            $selectedPersonnelId = (int) $personnelList->first()->id;
        }

        $selectedPersonnel = $personnelList->firstWhere('id', $selectedPersonnelId);
        $emptyFields = [];

        if ($selectedPersonnel) {
            $selectedPersonnel = $this->vacationAccrualService()->sync($selectedPersonnel);

            $fieldLabels = [
                'curp' => 'CURP',
                'rfc' => 'RFC',
                'nss' => 'NSS',
                'marital_status' => 'Estado civil',
                'sex' => 'Sexo',
                'birth_date' => 'Fecha de nacimiento',
                'department' => 'Departamento',
                'position' => 'Puesto',
                'hire_date' => 'Fecha de ingreso',
                'pending_vacation_days' => 'Días de vacaciones pendientes',
                'account_number' => 'Número de cuenta',
                'account_type' => 'Tipo de cuenta',
                'phone' => 'Teléfono',
                'email' => 'Correo',
                'address' => 'Domicilio',
                'emergency_contact_name' => 'Contacto de emergencia',
                'emergency_contact_phone' => 'Teléfono de emergencia',
                'photo_path' => 'Fotografía',
            ];

            foreach ($fieldLabels as $field => $label) {
                $value = data_get($selectedPersonnel, $field);
                if (blank($value)) {
                    $emptyFields[] = $label;
                }
            }
        }

        $lastMedicalExamOn = $selectedPersonnel?->medicalExams()->max('examined_on');
        $selectedPersonnel?->load(['drivers', 'beneficiaries', 'movements.user', 'trainings', 'appointments', 'documents', 'warehouseExits' => fn ($q) => $q->with('part')->withSum('returns', 'quantity')]);
        $custodies = $selectedPersonnel?->activeCustodies() ?? collect();
        $canSeeSalary = (bool) $request->user()?->canPerform('rrhh', 'sueldos');
        $canEditPersonnel = (bool) $request->user()?->canPerform('rrhh', 'personal');

        return view('personnel.index', compact(
            'status',
            'filters',
            'filterOptions',
            'filtered',
            'canSeeSalary',
            'canEditPersonnel',
            'personnelList',
            'selectedPersonnelId',
            'selectedPersonnel',
            'lastMedicalExamOn',
            'emptyFields',
            'custodies'
        ) + ['licenseAlerts' => Driver::licenseAlerts(), 'canDeliverEpp' => (bool) $request->user()?->canPerform('almacen', 'salidas')]);
    }

    public function storeBeneficiary(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:60'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $total = (float) $personnel->beneficiaries()->sum('percentage') + (float) ($data['percentage'] ?? 0);
        if ($total > 100.001) {
            return back()->withErrors(['percentage' => 'Los porcentajes de los beneficiarios suman más de 100%.'])->withInput();
        }
        $personnel->beneficiaries()->create($data);

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Beneficiario agregado.');
    }

    public function destroyBeneficiary(Personnel $personnel, \App\Models\PersonnelBeneficiary $beneficiary): RedirectResponse
    {
        abort_unless($beneficiary->personnel_id === $personnel->id, 404);
        $beneficiary->delete();

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Beneficiario eliminado.');
    }

    public function storeAppointment(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $request->validate([
            'appointed_on' => ['required', 'date'],
            'area' => ['nullable', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'objective' => ['nullable', 'string', 'max:2000'],
        ]);
        $personnel->appointments()->create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Nombramiento registrado. Ya puedes imprimir la carta.');
    }

    public function destroyAppointment(Personnel $personnel, \App\Models\PersonnelAppointment $appointment): RedirectResponse
    {
        abort_unless($appointment->personnel_id === $personnel->id, 404);
        $appointment->delete();

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Nombramiento eliminado.');
    }

    public function storeDocument(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\PersonnelDocument::TYPES))],
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:'.\App\Models\PersonnelDocument::maxKilobytes()],
        ]);
        foreach ($request->file('files') as $file) {
            $personnel->documents()->create([
                'type' => $data['type'],
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'path' => $file->store('personnel/documents/' . $personnel->id, 'local'),
                'user_id' => $request->user()->id,
            ]);
        }

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Documento guardado.')->with('documents_open', true);
    }

    public function toggleDocumentNotApplicable(Personnel $personnel, string $type): RedirectResponse
    {
        abort_unless(array_key_exists($type, \App\Models\PersonnelDocument::TYPES) && $type !== 'otros', 404);
        $flags = collect($personnel->documents_not_applicable ?? []);
        $personnel->update(['documents_not_applicable' => $flags->contains($type) ? $flags->reject(fn ($t) => $t === $type)->values()->all() : $flags->push($type)->all()]);

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Expediente actualizado.')->with('documents_open', true);
    }

    public function document(Personnel $personnel, \App\Models\PersonnelDocument $document): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($document->personnel_id === $personnel->id && Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->original_name, [], 'inline');
    }

    public function destroyDocument(Personnel $personnel, \App\Models\PersonnelDocument $document): RedirectResponse
    {
        abort_unless($document->personnel_id === $personnel->id, 404);
        Storage::disk('local')->delete($document->path);
        $document->delete();

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos'])->with('status', 'Documento eliminado.')->with('documents_open', true);
    }

    public function fileSheet(Personnel $personnel): View
    {
        $personnel->load(['documents', 'beneficiaries', 'drivers', 'warehouseExits' => fn ($q) => $q->with('part')->withSum('returns', 'quantity')]);

        return view('personnel.file-sheet', [
            'personnel' => $personnel,
            'eppLines' => $personnel->warehouseExits->filter(fn ($exit) => $exit->quantity - $exit->returns_sum_quantity > 0),
            'custodies' => $personnel->activeCustodies(),
            'company' => config('compras.company'),
            'lastMedicalExamOn' => $personnel->medicalExams()->max('examined_on'),
        ]);
    }

    public function appointmentLetter(Personnel $personnel, \App\Models\PersonnelAppointment $appointment): View
    {
        abort_unless($appointment->personnel_id === $personnel->id, 404);

        return view('personnel.appointment-letter', ['personnel' => $personnel, 'appointment' => $appointment, 'company' => config('compras.company')]);
    }

    /** Con ?candidato= abre el alta con los datos del postulante contratado. */
    public function create(Request $request): View
    {
        $candidate = $this->hiredCandidate($request, 'candidato');

        return view('personnel.create', ['candidate' => $candidate, 'personnel' => $candidate ? new Personnel($candidate->only([
            'first_name', 'last_name', 'middle_name', 'rfc', 'curp', 'nss', 'position', 'birth_date', 'birthplace', 'education_level', 'address', 'phone',
        ]) + ['department' => $candidate->area, 'cost_control_name' => $candidate->unit->name, 'hire_date' => $candidate->status_on,
            'induction_date' => $candidate->stages()->where('stage', 'induccion')->value('stage_on')]) : null]);
    }

    /** Postulante contratado y sin expediente, de una unidad que el usuario ve. */
    private function hiredCandidate(Request $request, string $key): ?JobCandidate
    {
        if (! $request->filled($key)) {
            return null;
        }
        $candidate = JobCandidate::where('status', 'contratado')->whereNull('personnel_id')->findOrFail($request->integer($key));
        abort_unless($request->user()->canAccessModule('reclutamiento'), 403);
        HrUnit::authorize($request->user(), $candidate->hr_unit_id);

        return $candidate;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $license = $this->validateLicense($request);
        $candidate = $this->hiredCandidate($request, 'job_candidate_id');
        $data['active'] = $request->has('active');
        $data['photo_path'] = $this->storePhoto($request);
        $data['terminated_at'] = $data['active'] ? null : now()->toDateString();

        $personnel = Personnel::create($data);
        $candidate?->update(['personnel_id' => $personnel->id]);
        if ($license) {
            $personnel->syncDriverLicense($license['driver_license'], $license['driver_license_expires_at']);
        }
        $this->recordMovement($personnel, $personnel->active ? 'alta' : 'baja', $personnel->active ? ($personnel->hire_date ?? now()) : now());

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id])
            ->with('status', 'Personal creado.');
    }

    public function edit(Personnel $personnel): View
    {
        return view('personnel.edit', compact('personnel'));
    }

    public function update(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $this->validatePayload($request, $personnel->id);
        $license = $this->validateLicense($request);
        $data['active'] = $request->has('active');
        $newPhotoPath = $this->storePhoto($request);
        if ($newPhotoPath) {
            $this->deletePhoto($personnel->photo_path);
            $data['photo_path'] = $newPhotoPath;
        }

        if ($data['active']) {
            $data['terminated_at'] = null;
        } else {
            $data['terminated_at'] = $personnel->terminated_at ?: now()->toDateString();
        }

        $wasActive = (bool) $personnel->active;
        $personnel->fill($data);
        $positionChanged = $personnel->isDirty('position') || $personnel->isDirty('department');
        $personnel->save();
        if ($license) {
            $personnel->syncDriverLicense($license['driver_license'], $license['driver_license_expires_at']);
        }
        if ($wasActive !== (bool) $personnel->active) {
            $this->recordMovement($personnel, $personnel->active ? 'reingreso' : 'baja', $personnel->active ? ($personnel->hire_date ?? now()) : $personnel->terminated_at);
        } elseif ($positionChanged) {
            $this->recordMovement($personnel, 'cambio_puesto', now());
        }

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id])
            ->with('status', 'Personal actualizado.');
    }

    public function deactivate(Request $request, Personnel $personnel): RedirectResponse
    {
        $request->validate([
            'terminated_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $terminatedAt = $request->input('terminated_at');
        if (!$terminatedAt) {
            $terminatedAt = now()->toDateString();
        }

        $personnel->update([
            'active' => false,
            'terminated_at' => $terminatedAt,
        ]);
        $this->recordMovement($personnel, 'baja', $terminatedAt, $request->input('reason'));

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id])
            ->with('status', 'Personal dado de baja.');
    }

    public function reactivate(Request $request, Personnel $personnel): RedirectResponse
    {
        $data = $request->validate([
            'rehire_date' => ['required', 'date'],
        ]);

        $personnel->update([
            'active' => true,
            'terminated_at' => null,
            'hire_date' => $data['rehire_date'],
        ]);
        $this->recordMovement($personnel, 'reingreso', $data['rehire_date']);

        return redirect()->route('personnel.index', ['personnel_id' => $personnel->id])
            ->with('status', 'Personal reactivado.');
    }

    public function destroy(Personnel $personnel): RedirectResponse
    {
        $this->deletePhoto($personnel->photo_path);
        Storage::disk('local')->deleteDirectory('personnel/documents/' . $personnel->id);
        $personnel->delete();

        return redirect()->route('personnel.index')->with('status', 'Personal eliminado.');
    }

    public function photo(Personnel $personnel): BinaryFileResponse
    {
        $file = $personnel->photoFile();
        abort_unless($file, 404);

        return response()->file($file);
    }

    private function recordMovement(Personnel $personnel, string $type, mixed $date, ?string $notes = null): void
    {
        $personnel->movements()->create([
            'type' => $type,
            'moved_on' => $date ?? now(),
            'department' => $personnel->department,
            'position' => $personnel->position,
            'notes' => $notes ? mb_substr($notes, 0, 500) : null,
            'source' => 'sistema',
            'user_id' => auth()->id(),
        ]);
    }

    /** Licencia de conducir: opcional, pero con tipo lleva vencimiento. Null si el formulario no la trae (no toca al conductor). */
    private function validateLicense(Request $request): ?array
    {
        if (! $request->exists('driver_license')) {
            return null;
        }

        return $request->validate([
            'driver_license' => ['nullable', Rule::in(Driver::LICENSE_TYPES)],
            'driver_license_expires_at' => ['nullable', 'required_with:driver_license', 'date'],
        ]) + ['driver_license' => null, 'driver_license_expires_at' => null];
    }

    private function validatePayload(Request $request, ?int $personnelId = null): array
    {
        $employeeUnique = 'unique:personnels,employee_number';
        if ($personnelId) {
            $employeeUnique .= ',' . $personnelId;
        }

        $data = $request->validate([
            'employee_number' => ['required', 'string', 'max:50', $employeeUnique],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'curp' => ['nullable', 'string', 'max:18'],
            'rfc' => ['nullable', 'string', 'max:13'],
            'nss' => ['nullable', 'string', 'max:20'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'sex' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'department' => ['nullable', 'string', 'max:120'],
            'position' => ['nullable', 'string', 'max:120'],
            'hire_date' => ['nullable', 'date'],
            'induction_date' => ['nullable', 'date'],
            'contract_type' => ['nullable', \Illuminate\Validation\Rule::in(Personnel::CONTRACT_TYPES)],
            'contract_ends_on' => ['nullable', 'date'],
            'overall_size' => ['nullable', 'string', 'max:10'],
            'safety_boot_size' => ['nullable', 'string', 'max:10'],
            'rubber_boot_size' => ['nullable', 'string', 'max:10'],
            'pending_vacation_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_type' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'blood_type' => ['nullable', 'string', 'max:5'],
            'daily_salary' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'workday_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'work_shift_id' => ['nullable', 'exists:work_shifts,id'],
            'cost_control_name' => ['nullable', 'string', 'max:120'],
            'education_level' => ['nullable', 'string', 'max:30'],
            'career' => ['nullable', 'string', 'max:120'],
            'birthplace' => ['nullable', 'string', 'max:120'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'dependents' => ['nullable', 'integer', 'min:0', 'max:30'],
            'disability' => ['nullable', 'string', 'max:120'],
            'food_allowance' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:3072'],
            'photo_cropped' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['food_allowance'] = $request->boolean('food_allowance');
        if (! $request->user()?->canPerform('rrhh', 'sueldos')) {
            unset($data['daily_salary']);
        }

        return $data;
    }

    private function storePhoto(Request $request): ?string
    {
        $croppedImage = (string) $request->input('photo_cropped', '');
        if ($croppedImage !== '') {
            if (!preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/', $croppedImage, $matches)) {
                return null;
            }

            $extension = strtolower($matches[1]);
            if ($extension === 'jpeg') {
                $extension = 'jpg';
            }

            $binary = base64_decode(substr($croppedImage, strpos($croppedImage, ',') + 1), true);
            if ($binary === false) {
                return null;
            }

            $fileName = 'photo-' . Str::uuid()->toString() . '.' . $extension;
            $path = 'personnel/photos/' . $fileName;
            Storage::disk('local')->put($path, $binary);

            return $path;
        }

        if (!$request->hasFile('photo')) {
            return null;
        }

        $extension = $request->file('photo')->getClientOriginalExtension();
        $fileName = Str::uuid()->toString() . '.' . $extension;
        $path = 'personnel/photos/' . $fileName;
        $request->file('photo')->storeAs('personnel/photos', $fileName, 'local');

        return $path;
    }

    private function deletePhoto(?string $photoPath): void
    {
        if (!$photoPath) {
            return;
        }

        if (str_starts_with($photoPath, 'images/')) {
            $absolutePath = public_path($photoPath);
            if (File::exists($absolutePath)) {
                File::delete($absolutePath);
            }
            return;
        }

        Storage::disk('local')->delete($photoPath);
    }

    private function vacationAccrualService(): VacationAccrualService
    {
        return app(VacationAccrualService::class);
    }
}
