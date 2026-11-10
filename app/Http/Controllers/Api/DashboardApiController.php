<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class DashboardApiController extends Controller
{
    /**
     * Données réelles du tableau de bord selon le rôle et les permissions de l'utilisateur connecté.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        // ─────────────────────────────────────────────
        // 1. ESPACE DIRECTION / ADMINISTRATION
        // ─────────────────────────────────────────────
        $adminRoles = ['Super Admin', 'Admin', 'Administrateur', 'Directeur', 'Censeur', 'Surveillant Général', 'Comptable', 'Caissier', 'Secrétaire', 'Fondatrice'];
        if ($user->hasRole($adminRoles) || (! $user->teacher && ! $user->guardian && ! $user->student)) {
            $data = Cache::remember('admin_dashboard_stats_'.$activeYearId, 30, function () use ($activeYear, $activeYearId) {
                $totalStudents = Student::where('status', 'ACTIF')->count();
                if ($totalStudents === 0) {
                    $totalStudents = Student::count();
                }

                $totalClasses = SchoolClass::where('academic_year_id', $activeYearId)->count();
                if ($totalClasses === 0) {
                    $totalClasses = SchoolClass::count();
                }

                $totalTeachers = Teacher::where('status', 'ACTIF')->count();
                if ($totalTeachers === 0) {
                    $totalTeachers = Teacher::count();
                }

                // Calcul financier 100% réel depuis la base de données
                $totalInvoiced = (float) Invoice::where('academic_year_id', $activeYearId)->sum('amount_due');
                if ($totalInvoiced === 0.0) {
                    $totalInvoiced = (float) Invoice::sum('amount_due');
                }

                $totalPaid = (float) Payment::sum('amount');
                if ($totalPaid === 0.0) {
                    $totalPaid = (float) Invoice::sum('amount_paid');
                }

                $recoveryRate = $totalInvoiced > 0 ? round(($totalPaid / $totalInvoiced) * 100, 1) : 0.0;

                // Dernières évaluations enregistrées dans l'établissement
                $recentEvaluations = Evaluation::with(['schoolClass', 'subject', 'teacher.user'])
                    ->latest('evaluation_date')
                    ->take(5)
                    ->get()
                    ->map(fn ($e) => [
                        'id' => $e->id,
                        'title' => $e->title,
                        'subject' => $e->subject?->name ?? 'Matière',
                        'class' => $e->schoolClass?->name ?? 'Classe',
                        'date' => $e->evaluation_date?->format('d/m/Y'),
                    ]);

                return [
                    'success' => true,
                    'role' => 'admin',
                    'academic_year' => $activeYear?->name ?? 'Année scolaire en cours',
                    'stats' => [
                        'students_count' => $totalStudents,
                        'classes_count' => $totalClasses,
                        'teachers_count' => $totalTeachers,
                        'recovery_rate' => $recoveryRate,
                        'total_collected_fcfa' => (int) $totalPaid,
                    ],
                    'recent_evaluations' => $recentEvaluations,
                ];
            });

            return response()->json($data);
        }

        // ─────────────────────────────────────────────
        // 2. ESPACE ENSEIGNANT
        // ─────────────────────────────────────────────
        if ($user->hasRole('Enseignant') || $user->teacher) {
            $teacher = $user->teacher?->loadMissing('cycle');

            if (! $teacher) {
                return response()->json(['success' => false, 'message' => 'Profil enseignant introuvable.'], 404);
            }

            $activePeriod = $activeYear ? Period::getActive($activeYearId) : null;

            $assignments = TeacherAssignment::with(['schoolClass.level.cycle', 'subject'])
                ->where('teacher_id', $teacher->id)
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->get();

            // Cours programmés pour cet enseignant
            $schedules = Schedule::with(['schoolClass.level.cycle', 'subject'])
                ->where('teacher_id', $teacher->id)
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get();

            $assignedClasses = $assignments->pluck('schoolClass')
                ->merge($schedules->pluck('schoolClass'))
                ->filter()
                ->unique('id')
                ->values();

            $assignedSubjects = $assignments->pluck('subject')
                ->merge($schedules->pluck('subject'))
                ->filter()
                ->unique('id')
                ->values();

            $classIds = $assignedClasses->pluck('id');
            $studentsCountsByClass = collect();
            $totalStudents = 0;

            if ($classIds->isNotEmpty()) {
                $studentsCountsByClass = Enrollment::whereIn('class_id', $classIds)
                    ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                    ->where('status', 'VALIDE')
                    ->selectRaw('class_id, count(distinct student_id) as total')
                    ->groupBy('class_id')
                    ->pluck('total', 'class_id');

                $totalStudents = Enrollment::whereIn('class_id', $classIds)
                    ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                    ->where('status', 'VALIDE')
                    ->distinct('student_id')
                    ->count('student_id');
            }

            // Calcul du volume horaire hebdomadaire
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
                    // Format horaire personnalisé ignoré
                }
            }
            $weeklyHoursFormatted = sprintf('%dh%02d', intdiv($totalMinutes, 60), $totalMinutes % 60);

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
            $formatCourse = function ($s) use ($currentDayFr, $nowTimeStr) {
                $isToday = strtoupper(trim((string) $s->day_of_week)) === $currentDayFr;
                $startTimeStr = strlen($s->start_time) === 5 ? $s->start_time.':00' : $s->start_time;
                $endTimeStr = strlen($s->end_time) === 5 ? $s->end_time.':00' : $s->end_time;
                $isCurrent = $isToday && $startTimeStr <= $nowTimeStr && $endTimeStr >= $nowTimeStr;
                $isPast = $isToday && $endTimeStr < $nowTimeStr;
                $timeStatus = $isCurrent ? 'current' : ($isPast ? 'past' : 'upcoming');

                return [
                    'id' => $s->id,
                    'day' => ucfirst(strtolower((string) $s->day_of_week)),
                    'time' => substr((string) $s->start_time, 0, 5).' - '.substr((string) $s->end_time, 0, 5),
                    'subject_id' => $s->subject_id,
                    'subject' => $s->subject?->name ?? 'Matière',
                    'class_id' => $s->class_id,
                    'class' => $s->schoolClass?->name ?? 'Classe',
                    'cycle' => $s->schoolClass?->level?->cycle?->name ?? '',
                    'room' => $s->room_number ?? $s->schoolClass?->room_number ?? 'Salle N/A',
                    'is_current' => $isCurrent,
                    'time_status' => $timeStatus,
                ];
            };

            $todayCourses = $schedules
                ->filter(fn ($s) => strtoupper(trim((string) $s->day_of_week)) === $currentDayFr)
                ->values()
                ->map($formatCourse);

            // Présences saisies aujourd'hui par l'enseignant
            $todayAttendances = Attendance::where('teacher_id', $teacher->id)
                ->whereDate('attendance_date', now()->toDateString())
                ->get();

            $todayAbsentsCount = $todayAttendances->where('status', 'ABSENT')->count();
            $todayLatesCount = $todayAttendances->whereIn('status', ['RETARD', 'EN_RETARD'])->count();

            // Évaluations saisies par l'enseignant
            $evaluationsQuery = Evaluation::with(['schoolClass', 'subject', 'period', 'grades'])
                ->where('teacher_id', $teacher->id);

            $evaluationsCount = (clone $evaluationsQuery)->count();
            $recentEvaluations = $evaluationsQuery
                ->latest('evaluation_date')
                ->limit(8)
                ->get()
                ->map(function ($e) {
                    $validGrades = $e->grades->whereNotNull('score');
                    $avg = $validGrades->isNotEmpty() ? round((float) $validGrades->avg('score'), 2) : null;

                    return [
                        'id' => $e->id,
                        'title' => $e->title,
                        'type' => $e->type ?? 'DEVOIR',
                        'subject_id' => $e->subject_id,
                        'subject' => $e->subject?->name ?? 'Matière',
                        'class_id' => $e->class_id,
                        'class' => $e->schoolClass?->name ?? 'Classe',
                        'period' => $e->period?->name ?? 'Période',
                        'max_score' => (float) ($e->max_score ?? 20),
                        'coefficient' => (int) ($e->coefficient ?? 1),
                        'date' => $e->evaluation_date?->format('d/m/Y') ?? '',
                        'grades_count' => $validGrades->count(),
                        'class_average' => $avg,
                    ];
                });

            return response()->json([
                'success' => true,
                'role' => 'teacher',
                'academic_year' => $activeYear?->name ?? '2025-2026',
                'active_period' => $activePeriod?->name ?? 'Période en cours',
                'today_day_label' => ucfirst(strtolower($currentDayFr)),
                'teacher' => [
                    'id' => $teacher->id,
                    'name' => $user->name,
                    'matricule' => $teacher->matricule ?? 'N/A',
                    'speciality' => $teacher->speciality ?? 'Enseignement général',
                    'cycle' => $teacher->cycle?->name ?? '',
                ],
                'stats' => [
                    'classes_count' => $assignedClasses->count(),
                    'subjects_count' => $assignedSubjects->count(),
                    'courses_count' => $schedules->count() > 0 ? $schedules->count() : $assignments->count(),
                    'total_students' => $totalStudents,
                    'weekly_hours' => $weeklyHoursFormatted,
                    'evaluations_count' => $evaluationsCount,
                    'today_courses_count' => $todayCourses->count(),
                    'today_attendances_count' => $todayAttendances->count(),
                    'today_absents_count' => $todayAbsentsCount,
                    'today_lates_count' => $todayLatesCount,
                ],
                'assigned_classes' => $assignedClasses->map(function ($c) use ($assignments, $studentsCountsByClass) {
                    $classSubjects = $assignments
                        ->where('class_id', $c->id)
                        ->pluck('subject')
                        ->filter()
                        ->unique('id')
                        ->values()
                        ->map(fn ($sub) => [
                            'id' => $sub->id,
                            'name' => $sub->name,
                        ]);

                    return [
                        'id' => $c->id,
                        'name' => $c->name,
                        'cycle' => $c->level?->cycle?->name ?? 'Cycle',
                        'level' => $c->level?->name ?? 'Général',
                        'room' => $c->room_number ?? 'Salle N/A',
                        'students_count' => (int) ($studentsCountsByClass[$c->id] ?? 0),
                        'subjects' => $classSubjects,
                    ];
                }),
                'today_courses' => $todayCourses,
                'schedules' => $schedules->map($formatCourse),
                'recent_evaluations' => $recentEvaluations,
            ]);
        }

        // ─────────────────────────────────────────────
        // 3. ESPACE PARENT / TUTEUR
        // ─────────────────────────────────────────────
        if ($user->hasRole('Parent') || $user->guardian) {
            $guardian = $user->guardian;

            if (! $guardian) {
                return response()->json(['success' => false, 'message' => 'Profil parent introuvable.'], 404);
            }

            $children = $guardian->students()
                ->with(['enrollments.schoolClass.level.cycle', 'attendances', 'grades.evaluation', 'invoices'])
                ->get();

            if ($children->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé : Aucun élève n\'est rattaché à ce compte parent dans l\'établissement.',
                ], 403);
            }

            // Pré-calcul groupé des messages par enfant en 1 seule requête (évite Schema::hasTable et SQL dans la boucle)
            $childIds = $children->pluck('id')->all();
            $messagesPerStudent = [];
            $guardianDirectMessagesCount = 0;
            if (Schema::hasTable('school_messages')) {
                $messagesPerStudent = SchoolMessage::whereIn('student_id', $childIds)
                    ->selectRaw('student_id, count(*) as count')
                    ->groupBy('student_id')
                    ->pluck('count', 'student_id')
                    ->all();

                $guardianDirectMessagesCount = SchoolMessage::where('guardian_id', $guardian->id)
                    ->whereNull('student_id')
                    ->count();
            }

            return response()->json([
                'success' => true,
                'role' => 'parent',
                'academic_year' => $activeYear?->name ?? '2026-2027',
                'parent' => [
                    'id' => $guardian->id,
                    'name' => $user->name,
                    'phone' => $guardian->phone_primary ?? $user->phone,
                ],
                'children' => $children->map(function ($st) use ($messagesPerStudent, $guardianDirectMessagesCount) {
                    $enrollment = $st->enrollments->last();
                    $schoolClass = $enrollment?->schoolClass;
                    $level = $schoolClass?->level;
                    $cycle = $level?->cycle;

                    // Moyenne réelle calculée depuis les notes en base
                    $validGrades = $st->grades->whereNotNull('score');
                    $avgScore = $validGrades->avg('score');
                    $avgFormatted = $avgScore !== null ? number_format($avgScore, 2).' / 20' : 'En attente';
                    $avgShort = $avgScore !== null ? str_replace('.', ',', number_format($avgScore, 1)) : '-';

                    // Absences & retards réels depuis la base
                    $absences = $st->attendances->where('status', 'ABSENT')->count();
                    $lates = $st->attendances->where('status', 'RETARD')->count();
                    $todayStr = now()->toDateString();
                    $absentToday = $st->attendances
                        ->filter(fn ($a) => substr((string) $a->attendance_date, 0, 10) === $todayStr && $a->status === 'ABSENT')
                        ->isNotEmpty();

                    $recentAttendances = $st->attendances
                        ->whereIn('status', ['ABSENT', 'RETARD'])
                        ->sortByDesc('attendance_date')
                        ->take(10)
                        ->values()
                        ->map(fn ($a) => [
                            'id' => $a->id,
                            'status' => $a->status,
                            'date' => $a->attendance_date ? Carbon::parse($a->attendance_date)->format('d/m/Y') : '',
                            'reason' => $a->reason ?? ($a->is_justified ? 'Absence justifiée' : 'Signalé lors de l\'appel en classe'),
                            'is_justified' => (bool) $a->is_justified,
                        ]);

                    // Situation financière réelle depuis les factures de l'élève
                    $due = (float) $st->invoices->sum('amount_due');
                    $paid = (float) $st->invoices->sum('amount_paid');
                    $unpaid = max(0, $due - $paid);
                    $unpaidInvoicesCount = $st->invoices->filter(fn ($inv) => ((float) $inv->amount_due - (float) $inv->amount_paid) > 0)->count();

                    $messagesCount = ($messagesPerStudent[$st->id] ?? 0) + $guardianDirectMessagesCount;
                    $alertsCount = $messagesCount > 0 ? $messagesCount : ($absences + $unpaidInvoicesCount + $validGrades->count());

                    return [
                        'id' => $st->id,
                        'name' => "{$st->first_name} {$st->last_name}",
                        'first_name' => $st->first_name,
                        'last_name' => $st->last_name,
                        'matricule' => $st->matricule,
                        'class_id' => $schoolClass?->id,
                        'class' => $schoolClass?->name ?? 'Non assigné',
                        'level' => $level?->name ?? '',
                        'cycle' => $cycle?->name ?? 'Général',
                        'average' => $avgFormatted,
                        'average_short' => $avgShort,
                        'average_value' => $avgScore !== null ? round((float) $avgScore, 2) : null,
                        'absences_count' => $absences,
                        'lates_count' => $lates,
                        'present_today' => ! $absentToday,
                        'evaluations_count' => $validGrades->count(),
                        'messages_count' => $messagesCount,
                        'alerts_count' => $alertsCount,
                        'is_fees_paid' => $unpaid <= 0,
                        'total_due_fcfa' => (int) $due,
                        'total_paid_fcfa' => (int) $paid,
                        'unpaid_fcfa' => (int) $unpaid,
                        'recent_attendances' => $recentAttendances,
                    ];
                }),
            ]);
        }

        // ─────────────────────────────────────────────
        // 4. ESPACE ÉLÈVE
        // ─────────────────────────────────────────────
        $student = $user->student ?? Student::where('user_id', $user->id)->first();

        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Profil élève introuvable.'], 404);
        }

        $enrollment = $student->enrollments()->with('schoolClass')->latest()->first();
        $classId = $enrollment?->class_id;

        // Moyenne réelle de l'élève
        $studentAvg = $student->grades()->whereNotNull('score')->avg('score');
        $studentAvgFormatted = $studentAvg !== null ? number_format($studentAvg, 2).' / 20' : 'En attente';

        // Rang réel dans sa classe
        $rankFormatted = 'N/A';
        if ($classId && $studentAvg !== null) {
            $classmatesAverages = Grade::whereHas('student.enrollments', fn ($q) => $q->where('class_id', $classId))
                ->whereNotNull('score')
                ->selectRaw('student_id, AVG(score) as avg_score')
                ->groupBy('student_id')
                ->orderByDesc('avg_score')
                ->pluck('avg_score', 'student_id');

            $position = $classmatesAverages->keys()->search($student->id);
            if ($position !== false) {
                $rankNumber = $position + 1;
                $suffix = $rankNumber === 1 ? 'er' : 'ème';
                $rankFormatted = "{$rankNumber}{$suffix} de la classe";
            }
        }

        // Assiduité réelle
        $totalSessions = Attendance::where('student_id', $student->id)->count();
        $absentSessions = Attendance::where('student_id', $student->id)->where('status', 'ABSENT')->count();
        $attendanceRate = $totalSessions > 0
            ? round((($totalSessions - $absentSessions) / $totalSessions) * 100, 1).' %'
            : '100 %';

        return response()->json([
            'success' => true,
            'role' => 'student',
            'student' => [
                'id' => $student->id,
                'name' => "{$student->first_name} {$student->last_name}",
                'matricule' => $student->matricule,
                'class' => $enrollment?->schoolClass?->name ?? 'Classe non assignée',
            ],
            'stats' => [
                'average' => $studentAvgFormatted,
                'rank' => $rankFormatted,
                'attendance_rate' => $attendanceRate,
                'absences_count' => $absentSessions,
            ],
        ]);
    }

    /**
     * Emplois du temps filtrés selon les permissions et le rôle de l'utilisateur.
     */
    public function schedules(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $query = Schedule::with(['schoolClass', 'subject', 'teacher.user'])
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId));

        $childrenList = [];

        // Filtrage selon rôle
        if ($user->teacher) {
            $query->where('teacher_id', $user->teacher->id);
        } elseif ($user->student) {
            $classId = $user->student->enrollments()->latest()->value('class_id');
            $query->where('class_id', $classId);
        } elseif ($user->guardian) {
            $children = $user->guardian->students()->with(['enrollments.schoolClass.level.cycle'])->get();
            $childrenList = $children->map(function ($st) {
                $schoolClass = $st->enrollments->last()?->schoolClass;

                return [
                    'id' => $st->id,
                    'name' => "{$st->first_name} {$st->last_name}",
                    'first_name' => $st->first_name,
                    'class_id' => $schoolClass?->id,
                    'class' => $schoolClass?->name ?? 'Non assigné',
                    'cycle' => $schoolClass?->level?->cycle?->name ?? 'Général',
                ];
            });

            $allowedStudentIds = $children->pluck('id')->toArray();
            $requestedStudentId = $request->query('student_id') ? (int) $request->query('student_id') : null;

            if ($requestedStudentId && in_array($requestedStudentId, $allowedStudentIds, true)) {
                $classId = Enrollment::where('student_id', $requestedStudentId)->latest()->value('class_id');
                $query->where('class_id', $classId ?? 0);
            } else {
                $classIds = Enrollment::whereIn('student_id', $allowedStudentIds)->pluck('class_id');
                $query->whereIn('class_id', $classIds);
            }
        } elseif ($request->query('class_id')) {
            $query->where('class_id', (int) $request->query('class_id'));
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'day_of_week' => ucfirst(strtolower($s->day_of_week)),
                'class_id' => $s->class_id,
                'class_name' => $s->schoolClass?->name ?? 'Classe',
                'subject_id' => $s->subject_id,
                'subject_name' => $s->subject?->name ?? 'Matière',
                'teacher_name' => $s->teacher?->user?->name ?? 'Enseignant',
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'room' => $s->room_number ?? $s->schoolClass?->room_number ?? 'Salle N/A',
            ]);

        return response()->json([
            'success' => true,
            'children' => $childrenList,
            'schedules' => $schedules,
        ]);
    }

    /**
     * Liste réelle des évaluations et notes filtrée selon l'utilisateur connecté.
     */
    public function grades(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. Si élève connecté : renvoyer ses vraies notes obtenues depuis la table grades
        if ($user->student) {
            $student = $user->student;
            $rawGrades = Grade::with(['evaluation.subject', 'evaluation.period', 'evaluation.schoolClass'])
                ->where('student_id', $student->id)
                ->whereNotNull('score')
                ->latest()
                ->take(30)
                ->get();

            $grades = $rawGrades->map(fn ($g) => [
                'id' => $g->id,
                'evaluation_id' => $g->evaluation_id,
                'title' => $g->evaluation?->title ?? 'Évaluation',
                'type' => $g->evaluation?->type ?? 'DEVOIR',
                'subject' => $g->evaluation?->subject?->name ?? 'Matière',
                'class' => $g->evaluation?->schoolClass?->name ?? 'Classe',
                'period' => $g->evaluation?->period?->name ?? 'Période',
                'score' => (float) $g->score,
                'max_score' => (float) ($g->evaluation?->max_score ?? 20),
                'date' => $g->evaluation?->evaluation_date?->format('d/m/Y') ?? $g->created_at?->format('d/m/Y'),
                'is_absent' => (bool) $g->is_absent,
            ]);

            $avgScore = $rawGrades->avg('score');
            $subjectAverages = $rawGrades
                ->groupBy(fn ($g) => $g->evaluation?->subject?->name ?? 'Matière')
                ->map(function ($group, $subjectName) {
                    $avg = round((float) $group->avg('score'), 2);

                    return [
                        'subject' => $subjectName,
                        'average' => $avg,
                        'ratio' => min(1.0, max(0.0, $avg / 20.0)),
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'general_average' => $avgScore !== null ? round((float) $avgScore, 2) : null,
                'subject_averages' => $subjectAverages,
                'evaluations' => $grades,
            ]);
        }

        // 2. Si parent connecté : renvoyer les notes réelles de ses enfants (filtrable par enfant)
        if ($user->guardian) {
            $children = $user->guardian->students()->with(['enrollments.schoolClass.level.cycle'])->get();
            $childrenList = $children->map(function ($st) {
                $schoolClass = $st->enrollments->last()?->schoolClass;

                return [
                    'id' => $st->id,
                    'name' => "{$st->first_name} {$st->last_name}",
                    'first_name' => $st->first_name,
                    'class' => $schoolClass?->name ?? 'Non assigné',
                    'cycle' => $schoolClass?->level?->cycle?->name ?? 'Général',
                ];
            });

            $studentIds = $children->pluck('id');
            $requestedStudentId = $request->query('student_id') ? (int) $request->query('student_id') : null;
            if ($requestedStudentId && $studentIds->contains($requestedStudentId)) {
                $studentIds = collect([$requestedStudentId]);
            }

            $rawGrades = Grade::with(['student', 'evaluation.subject', 'evaluation.period', 'evaluation.schoolClass'])
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('score')
                ->latest()
                ->take(40)
                ->get();

            $grades = $rawGrades->map(fn ($g) => [
                'id' => $g->id,
                'student_id' => $g->student_id,
                'student_name' => "{$g->student?->first_name} {$g->student?->last_name}",
                'title' => $g->evaluation?->title ?? 'Évaluation',
                'type' => $g->evaluation?->type ?? 'DEVOIR',
                'subject' => $g->evaluation?->subject?->name ?? 'Matière',
                'class' => $g->evaluation?->schoolClass?->name ?? 'Classe',
                'period' => $g->evaluation?->period?->name ?? 'Période',
                'score' => (float) $g->score,
                'max_score' => (float) ($g->evaluation?->max_score ?? 20),
                'date' => $g->evaluation?->evaluation_date?->format('d/m/Y') ?? $g->created_at?->format('d/m/Y'),
                'is_absent' => (bool) $g->is_absent,
            ]);

            $avgScore = $rawGrades->avg('score');
            $subjectAverages = $rawGrades
                ->groupBy(fn ($g) => $g->evaluation?->subject?->name ?? 'Matière')
                ->map(function ($group, $subjectName) {
                    $avg = round((float) $group->avg('score'), 2);

                    return [
                        'subject' => $subjectName,
                        'average' => $avg,
                        'ratio' => min(1.0, max(0.0, $avg / 20.0)),
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'children' => $childrenList,
                'general_average' => $avgScore !== null ? round((float) $avgScore, 2) : null,
                'subject_averages' => $subjectAverages,
                'evaluations' => $grades,
            ]);
        }

        // 3. Si enseignant ou administrateur connecté : renvoyer les évaluations de ses cours avec statistiques
        $query = Evaluation::with(['schoolClass.level.cycle', 'subject', 'period', 'grades']);
        $assignedClassesList = [];

        if ($user->teacher) {
            $query->where('teacher_id', $user->teacher->id);
            $activeYear = AcademicYear::getActive();
            $assignedClassesList = TeacherAssignment::with('schoolClass.level.cycle')
                ->where('teacher_id', $user->teacher->id)
                ->when($activeYear?->id, fn ($q) => $q->where('academic_year_id', $activeYear->id))
                ->get()
                ->pluck('schoolClass')
                ->filter()
                ->unique('id')
                ->values()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'cycle' => $c->level?->cycle?->name ?? '',
                ]);
        }

        if ($request->query('class_id')) {
            $query->where('class_id', (int) $request->query('class_id'));
        }

        $rawEvaluations = $query->latest('evaluation_date')
            ->take(40)
            ->get();

        $evaluations = $rawEvaluations->map(function ($e) {
            $validGrades = $e->grades->whereNotNull('score');
            $avg = $validGrades->isNotEmpty() ? round((float) $validGrades->avg('score'), 2) : null;
            $minScore = $validGrades->isNotEmpty() ? round((float) $validGrades->min('score'), 2) : null;
            $maxObtained = $validGrades->isNotEmpty() ? round((float) $validGrades->max('score'), 2) : null;

            return [
                'id' => $e->id,
                'title' => $e->title,
                'type' => $e->type ?? 'DEVOIR',
                'subject_id' => $e->subject_id,
                'subject' => $e->subject?->name ?? 'Matière',
                'class_id' => $e->class_id,
                'class' => $e->schoolClass?->name ?? 'Classe',
                'period_id' => $e->period_id,
                'period' => $e->period?->name ?? 'Période',
                'max_score' => (float) ($e->max_score ?? 20),
                'coefficient' => (int) ($e->coefficient ?? 1),
                'date' => $e->evaluation_date?->format('d/m/Y') ?? '',
                'grades_count' => $validGrades->count(),
                'absents_count' => $e->grades->where('is_absent', true)->count(),
                'class_average' => $avg,
                'score' => $avg,
                'min_score' => $minScore,
                'max_obtained' => $maxObtained,
            ];
        });

        $evalsWithAvg = $evaluations->whereNotNull('class_average');
        $generalAvg = $evalsWithAvg->isNotEmpty() ? round((float) $evalsWithAvg->avg('class_average'), 2) : null;

        $subjectAverages = $evalsWithAvg
            ->groupBy('subject')
            ->map(function ($group, $subjectName) {
                $avg = round((float) $group->avg('class_average'), 2);

                return [
                    'subject' => $subjectName,
                    'average' => $avg,
                    'ratio' => min(1.0, max(0.0, $avg / 20.0)),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'role' => $user->teacher ? 'teacher' : 'admin',
            'assigned_classes' => $assignedClassesList,
            'general_average' => $generalAvg,
            'subject_averages' => $subjectAverages,
            'evaluations' => $evaluations,
        ]);
    }
}
