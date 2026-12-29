<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    /**
     * Affiche le tableau de bord du portail enseignant avec classes, cours, présences et évaluations.
     */
    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user() ?? auth()->user();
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
        $teacher = $user ? Teacher::with(['user', 'cycle'])
            ->where('user_id', $user->id)
            ->first() : null;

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
        $assignments = TeacherAssignment::with([
            'schoolClass.level.cycle',
            'schoolClass.enrollments' => fn ($q) => $q->where('status', 'VALIDE')->with('student'),
            'subject',
        ])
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

        // 6. Présences enregistrées aujourd'hui (année active)
        $todayAttendances = Attendance::with(['student', 'schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->whereDate('attendance_date', now()->toDateString())
            ->get();

        $todayAbsentsCount = $todayAttendances->where('status', 'ABSENT')->count();
        $todayLatesCount = $todayAttendances->whereIn('status', ['RETARD', 'EN_RETARD'])->count();

        // 7. Évaluations récentes saisies par cet enseignant (année active)
        $evaluations = Evaluation::with(['schoolClass', 'subject', 'period', 'grades'])
            ->where('teacher_id', $teacher->id)
            ->when($activeYearId, fn ($q) => $q->whereHas('period', fn ($pq) => $pq->where('academic_year_id', $activeYearId)))
            ->latest('evaluation_date')
            ->limit(8)
            ->get();

        // 8. Messagerie interne & annonces scolaires (hors alertes d'absences parents/administration)
        $assignedClassIds = $assignedClasses->pluck('id')->filter()->all();

        $recentMessages = SchoolMessage::where(function ($q) use ($user, $assignedClassIds) {
            $q->where('recipient_id', $user->id)
                ->orWhere(function ($sub) use ($assignedClassIds) {
                    $sub->where('is_broadcast', true)
                        ->where(function ($b) use ($assignedClassIds) {
                            $b->whereNull('class_id')
                                ->orWhereIn('class_id', $assignedClassIds);
                        });
                });
        })
            ->whereNotIn('category', ['ABSENCE', 'RETARD'])
            ->latest()
            ->limit(5)
            ->get();

        $unreadMessagesCount = SchoolMessage::where('recipient_id', $user->id)
            ->whereNotIn('category', ['ABSENCE', 'RETARD'])
            ->where(function ($q) {
                $q->where('is_read', false)
                    ->orWhereNull('read_at');
            })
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

    /**
     * Signaler une indiscipline d'un élève à l'administration depuis le portail web enseignant.
     */
    public function reportDiscipline(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'class_id' => 'nullable|integer|exists:classes,id',
            'incident_type' => 'required|string|max:120',
            'gravity' => 'required|string|max:40',
            'description' => 'required|string|min:5|max:3000',
        ]);

        $student = Student::with(['guardians', 'enrollments.schoolClass'])->findOrFail($validated['student_id']);
        $schoolClass = ! empty($validated['class_id'])
            ? SchoolClass::find($validated['class_id'])
            : $student->enrollments->last()?->schoolClass;

        $classId = $schoolClass?->id;
        $className = $schoolClass?->name ?? 'Classe inconnue';
        $studentName = trim("{$student->first_name} {$student->last_name}");
        $guardian = $student->guardians->first();

        $rawGravity = strtoupper(str_replace(['é', 'É', 'è', 'È'], 'E', (string) $validated['gravity']));
        $gravityLabel = match ($rawGravity) {
            'FAIBLE' => 'Faible',
            'ELEVEE', 'GRAVE' => 'Élevée',
            default => 'Moyenne',
        };

        $incidentType = trim((string) $validated['incident_type']);
        $teacherName = $user->name;
        $subject = "Signalement d'indiscipline ({$gravityLabel}) · {$studentName} ({$className})";

        $body = "Signalement d'indiscipline transmis par l'enseignant : {$teacherName}\n\n"
            ."• Élève concerné : {$studentName} (Matricule : ".($student->matricule ?? 'N/A').")\n"
            ."• Classe : {$className}\n"
            ."• Motif / Infraction : {$incidentType}\n"
            ."• Degré de gravité : {$gravityLabel}\n"
            ."• Date et heure : ".now()->format('d/m/Y à H:i')."\n\n"
            ."Circonstances & faits constatés :\n"
            .trim((string) $validated['description']);

        $msg = SchoolMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => null, // Transmis directement à l'administration
            'guardian_id' => null, // Canal interne Enseignant <-> Administration (ne pas exposer au parent)
            'student_id' => $student->id,
            'class_id' => $classId,
            'category' => 'DISCIPLINE',
            'subject' => $subject,
            'body' => $body,
            'is_from_school' => false,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
            'metadata' => [
                'incident_type' => $incidentType,
                'gravity' => $gravityLabel,
                'teacher_id' => $user->teacher?->id,
                'teacher_name' => $teacherName,
                'student_name' => $studentName,
                'student_matricule' => $student->matricule,
                'class_name' => $className,
                'description' => trim((string) $validated['description']),
                'reported_at' => now()->toIso8601String(),
            ],
        ]);

        $message = "Le signalement d'indiscipline pour {$studentName} a été transmis à l'administration avec succès.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $msg->id,
                    'student_id' => $student->id,
                    'student_name' => $studentName,
                ],
            ]);
        }

        return redirect()->back()->with('status', $message);
    }
}
