<?php

namespace App\Http\Controllers;

use App\Models\ClinicDoctor;
use App\Models\MedicalExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Clínica: médicos y cuál es el médico ocupacional designado. */
class ClinicDoctorController extends Controller
{
    public function index(Request $request): View
    {
        return view('clinic.doctors', [
            'doctors' => ClinicDoctor::orderByDesc('designated')->orderBy('name')->get(),
            'canEdit' => $request->user()->canPerform('clinica', 'capturar'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => mb_strtoupper(trim((string) $request->input('name')))]);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'license' => ['nullable', 'string', 'max:30']]);
        // Registrar de nuevo el mismo nombre corrige su cédula.
        $doctor = ClinicDoctor::updateOrCreate(['name' => $data['name']], ['license' => $data['license'] ?? null]);

        return redirect()->route('clinic.doctors.index')->with('status', 'Médico '.$doctor->name.' registrado.');
    }

    /** Lo hace el designado y le pasa los exámenes del año en curso. */
    public function designate(ClinicDoctor $doctor): RedirectResponse
    {
        $updated = DB::transaction(function () use ($doctor) {
            ClinicDoctor::whereKeyNot($doctor->id)->update(['designated' => false]);
            $doctor->update(['designated' => true]);

            return MedicalExam::where('examined_on', '>=', now()->startOfYear()->toDateString())->update(['doctor' => $doctor->name]);
        });

        return redirect()->route('clinic.doctors.index')
            ->with('status', $doctor->name.' es el médico ocupacional designado. Exámenes de '.now()->year.' actualizados: '.$updated.'.');
    }
}
