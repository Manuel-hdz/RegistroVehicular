<?php

namespace App\Support;

use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\JobVacancy;
use App\Models\MedicalAppointment;
use App\Models\User;

/** Cifras de reclutamiento al día de hoy, limitadas a las unidades que ve el usuario. */
class Recruitment
{
    public static function summary(User $user): array
    {
        $open = HrUnit::limit(JobVacancy::query(), $user)->where('status', 'abierta')->withCount('hires')->get();

        return [
            'vacancies' => $open->count(),
            'pending' => $open->sum->pending,
            'in_process' => HrUnit::limit(JobCandidate::query(), $user)->where('status', 'en_proceso')->count(),
            'without_file' => self::withoutFile($user)->count(),
            'exams_today' => HrUnit::limit(MedicalAppointment::query(), $user)->where('status', 'programado')->whereDate('scheduled_on', today())->count(),
            'exams_overdue' => HrUnit::limit(MedicalAppointment::query(), $user)->where('status', 'programado')->whereDate('scheduled_on', '<', today())->count(),
        ];
    }

    /** Contratados que RH aún no da de alta en Personal. */
    public static function withoutFile(User $user)
    {
        return HrUnit::limit(JobCandidate::query(), $user)->where('status', 'contratado')->whereNull('personnel_id');
    }
}
