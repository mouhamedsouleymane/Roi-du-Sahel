<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\EvaluationType;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Period;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\InternalMessagingService;
use App\Services\ReportCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SchoolApiController extends Controller
{
    /** @var array<int, ?Teacher> */
    private array $restrictedTeacherCache = [];

    /**
     * Obtenir l'enseignant associé à l'utilisateur s'il doit être restreint (non administrateur).
     */
    private function getRestrictedTeacher(?User $user): ?Teacher
    {
        if (! $user) {
            return null;
        }

        if (array_key_exists($user->id, $this->restrictedTeacherCache)) {
            return $this->restrictedTeacherCache[$user->id];
        }

        $adminRoles = ['Super Admin', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Fondatrice', 'Comptable'];
        if ($user->hasRole($adminRoles)) {
            return $this->restrictedTeacherCache[$user->id] = null;
        }

        return $this->restrictedTeacherCache[$user->id] = $user->teacher
            ?? ($user->hasRole('Enseignant') ? Teacher::where('user_id', $user->id)->first() : null);
    }

    /**
     * Liste des classes actives avec effectif d'élèves.
     */
    public function classes(Request $request): JsonResponse
    {
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;
        $user = $request->user();

        $query = SchoolClass::with(['level.cycle'])
            ->withCount([
                'enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)
                    ->whereIn('status', ['VALIDE', 'EN_ATTENTE']),
            ])
            ->where('academic_year_id', $activeYearId);

        // Si l'utilisateur est un enseignant non-admin, restreindre strictement à ses classes assignées
        $restrictedTeacher = $this->getRestrictedTeacher($user);
        if ($restrictedTeacher) {
            $assignedClassIds = TeacherAssignment::where('academic_year_id', $activeYearId)
                ->where('teacher_id', $restrictedTeacher->id)
                ->pluck('class_id')
                ->unique()
                ->values();

            $query->whereIn('id', $assignedClassIds);
        }

        $classes = $query->get()
            ->sortBy(fn (SchoolClass $c) => [
                $c->level?->cycle?->pedagogicalOrder() ?? 99,
                $c->level?->order_index ?? 999,
                $c->name,
            ])
            ->values()
            ->map(function (SchoolClass $c) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'code' => $c->name,
                    'cycle' => $c->level?->cycle?->name ?? 'Général',
                    'level' => $c->level?->name ?? '',
                    'room_number' => null,
                    'students_count' => (int) ($c->enrollments_count ?? 0),
                    'grading_scale' => (int) $c->defaultMaxScore(),
                ];
            });

        return response()->json([
            'success' => true,
            'classes' => $classes,
        ]);
    }

    /**
     * Élèves inscrits dans une classe donnée.
     */
    public function classStudents(int $classId, Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->student || $user->guardian) {
            return response()->json([
                'success' => false,
                'message' => 'Accès restreint aux listes nominatives de classe.',
            ], 403);
        }

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $restrictedTeacher = $this->getRestrictedTeacher($user);
        if ($restrictedTeacher) {
            $isAssigned = TeacherAssignment::where('academic_year_id', $activeYearId)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $classId)
                ->exists();

            if (! $isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé. Cette classe ne vous est pas affectée.',
                ], 403);
            }
        }

        $schoolClass = SchoolClass::with(['enrollments' => function ($q) use ($activeYearId) {
            $q->where('enrollments.academic_year_id', $activeYearId)
                ->whereIn('enrollments.status', ['VALIDE', 'EN_ATTENTE'])
                ->join('students', 'enrollments.student_id', '=', 'students.id')
                ->orderBy('students.last_name')
                ->orderBy('students.first_name')
                ->select('enrollments.*')
                ->with('student');
        }])->where('academic_year_id', $activeYearId)->findOrFail($classId);

        $students = $schoolClass->enrollments
            ->filter(fn ($e) => $e->student)
            ->map(function ($enrollment) {
                $student = $enrollment->student;

                return [
                    'id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'matricule' => $student->matricule,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'name' => "{$student->last_name} {$student->first_name}",
                    'gender' => $student->gender,
                    'photo_path' => $student->photo_path,
                ];
            })
            ->sort(function ($a, $b) {
                $cmp = strcasecmp((string) $a['last_name'], (string) $b['last_name']);
                if ($cmp === 0) {
                    return strcasecmp((string) $a['first_name'], (string) $b['first_name']);
                }

                return $cmp;
            })
            ->values();

        return response()->json([
            'success' => true,
            'class_name' => $schoolClass->name,
            'students' => $students,
        ]);
    }

    /**
     * Obtenir la feuille d'appel pour une classe et une date.
     */
    public function getAttendances(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->student || $user->guardian) {
            return response()->json([
                'success' => false,
                'message' => 'Accès restreint. Seuls les enseignants et la direction peuvent consulter la feuille d\'appel.',
            ], 403);
        }

        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'date' => 'nullable|date',
            'subject_id' => 'nullable|exists:subjects,id',
        ]);

        $classId = (int) $request->query('class_id');
        $date = $request->query('date') ? Carbon::parse($request->query('date'))->toDateString() : now()->toDateString();
        $subjectId = $request->query('subject_id');

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $restrictedTeacher = $this->getRestrictedTeacher($user);
        if ($restrictedTeacher) {
            $isAssigned = TeacherAssignment::where('academic_year_id', $activeYearId)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $classId)
                ->exists();

            if (! $isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé. Cette classe ne vous est pas affectée.',
                ], 403);
            }
        }

        $schoolClass = SchoolClass::with(['enrollments' => function ($q) use ($activeYearId) {
            $q->where('enrollments.academic_year_id', $activeYearId)
                ->whereIn('enrollments.status', ['VALIDE', 'EN_ATTENTE'])
                ->join('students', 'enrollments.student_id', '=', 'students.id')
                ->orderBy('students.last_name')
                ->orderBy('students.first_name')
                ->select('enrollments.*')
                ->with('student');
        }])->where('academic_year_id', $activeYearId)->findOrFail($classId);

        $records = Attendance::where('class_id', $classId)
            ->where('academic_year_id', $activeYearId)
            ->whereDate('attendance_date', $date)
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->get()
            ->keyBy('student_id');

        $students = $schoolClass->enrollments
            ->filter(fn ($e) => $e->student)
            ->map(function ($enrollment) use ($records) {
                $student = $enrollment->student;
                $record = $records->get($student->id);

                return [
                    'id' => $student->id,
                    'name' => "{$student->last_name} {$student->first_name}",
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'matricule' => $student->matricule,
                    'gender' => $student->gender,
                    'status' => $record ? $record->status : 'PRESENT',
                    'reason' => $record?->reason,
                ];
            })
            ->sort(function ($a, $b) {
                $cmp = strcasecmp((string) $a['last_name'], (string) $b['last_name']);
                if ($cmp === 0) {
                    return strcasecmp((string) $a['first_name'], (string) $b['first_name']);
                }

                return $cmp;
            })
            ->values();

        return response()->json([
            'success' => true,
            'class_id' => $classId,
            'class_name' => $schoolClass->name,
            'date' => $date,
            'students' => $students,
            'recorded' => $records->isNotEmpty(),
        ]);
    }

    /**
     * Enregistrer ou mettre à jour la feuille d'appel (bulk attendances).
     */
    public function saveAttendances(Request $request): JsonResponse
    {
        $user = $request->user();

        $adminRoles = ['Super Admin', 'Directeur', 'Censeur', 'Surveillant Général'];
        if (! $user->teacher && ! $user->hasRole($adminRoles) && ! $user->hasPermissionTo('record-attendance')) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée. Seuls les enseignants et la direction peuvent enregistrer l\'appel.',
            ], 403);
        }

        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'attendance_date' => 'required|date',
            'subject_id' => 'nullable|exists:subjects,id',
            'attendances' => 'required|array',
            'attendances.*.student_id' => 'required|exists:students,id',
            'attendances.*.status' => 'required|in:PRESENT,ABSENT,RETARD,EXCUSE',
            'attendances.*.reason' => 'nullable|string|max:255',
        ]);

        $activeYear = AcademicYear::getActive();
        if (! $activeYear) {
            return response()->json(['success' => false, 'message' => 'Aucune année scolaire active.'], 422);
        }

        $restrictedTeacher = $this->getRestrictedTeacher($user);
        if ($restrictedTeacher) {
            $isAssigned = TeacherAssignment::where('academic_year_id', $activeYear->id)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $validated['class_id'])
                ->exists();

            if (! $isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé. Cette classe ne vous est pas affectée.',
                ], 403);
            }
        }

        $teacherId = $user->teacher?->id;
        $classId = $validated['class_id'];
        $date = $validated['attendance_date'];
        $subjectId = $validated['subject_id'] ?? null;

        $count = 0;
        DB::transaction(function () use ($validated, $activeYear, $user, $teacherId, $classId, $date, $subjectId, &$count) {
            foreach ($validated['attendances'] as $item) {
                Attendance::updateOrCreate(
                    [
                        'student_id' => $item['student_id'],
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                        'attendance_date' => $date,
                    ],
                    [
                        'teacher_id' => $teacherId,
                        'academic_year_id' => $activeYear->id,
                        'status' => $item['status'],
                        'reason' => $item['reason'] ?? null,
                        'recorded_by' => $user->name,
                    ]
                );
                $count++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Appel enregistré avec succès ({$count} élèves).",
            'count' => $count,
        ]);
    }

    /**
     * Suivi détaillé des présences, absences et retards pour un parent ou un élève.
     */
    public function studentAttendances(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;
        $childrenList = [];
        $studentIds = collect();

        if ($user->guardian) {
            $children = $user->guardian->students()
                ->with(['enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass.level.cycle')])
                ->get();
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
            $requestedId = $request->query('student_id') ? (int) $request->query('student_id') : null;
            if ($requestedId && $studentIds->contains($requestedId)) {
                $studentIds = collect([$requestedId]);
            }
        } elseif ($user->student) {
            $studentIds = collect([$user->student->id]);
        } elseif ($request->query('student_id')) {
            $studentIds = collect([(int) $request->query('student_id')]);
        }

        $records = Attendance::with([
            'student.enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass'),
            'subject',
        ])
            ->where('academic_year_id', $activeYearId)
            ->when($studentIds->isNotEmpty(), fn ($q) => $q->whereIn('student_id', $studentIds))
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->take(50)
            ->get();

        $absencesCount = $records->where('status', 'ABSENT')->count();
        $latesCount = $records->where('status', 'RETARD')->count();
        $presentCount = $records->where('status', 'PRESENT')->count();
        $justifiedCount = $records->where('status', 'ABSENT')->filter(fn ($a) => $a->is_justified || ! empty($a->reason))->count();
        $todayStr = now()->toDateString();
        $absentToday = $records->filter(fn ($a) => substr((string) $a->attendance_date, 0, 10) === $todayStr && $a->status === 'ABSENT')->isNotEmpty();

        return response()->json([
            'success' => true,
            'children' => $childrenList,
            'summary' => [
                'present_today' => ! $absentToday,
                'absences_count' => $absencesCount,
                'justified_count' => $justifiedCount,
                'unjustified_count' => max(0, $absencesCount - $justifiedCount),
                'lates_count' => $latesCount,
                'present_count' => $presentCount,
            ],
            'attendances' => $records->map(function ($a) {
                $schoolClass = $a->student?->enrollments->last()?->schoolClass;

                return [
                    'id' => $a->id,
                    'student_id' => $a->student_id,
                    'student_name' => "{$a->student?->first_name} {$a->student?->last_name}",
                    'class_name' => $schoolClass?->name ?? '',
                    'date' => $a->attendance_date ? Carbon::parse((string) $a->attendance_date)->format('d/m/Y') : '',
                    'session' => $a->session ?? 'Journée',
                    'subject' => $a->subject?->name ?? 'Appel général',
                    'status' => $a->status,
                    'reason' => $a->reason ?? '',
                    'is_justified' => (bool) $a->is_justified || ! empty($a->reason),
                ];
            })->values(),
        ]);
    }

    /**
     * Options disponibles pour créer une évaluation (périodes, matières, types).
     */
    public function evaluationOptions(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->student || $user->guardian) {
            return response()->json([
                'success' => false,
                'message' => 'Accès restreint. Seuls les enseignants et la direction ont accès à la configuration des évaluations.',
            ], 403);
        }

        $activeYear = AcademicYear::getActive();
        $restrictedTeacher = $this->getRestrictedTeacher($user);

        $allowedPeriodTypes = null;
        if ($request->filled('class_id')) {
            $schoolClass = SchoolClass::with('level.cycle')->find($request->integer('class_id'));
            if ($schoolClass?->level?->cycle) {
                $cycleName = mb_strtolower(trim($schoolClass->level->cycle->name));
                $allowedPeriodTypes = [str_contains($cycleName, 'lyc') ? 'SEMESTER' : 'TRIMESTER'];
            }
        } elseif ($restrictedTeacher) {
            $restrictedTeacher->loadMissing([
                'cycle',
                'cycles',
                'assignments' => fn ($q) => $q->when($activeYear, fn ($aq) => $aq->where('academic_year_id', $activeYear->id))->with('schoolClass.level.cycle'),
            ]);

            $cycleNames = collect();
            if ($restrictedTeacher->cycles->isNotEmpty()) {
                $cycleNames = $restrictedTeacher->cycles->pluck('name');
            } elseif ($restrictedTeacher->cycle) {
                $cycleNames = collect([$restrictedTeacher->cycle->name]);
            } else {
                $cycleNames = $restrictedTeacher->assignments->pluck('schoolClass.level.cycle.name')->filter();
            }

            if ($cycleNames->isNotEmpty()) {
                $allowedPeriodTypes = $cycleNames->map(function (string $name): string {
                    return str_contains(mb_strtolower(trim($name)), 'lyc') ? 'SEMESTER' : 'TRIMESTER';
                })->unique()->values()->all();
            }
        }

        $yearId = $activeYear?->id ?? 0;
        /** @var array<int, array<string, mixed>> $periodRows */
        $periodRows = Cache::remember("api_periods_year_v2_{$yearId}", 60, function () use ($yearId): array {
            return Period::where('academic_year_id', $yearId)
                ->orderBy('order')
                ->get()
                ->map(fn (Period $p): array => $p->getAttributes())
                ->all();
        });

        $periods = Period::hydrate($periodRows)->filter(function (Period $period) use ($allowedPeriodTypes): bool {
                if (! $period->isCurrent()) {
                    return false;
                }

                if ($allowedPeriodTypes !== null && ! in_array($period->type, $allowedPeriodTypes, true)) {
                    return false;
                }

                return true;
            })
            ->map(fn (Period $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'type' => $period->type,
                'order' => $period->order,
            ])
            ->values();

        $subjectsQuery = Subject::where('is_active', true);

        if ($restrictedTeacher) {
            $assignedSubjectIds = TeacherAssignment::where('academic_year_id', $activeYear?->id ?? 0)
                ->where('teacher_id', $restrictedTeacher->id)
                ->pluck('subject_id')
                ->unique()
                ->values();

            $subjectsQuery->whereIn('id', $assignedSubjectIds);
        }

        $subjects = $subjectsQuery->orderBy('name')->get(['id', 'name', 'code']);

        $types = EvaluationType::activeCached()->map(fn (EvaluationType $t): array => [
            'code' => $t->code,
            'label' => $t->label,
            'short_label' => $t->short_label,
            'bucket' => $t->bucket,
            'default_coefficient' => $t->default_coefficient,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'periods' => $periods,
            'subjects' => $subjects,
            'types' => $types,
        ]);
    }

    /**
     * Créer une évaluation et enregistrer les notes associées en une seule requête.
     */
    public function recordEvaluationWithGrades(Request $request): JsonResponse
    {
        $user = $request->user();

        $adminRoles = ['Super Admin', 'Directeur', 'Censeur'];
        if (! $user->teacher && ! $user->hasRole($adminRoles) && ! $user->hasPermissionTo('enter-grades')) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée. Seuls les enseignants et la direction peuvent saisir des notes.',
            ], 403);
        }

        $maxScore = is_numeric($request->input('max_score')) ? (float) $request->input('max_score') : 20.0;

        $validated = $request->validate([
            'period_id' => 'required|exists:periods,id',
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:125',
            'type' => ['required', 'string', Rule::in(EvaluationType::activeCodes())],
            'max_score' => 'required|numeric|min:1|max:100',
            'evaluation_date' => 'required|date',
            'grades' => 'required|array',
            'grades.*.student_id' => 'required|exists:students,id',
            'grades.*.score' => 'nullable|numeric|min:0|max:'.$maxScore,
            'grades.*.is_absent' => 'nullable|boolean',
            'grades.*.comment' => 'nullable|string|max:255',
        ], [
            'grades.*.score.max' => "Une note ne peut pas dépasser le barème ({$maxScore}).",
            'grades.*.score.min' => 'Une note ne peut pas être négative.',
        ]);

        $period = Period::with('academicYear')->find($validated['period_id']);
        if ($period && ($period->is_closed || $period->academicYear?->is_closed)) {
            return response()->json([
                'success' => false,
                'message' => "La période {$period->name} est clôturée. Aucune note ne peut y être enregistrée.",
            ], 422);
        }

        $restrictedTeacher = $this->getRestrictedTeacher($user);
        if ($restrictedTeacher) {
            $activeYear = AcademicYear::getActive();
            $isAssigned = TeacherAssignment::where('academic_year_id', $activeYear?->id ?? 0)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $validated['class_id'])
                ->where('subject_id', $validated['subject_id'])
                ->exists();

            if (! $isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé. Vous n\'êtes pas affecté à cette classe pour cette matière.',
                ], 403);
            }
        }

        $teacher = $user->teacher ?? ($user->hasRole('Enseignant') ? Teacher::where('user_id', $user->id)->first() : null) ?? Teacher::query()->first();

        $savedEvaluation = DB::transaction(function () use ($validated, $teacher) {
            $evaluation = Evaluation::create([
                'period_id' => $validated['period_id'],
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
                'teacher_id' => $teacher?->id ?? 1,
                'title' => $validated['title'],
                'type' => $validated['type'],
                'max_score' => $validated['max_score'],
                'coefficient' => 1,
                'evaluation_date' => $validated['evaluation_date'],
            ]);

            foreach ($validated['grades'] as $g) {
                Grade::create([
                    'evaluation_id' => $evaluation->id,
                    'student_id' => $g['student_id'],
                    'score' => $g['score'] ?? null,
                    'is_absent' => ! empty($g['is_absent']),
                    'comment' => $g['comment'] ?? null,
                ]);
            }

            return $evaluation;
        });

        return response()->json([
            'success' => true,
            'message' => 'Évaluation et notes enregistrées avec succès.',
            'evaluation_id' => $savedEvaluation->id,
        ]);
    }

    /**
     * Consulter le détail d'une évaluation et l'historique complet de ses notes.
     */
    public function evaluationDetails(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $adminRoles = ['Super Admin', 'Directeur', 'Censeur'];

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $evaluation = Evaluation::with([
            'schoolClass.level.cycle',
            'subject',
            'period.academicYear',
            'teacher.user',
            'grades.student',
        ])->whereHas('period', fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->findOrFail($id);

        if ($user->teacher && $evaluation->teacher_id !== $user->teacher->id && ! $user->hasRole($adminRoles)) {
            $isAssigned = TeacherAssignment::where('teacher_id', $user->teacher->id)
                ->where('class_id', $evaluation->class_id)
                ->where('subject_id', $evaluation->subject_id)
                ->exists();

            if (! $isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé à cette évaluation.',
                ], 403);
            }
        }

        $academicYearId = $evaluation->period?->academic_year_id ?? AcademicYear::getActive()?->id ?? 0;

        $enrollments = Enrollment::query()
            ->where('enrollments.class_id', $evaluation->class_id)
            ->where('enrollments.academic_year_id', $academicYearId)
            ->whereIn('enrollments.status', ['VALIDE', 'EN_ATTENTE'])
            ->join('students', 'enrollments.student_id', '=', 'students.id')
            ->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->select('enrollments.*')
            ->with('student')
            ->get();

        $existingGrades = $evaluation->grades->keyBy('student_id');

        $studentsData = $enrollments
            ->filter(fn ($e) => $e->student)
            ->map(function ($enrollment) use ($existingGrades) {
                $student = $enrollment->student;
                $grade = $existingGrades->get($student->id);

                return [
                    'student_id' => $student->id,
                    'grade_id' => $grade?->id,
                    'matricule' => $student->matricule,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'name' => "{$student->last_name} {$student->first_name}",
                    'gender' => $student->gender,
                    'photo_path' => $student->photo_path,
                    'score' => $grade?->score !== null ? (float) $grade->score : null,
                    'is_absent' => (bool) ($grade?->is_absent ?? false),
                    'comment' => $grade?->comment ?? '',
                ];
            })
            ->values();

        $validGrades = $evaluation->grades->whereNotNull('score');
        $avg = $validGrades->isNotEmpty() ? round((float) $validGrades->avg('score'), 2) : null;
        $min = $validGrades->isNotEmpty() ? round((float) $validGrades->min('score'), 2) : null;
        $max = $validGrades->isNotEmpty() ? round((float) $validGrades->max('score'), 2) : null;

        return response()->json([
            'success' => true,
            'evaluation' => [
                'id' => $evaluation->id,
                'title' => $evaluation->title,
                'type' => $evaluation->type ?? 'DEVOIR',
                'class_id' => $evaluation->class_id,
                'class_name' => $evaluation->schoolClass?->name ?? 'Classe',
                'cycle' => $evaluation->schoolClass?->level?->cycle?->name ?? 'Général',
                'subject_id' => $evaluation->subject_id,
                'subject_name' => $evaluation->subject?->name ?? 'Matière',
                'period_id' => $evaluation->period_id,
                'period_name' => $evaluation->period?->name ?? 'Période',
                'academic_year' => $evaluation->period?->academicYear?->name ?? 'Année active',
                'date' => $evaluation->evaluation_date?->format('d/m/Y') ?? '',
                'max_score' => (float) ($evaluation->max_score ?? 20),
                'coefficient' => (int) ($evaluation->coefficient ?? 1),
                'teacher_name' => $evaluation->teacher?->user?->name ?? 'Enseignant',
                'stats' => [
                    'total_students' => $enrollments->count(),
                    'graded_count' => $validGrades->count(),
                    'absent_count' => $evaluation->grades->where('is_absent', true)->count(),
                    'class_average' => $avg,
                    'min_score' => $min,
                    'max_score' => $max,
                ],
                'students' => $studentsData,
            ],
        ]);
    }

    /**
     * Mettre à jour les notes d'une évaluation existante.
     */
    public function updateEvaluationGrades(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $adminRoles = ['Super Admin', 'Directeur', 'Censeur'];
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;
        $evaluation = Evaluation::with('period.academicYear')
            ->whereHas('period', fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->findOrFail($id);

        if ($evaluation->period?->is_closed || $evaluation->period?->academicYear?->is_closed) {
            return response()->json([
                'success' => false,
                'message' => 'Cette période est clôturée : les notes ne peuvent plus être modifiées.',
            ], 422);
        }

        if ($user->teacher && $evaluation->teacher_id !== $user->teacher->id && ! $user->hasRole($adminRoles)) {
            return response()->json(['success' => false, 'message' => 'Action non autorisée.'], 403);
        }

        $effectiveMaxScore = is_numeric($request->input('max_score'))
            ? (float) $request->input('max_score')
            : (float) $evaluation->max_score;

        $validated = $request->validate([
            'title' => 'nullable|string|max:125',
            'max_score' => 'nullable|numeric|min:1|max:100',
            'grades' => 'required|array',
            'grades.*.student_id' => 'required|exists:students,id',
            'grades.*.score' => 'nullable|numeric|min:0|max:'.$effectiveMaxScore,
            'grades.*.is_absent' => 'nullable|boolean',
            'grades.*.comment' => 'nullable|string|max:255',
        ], [
            'grades.*.score.max' => "Une note ne peut pas dépasser le barème ({$effectiveMaxScore}).",
            'grades.*.score.min' => 'Une note ne peut pas être négative.',
        ]);

        DB::transaction(function () use ($evaluation, $validated) {
            if (! empty($validated['title'])) {
                $evaluation->title = $validated['title'];
            }
            if (! empty($validated['max_score'])) {
                $evaluation->max_score = $validated['max_score'];
            }
            $evaluation->save();

            foreach ($validated['grades'] as $g) {
                Grade::updateOrCreate(
                    [
                        'evaluation_id' => $evaluation->id,
                        'student_id' => $g['student_id'],
                    ],
                    [
                        'score' => isset($g['score']) && $g['score'] !== '' && $g['score'] !== null ? (float) $g['score'] : null,
                        'is_absent' => ! empty($g['is_absent']),
                        'comment' => $g['comment'] ?? null,
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Notes de l\'évaluation mises à jour avec succès.',
        ]);
    }

    /**
     * Consultation des Bulletins Scolaires Officiels (Report Cards).
     */
    public function reportCards(Request $request, ReportCardService $reportCardService): JsonResponse
    {
        $user = $request->user();
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;
        $childrenList = [];
        $targetStudents = collect();

        $enrollmentsWithClass = ['enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass.level.cycle')];

        if ($user->guardian) {
            $children = $user->guardian->students()->with($enrollmentsWithClass)->get();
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

            $requestedId = $request->query('student_id') ? (int) $request->query('student_id') : null;
            $targetStudents = $requestedId
                ? $children->where('id', $requestedId)->values()
                : $children;
        } elseif ($user->student) {
            $targetStudents = collect([$user->student->load($enrollmentsWithClass)]);
        } elseif ($request->query('student_id')) {
            $st = Student::with($enrollmentsWithClass)->find((int) $request->query('student_id'));
            if ($st) {
                $targetStudents = collect([$st]);
            }
        }

        $cardsData = [];
        foreach ($targetStudents as $student) {
            $storedCards = ReportCard::with(['period', 'schoolClass.level.cycle'])
                ->where('student_id', $student->id)
                ->whereHas('period', fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->orderByDesc('period_id')
                ->get();

            if ($storedCards->isNotEmpty()) {
                foreach ($storedCards as $rc) {
                    $payload = $rc->details;
                    if (! $payload || empty($payload['details'])) {
                        $payload = $reportCardService->calculateGeneralAverage($student, $rc->period, $rc->class_id);
                    }

                    $subjects = collect($payload['details'] ?? [])->map(fn ($row) => [
                        'subject' => $row['subject_name'] ?? 'Matière',
                        'coefficient' => $row['coefficient'] ?? 1,
                        'class_score' => $row['mc'] ?? null,
                        'exam_score' => $row['nc'] ?? null,
                        'average' => $row['ms'] ?? $row['average'] ?? null,
                        'weighted_score' => $row['weighted_score'] ?? null,
                        'rank' => $row['subject_rank'] ?? '-',
                        'appreciation' => $row['appreciation'] ?? '',
                        'teacher' => $row['teacher_name'] ?? '',
                    ])->values();

                    $cardsData[] = [
                        'id' => $rc->id,
                        'student_id' => $student->id,
                        'student_name' => "{$student->first_name} {$student->last_name}",
                        'matricule' => $student->matricule,
                        'class_name' => $rc->schoolClass?->name ?? '',
                        'cycle' => $rc->schoolClass?->level?->cycle?->name ?? '',
                        'grading_scale' => (int) ($rc->schoolClass?->defaultMaxScore() ?? ($rc->period?->type === 'TRIMESTRE' ? 10 : 20)),
                        'period_name' => $rc->period?->name ?? 'Période',
                        'general_average' => round((float) $rc->general_average, 2),
                        'rank' => $rc->rank,
                        'total_students' => $rc->total_students,
                        'class_average' => round((float) $rc->class_average, 2),
                        'min_average' => round((float) $rc->min_average, 2),
                        'max_average' => round((float) $rc->max_average, 2),
                        'appreciation' => $rc->appreciation ?? 'Travail régulier.',
                        'is_published' => (bool) $rc->is_published,
                        'subjects' => $subjects,
                        'discipline' => $payload['discipline'] ?? [],
                    ];
                }
            } else {
                // Calcul dynamique du bulletin en cours à partir des évaluations réelles si le bulletin n'est pas encore figé
                $enrollment = $student->enrollments->last();
                $schoolClass = $enrollment?->schoolClass;
                $period = Period::where('academic_year_id', $activeYear?->id ?? 0)->orderBy('order')->first();

                if ($schoolClass && $period) {
                    $payload = $reportCardService->calculateGeneralAverage($student, $period, $schoolClass->id);
                    $subjects = collect($payload['details'] ?? [])->map(fn ($row) => [
                        'subject' => $row['subject_name'] ?? 'Matière',
                        'coefficient' => $row['coefficient'] ?? 1,
                        'class_score' => $row['mc'] ?? null,
                        'exam_score' => $row['nc'] ?? null,
                        'average' => $row['ms'] ?? $row['average'] ?? null,
                        'weighted_score' => $row['weighted_score'] ?? null,
                        'rank' => $row['subject_rank'] ?? '-',
                        'appreciation' => $row['appreciation'] ?? '',
                        'teacher' => $row['teacher_name'] ?? '',
                    ])->values();

                    $cardsData[] = [
                        'id' => null,
                        'student_id' => $student->id,
                        'student_name' => "{$student->first_name} {$student->last_name}",
                        'matricule' => $student->matricule,
                        'class_name' => $schoolClass->name,
                        'cycle' => $schoolClass->level?->cycle?->name ?? '',
                        'period_name' => $period->name.' (En cours)',
                        'general_average' => round((float) ($payload['totals']['general_average'] ?? 0), 2),
                        'rank' => null,
                        'total_students' => $schoolClass->enrollments()->count(),
                        'class_average' => null,
                        'min_average' => null,
                        'max_average' => null,
                        'appreciation' => 'Bulletin provisoire calculé sur les évaluations saisies.',
                        'is_published' => false,
                        'subjects' => $subjects,
                        'discipline' => $payload['discipline'] ?? [],
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'children' => $childrenList,
            'report_cards' => $cardsData,
        ]);
    }

    /**
     * Consultation des finances, factures & reçus de paiements (pour parents & administration).
     */
    public function finances(Request $request): JsonResponse
    {
        $user = $request->user();

        $adminRoles = ['Super Admin', 'Directeur', 'Comptable', 'Caissier', 'Fondatrice'];
        if ($user->teacher && ! $user->hasRole($adminRoles) && ! $user->guardian && ! $user->student) {
            return response()->json([
                'success' => false,
                'message' => 'Accès restreint. Le module comptable est réservé à la direction, aux parents et aux élèves.',
            ], 403);
        }

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $query = Invoice::with([
            'student.enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass.level.cycle'),
            'feeType',
            'payments',
        ])->where('academic_year_id', $activeYearId);
        $childrenList = [];

        if ($user->guardian) {
            $children = $user->guardian->students()
                ->with(['enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass.level.cycle')])
                ->get();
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
                $query->where('student_id', $requestedStudentId);
            } else {
                $query->whereIn('student_id', $studentIds);
            }
        } elseif ($user->student) {
            $query->where('student_id', $user->student->id);
        }

        $rawInvoices = $query->latest()->take(40)->get();

        $allPayments = [];
        $invoices = $rawInvoices->map(function ($inv) use (&$allPayments) {
            $schoolClass = $inv->student?->enrollments->last()?->schoolClass;
            $studentFullName = "{$inv->student?->first_name} {$inv->student?->last_name}";
            $feeName = $inv->feeType?->name ?? 'Frais scolaire';

            $invPayments = $inv->payments->map(function ($p) use ($inv, $studentFullName, $schoolClass, $feeName) {
                $item = [
                    'id' => $p->id,
                    'invoice_id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'receipt_number' => $p->receipt_number ?? "REC-{$p->id}",
                    'student_name' => $studentFullName,
                    'matricule' => $inv->student?->matricule ?? '',
                    'class_name' => $schoolClass?->name ?? '',
                    'fee_name' => $feeName,
                    'amount' => (float) $p->amount,
                    'payment_method' => $p->payment_method ?? 'Guichet',
                    'payment_date' => $p->payment_date ? Carbon::parse((string) $p->payment_date)->format('d/m/Y') : $p->created_at?->format('d/m/Y'),
                ];
                $allPayments[] = $item;

                return $item;
            })->values();

            return [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'student_id' => $inv->student_id,
                'student_name' => $studentFullName,
                'class_name' => $schoolClass?->name ?? '',
                'cycle' => $schoolClass?->level?->cycle?->name ?? '',
                'matricule' => $inv->student?->matricule,
                'fee_name' => $feeName,
                'amount_due' => (float) $inv->amount_due,
                'amount_paid' => (float) $inv->amount_paid,
                'balance' => max(0, (float) $inv->amount_due - (float) $inv->amount_paid),
                'status' => $inv->status,
                'is_paid' => (float) $inv->amount_paid >= (float) $inv->amount_due,
                'due_date' => $inv->due_date ? Carbon::parse((string) $inv->due_date)->format('d/m/Y') : null,
                'created_at' => $inv->created_at?->format('d/m/Y'),
                'payments' => $invPayments,
            ];
        });

        $totalDue = $invoices->sum('amount_due');
        $totalPaid = $invoices->sum('amount_paid');

        return response()->json([
            'success' => true,
            'children' => $childrenList,
            'summary' => [
                'total_due' => $totalDue,
                'total_paid' => $totalPaid,
                'total_remaining' => max(0, $totalDue - $totalPaid),
                'recovery_rate' => $totalDue > 0 ? round(($totalPaid / $totalDue) * 100, 1) : 100.0,
            ],
            'invoices' => $invoices,
            'payments' => $allPayments,
        ]);
    }

    /**
     * Signaler une indiscipline d'un élève à l'administration.
     */
    public function reportDiscipline(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'class_id' => 'nullable|integer|exists:classes,id',
            'incident_type' => 'required|string|max:120',
            'gravity' => 'required|string|max:40',
            'description' => 'required|string|min:5|max:3000',
        ]);

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $student = Student::with([
            'guardians',
            'enrollments' => fn ($q) => $q->where('academic_year_id', $activeYearId)->with('schoolClass'),
        ])->findOrFail($validated['student_id']);
        $schoolClass = ! empty($validated['class_id'])
            ? SchoolClass::where('academic_year_id', $activeYearId)->find($validated['class_id'])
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

        return response()->json([
            'success' => true,
            'message' => "Le signalement d'indiscipline pour {$studentName} a été transmis à l'administration avec succès.",
            'data' => [
                'id' => $msg->id,
                'student_id' => $student->id,
                'student_name' => $studentName,
                'class_name' => $className,
                'category' => $msg->category,
                'subject' => $msg->subject,
                'created_at' => $msg->created_at?->format('d/m/Y H:i'),
            ],
        ], 201);
    }

    /**
     * Messagerie interne & Notifications (Web <-> Mobile).
     */
    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();
        $childrenList = [];

        if (! Schema::hasTable('school_messages')) {
            return response()->json([
                'success' => true,
                'children' => [],
                'unread_count' => 0,
                'messages' => [],
            ]);
        }

        $adminRoles = ['Super Admin', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Comptable', 'Fondatrice'];
        $isAdmin = $user->hasRole($adminRoles);
        $role = $isAdmin ? 'admin' : ($user->guardian ? 'parent' : ($user->student ? 'student' : ($user->teacher ? 'teacher' : 'user')));

        $query = SchoolMessage::with(['guardian', 'student.enrollments.schoolClass', 'sender'])
            ->latest();

        if ($user->guardian && ! $isAdmin) {
            $guardian = $user->guardian;
            $children = $guardian->students()->with(['enrollments.schoolClass.level.cycle'])->get();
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

            $studentIds = $children->pluck('id')->toArray();
            $requestedStudentId = $request->query('student_id') ? (int) $request->query('student_id') : null;

            $query->where(function ($q) use ($guardian, $user, $studentIds, $requestedStudentId) {
                if ($requestedStudentId && in_array($requestedStudentId, $studentIds, true)) {
                    $q->where('student_id', $requestedStudentId)
                        ->where(function ($sub) use ($guardian, $user) {
                            $sub->where('guardian_id', $guardian->id)
                                ->orWhere('recipient_id', $user->id);
                        });
                } else {
                    $q->where('guardian_id', $guardian->id)
                        ->orWhere('recipient_id', $user->id)
                        ->orWhere('sender_id', $user->id);
                }
            })->where('category', '!=', 'DISCIPLINE');
        } elseif ($user->student) {
            // Un élève ne doit JAMAIS voir les messages d'absence/retard/discipline
            $query->where('student_id', $user->student->id)
                ->where(function ($q) use ($user) {
                    $q->where('recipient_id', $user->id)
                        ->orWhereNull('recipient_id');
                })
                ->whereNotIn('category', ['ABSENCE', 'RETARD', 'DISCIPLINE']);
        } elseif ($user->teacher && ! $isAdmin) {
            // Un enseignant ne voit que ses échanges directs avec la direction (signalements, réponses) et JAMAIS les alertes d'absence aux parents
            $query->where(function ($q) use ($user) {
                $q->where('recipient_id', $user->id)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('sender_id', $user->id)
                            ->where('is_automated', false);
                    });
            })
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        } elseif (! $isAdmin) {
            // Autre profil non-administrateur : pas d'accès aux alertes d'absences
            $query->where(function ($q) use ($user) {
                $q->where('recipient_id', $user->id)
                    ->orWhere('sender_id', $user->id);
            })
                ->whereNotIn('category', ['ABSENCE', 'RETARD', 'DISCIPLINE']);
        }

        if ($request->filled('category')) {
            $query->where('category', strtoupper((string) $request->query('category')));
        }

        $messages = $query->with(['student.enrollments.schoolClass', 'guardian', 'sender'])->take(50)->get();
        $unreadCount = $messages->filter(function ($m) use ($isAdmin, $user) {
            if ($m->is_read) {
                return false;
            }
            if ($isAdmin) {
                return ! $m->is_from_school;
            }

            return $m->is_from_school && $m->sender_id !== $user->id;
        })->count();

        return response()->json([
            'success' => true,
            'role' => $role,
            'children' => $childrenList,
            'unread_count' => $unreadCount,
            'messages' => $messages->map(function ($m) use ($isAdmin, $user) {
                $schoolClass = $m->student?->enrollments->last()?->schoolClass;
                $senderRole = $m->is_from_school ? 'school' : ($m->guardian_id ? 'parent' : 'teacher');
                $isMine = $isAdmin
                    ? (bool) $m->is_from_school
                    : ($m->sender_id === $user->id || (! $m->is_from_school && $user->guardian && $m->guardian_id === $user->guardian->id));

                return [
                    'id' => $m->id,
                    'category' => $m->category,
                    'subject' => $m->subject,
                    'body' => $m->body,
                    'is_from_school' => (bool) $m->is_from_school,
                    'is_mine' => $isMine,
                    'is_automated' => (bool) $m->is_automated,
                    'is_broadcast' => (bool) $m->is_broadcast,
                    'is_read' => (bool) $m->is_read,
                    'sender_id' => $m->sender_id,
                    'recipient_id' => $m->recipient_id,
                    'sender_role' => $senderRole,
                    'student_id' => $m->student_id,
                    'student_name' => $m->student ? "{$m->student->first_name} {$m->student->last_name}" : null,
                    'class_name' => $schoolClass?->name ?? '',
                    'guardian_id' => $m->guardian_id,
                    'guardian_name' => $m->guardian ? "{$m->guardian->first_name} {$m->guardian->last_name}" : null,
                    'sender_name' => $m->is_from_school
                        ? ($m->sender?->name ?? 'Administration CSP Les Rois du Sahel')
                        : ($m->guardian ? "{$m->guardian->first_name} {$m->guardian->last_name}" : ($m->sender?->name ?? 'Enseignant')),
                    'date' => $m->created_at?->format('d/m/Y H:i') ?? '',
                ];
            })->values(),
        ]);
    }

    /**
     * Envoyer un message dans la messagerie interne depuis l'application mobile.
     */
    public function sendMessage(Request $request, InternalMessagingService $messaging): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'student_id' => 'nullable|exists:students,id',
            'guardian_id' => 'nullable|exists:guardians,id',
            'recipient_id' => 'nullable|integer|exists:users,id',
            'category' => 'nullable|string|max:40',
            'subject' => 'required|string|max:191',
            'body' => 'required|string|max:3000',
            'is_broadcast' => 'nullable|boolean',
            'target' => 'nullable|string|in:all,maternelle,primaire,college,lycee,class',
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        // Si diffusion d'annonce par la direction
        if (! empty($validated['is_broadcast']) && ! $user->guardian && ! $user->student) {
            $count = $messaging->broadcastAnnouncement(
                title: $validated['subject'],
                content: $validated['body'],
                category: $validated['category'] ?? 'ANNONCE',
                target: $validated['target'] ?? 'all',
                classId: $validated['class_id'] ?? null,
                senderId: $user->id
            );

            return response()->json([
                'success' => true,
                'message' => "Annonce diffusée à {$count} parent(s).",
            ]);
        }

        $adminRoles = ['Super Admin', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Comptable', 'Fondatrice'];
        $isAdmin = $user->hasRole($adminRoles);
        $isFromSchool = $isAdmin && ! $user->guardian && ! $user->student;
        $guardianId = $user->guardian?->id ?? ($isAdmin ? ($validated['guardian_id'] ?? null) : null);
        $studentId = $validated['student_id'] ?? null;
        $explicitRecipientId = $isAdmin ? ($validated['recipient_id'] ?? null) : null;

        if ($user->guardian && ! $studentId) {
            $studentId = $user->guardian->students()->first()?->id;
        }
        if ($isAdmin && ! $guardianId && ! $explicitRecipientId && $studentId) {
            $student = Student::with('guardians')->find($studentId);
            $guardianId = $student?->guardians->first()?->id;
        }

        $targetGuardian = $guardianId ? Guardian::query()->find($guardianId) : null;

        $msg = SchoolMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => $explicitRecipientId ?: ($isFromSchool ? $targetGuardian?->user_id : null),
            'guardian_id' => $guardianId,
            'student_id' => $studentId,
            'category' => strtoupper($validated['category'] ?? 'MESSAGE'),
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'is_from_school' => $isFromSchool,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message envoyé avec succès.',
            'data' => [
                'id' => $msg->id,
                'subject' => $msg->subject,
                'body' => $msg->body,
                'date' => $msg->created_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Marquer un message comme lu.
     */
    public function markMessageRead(int $id, Request $request): JsonResponse
    {
        $msg = SchoolMessage::find($id);
        if ($msg && ! $msg->is_read) {
            $msg->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Modifier le contenu d'un message existant.
     */
    public function updateMessage(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $msg = SchoolMessage::find($id);

        if (! $msg) {
            return response()->json([
                'success' => false,
                'message' => 'Message introuvable.',
            ], 404);
        }

        // Vérification des droits : l'auteur ou un administrateur
        $isAdmin = $user->hasRole(['Super Admin', 'Admin', 'Directeur', 'Censeur']);
        if ($msg->sender_id !== $user->id && ! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée. Vous ne pouvez modifier que vos propres messages.',
            ], 403);
        }

        $validated = $request->validate([
            'body' => 'required|string|max:3000',
            'subject' => 'nullable|string|max:191',
        ]);

        $updateData = [
            'body' => $validated['body'],
        ];

        if (! empty($validated['subject'])) {
            $updateData['subject'] = $validated['subject'];
        }

        $msg->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Message modifié avec succès.',
            'data' => [
                'id' => $msg->id,
                'subject' => $msg->subject,
                'body' => $msg->body,
                'updated_at' => $msg->updated_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Supprimer un message.
     */
    public function deleteMessage(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $msg = SchoolMessage::find($id);

        if (! $msg) {
            return response()->json([
                'success' => false,
                'message' => 'Message introuvable.',
            ], 404);
        }

        // Vérification des droits : l'auteur ou un administrateur
        $isAdmin = $user->hasRole(['Super Admin', 'Admin', 'Directeur', 'Censeur']);
        if ($msg->sender_id !== $user->id && ! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Action non autorisée. Vous ne pouvez supprimer que vos propres messages.',
            ], 403);
        }

        $msg->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message supprimé avec succès.',
        ]);
    }
}
