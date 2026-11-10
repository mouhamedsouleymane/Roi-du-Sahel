<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\SchoolMessage;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    /**
     * Affiche le tableau de bord du portail enseignant avec classes, cours, présences et évaluations.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;
        $activePeriod = $activeYear ? Period::getActive($activeYearId) : null;

        $currentDayFr = match (now()->dayOfWeekIso) {
            1 => 'LUNDI',
            2 => 'MARDI',
            3 => 'MERCREDI',
            4 => 'JEUDI',
            5 => 'VENDREDI',
            6 => 'SAMEDI',
            default => 'DIMANCHE',
        };

        // 1. Récupérer l'enseignant lié au compte utilisateur connecté
        $teacher = Teacher::with(['user', 'cycle'])
            ->where('user_id', $user->id)
            ->first();

        // Mode prévisualisation pour administrateurs ou sélection explicite
        if (! $teacher && $request->has('teacher_id')) {
            $teacher = Teacher::with(['user', 'cycle'])->find($request->query('teacher_id'));
        }

        // Si aucun enseignant n'est associé (ex: admin en visite libre), fallback sur le premier enseignant
        if (! $teacher) {
            $teacher = Teacher::with(['user', 'cycle'])->first();
        }

        $allTeachers = collect();
        if ($user->hasRole('Admin') || ! $user->hasRole('Enseignant')) {
            $allTeachers = Teacher::with('user')->orderBy('matricule')->get();
        }

        if (! $teacher) {
            return view('portal.teacher', [
                'teacher' => null,
                'activeYear' => $activeYear,
                'activePeriod' => $activePeriod,
                'allTeachers' => $allTeachers,
                'assignedClasses' => collect(),
                'assignedSubjects' => collect(),
                'assignments' => collect(),
                'schedulesByDay' => collect(),
                'todayCourses' => collect(),
                'todayAttendances' => collect(),
                'evaluations' => collect(),
                'recentMessages' => collect(),
                'unreadMessagesCount' => 0,
                'currentDayFr' => $currentDayFr,
                'kpis' => [
                    'classes_count' => 0,
                    'subjects_count' => 0,
                    'total_students' => 0,
                    'weekly_hours' => '0h00',
                    'today_courses_count' => 0,
                    'evaluations_count' => 0,
                    'today_absents_count' => 0,
                    'today_lates_count' => 0,
                ],
            ]);
        }

        // 2. Affectations (Classes & Matières)
        $assignments = TeacherAssignment::with(['schoolClass.level.cycle', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->get();

        $assignedClasses = $assignments->pluck('schoolClass')->filter()->unique('id')->values();
        $assignedSubjects = $assignments->pluck('subject')->filter()->unique('id')->values();

        // 3. Effectif total d'élèves encadrés
        $classIds = $assignedClasses->pluck('id');
        $totalStudents = Enrollment::whereIn('class_id', $classIds)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->where('status', 'VALIDE')
            ->distinct('student_id')
            ->count('student_id');

        // 4. Emploi du temps hebdomadaire
        $schedules = Schedule::with(['schoolClass.level.cycle', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->orderBy('start_time')
            ->get();

        $daysOrder = ['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI'];
        $schedulesByDay = collect($daysOrder)->mapWithKeys(function ($day) use ($schedules) {
            $courses = $schedules->filter(fn ($s) => strtoupper(trim($s->day_of_week)) === $day)->values();

            return [$day => $courses];
        });

        // Calcul du volume horaire hebdomadaire total
        $totalMinutes = 0;
        foreach ($schedules as $sched) {
            try {
                $start = Carbon::createFromFormat('H:i:s', strlen($sched->start_time) === 5 ? $sched->start_time.':00' : $sched->start_time);
                $end = Carbon::createFromFormat('H:i:s', strlen($sched->end_time) === 5 ? $sched->end_time.':00' : $sched->end_time);
                $diff = (int) abs($end->diffInMinutes($start));
                if ($diff > 0) {
                    $totalMinutes += $diff;
                }
            } catch (\Exception $e) {
                // Ignore parsing errors on custom time formats
            }
        }
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;
        $weeklyHoursFormatted = sprintf('%dh%02d', $hours, $minutes);

        // 5. Cours du jour
        $currentDayFr = match (now()->dayOfWeekIso) {
            1 => 'LUNDI',
            2 => 'MARDI',
            3 => 'MERCREDI',
            4 => 'JEUDI',
            5 => 'VENDREDI',
            6 => 'SAMEDI',
            default => 'DIMANCHE',
        };

        $nowTimeStr = now()->format('H:i:s');
        $todayCourses = ($schedulesByDay[$currentDayFr] ?? collect())->map(function ($course) use ($nowTimeStr) {
            $isPast = $course->end_time < $nowTimeStr;
            $isCurrent = $course->start_time <= $nowTimeStr && $course->end_time >= $nowTimeStr;
            $isUpcoming = $course->start_time > $nowTimeStr;

            $course->time_status = $isCurrent ? 'current' : ($isPast ? 'past' : 'upcoming');

            return $course;
        });

        // 6. Présences enregistrées aujourd'hui
        $todayAttendances = Attendance::with(['student', 'schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->get();

        $todayAbsentsCount = $todayAttendances->where('status', 'ABSENT')->count();
        $todayLatesCount = $todayAttendances->where('status', 'EN_RETARD')->count();

        // 7. Évaluations récentes saisies par cet enseignant
        $evaluations = Evaluation::with(['schoolClass', 'subject', 'period', 'grades'])
            ->where('teacher_id', $teacher->id)
            ->latest('evaluation_date')
            ->limit(8)
            ->get();

        // 8. Messagerie interne & annonces scolaires (hors alertes d'absences parents/administration)
        $recentMessages = SchoolMessage::where(function ($q) use ($user) {
            $q->where('recipient_id', $user->id)
                ->orWhere(fn ($sub) => $sub->whereNull('recipient_id')->whereIn('target_role', ['TOUS', 'ENSEIGNANTS', 'Enseignant']));
        })
            ->whereNotIn('category', ['ABSENCE', 'RETARD'])
            ->latest()
            ->limit(5)
            ->get();

        $unreadMessagesCount = SchoolMessage::where('recipient_id', $user->id)
            ->whereNotIn('category', ['ABSENCE', 'RETARD'])
            ->whereNull('read_at')
            ->count();

        $kpis = [
            'classes_count' => $assignedClasses->count(),
            'subjects_count' => $assignedSubjects->count(),
            'total_students' => $totalStudents,
            'weekly_hours' => $weeklyHoursFormatted,
            'today_courses_count' => $todayCourses->count(),
            'evaluations_count' => $evaluations->count(),
            'today_absents_count' => $todayAbsentsCount,
            'today_lates_count' => $todayLatesCount,
        ];

        return view('portal.teacher', [
            'teacher' => $teacher,
            'activeYear' => $activeYear,
            'activePeriod' => $activePeriod,
            'allTeachers' => $allTeachers,
            'assignedClasses' => $assignedClasses,
            'assignedSubjects' => $assignedSubjects,
            'assignments' => $assignments,
            'schedulesByDay' => $schedulesByDay,
            'todayCourses' => $todayCourses,
            'todayAttendances' => $todayAttendances,
            'evaluations' => $evaluations,
            'recentMessages' => $recentMessages,
            'unreadMessagesCount' => $unreadMessagesCount,
            'currentDayFr' => $currentDayFr,
            'kpis' => $kpis,
        ]);
    }
}
