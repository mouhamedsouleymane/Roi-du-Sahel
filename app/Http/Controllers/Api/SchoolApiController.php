<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Evaluation;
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
use App\Services\InternalMessagingService;
use App\Services\ReportCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchoolApiController extends Controller
{
    /**
     * Liste des classes actives avec effectif d'élèves.
     */
    public function classes(Request $request): JsonResponse
    {
        $activeYear = AcademicYear::getActive();
        $user = $request->user();

        $query = SchoolClass::with(['level.cycle'])
            ->withCount('enrollments')
            ->where('academic_year_id', $activeYear?->id ?? 0);

        // Si l'utilisateur est enseignant, restreindre à ses classes assignées
        if ($user->teacher) {
            $assignedClassIds = TeacherAssignment::where('academic_year_id', $activeYear?->id ?? 0)
                ->where('teacher_id', $user->teacher->id)
                ->pluck('class_id')
                ->unique();

            if ($assignedClassIds->isNotEmpty()) {
                $query->whereIn('id', $assignedClassIds);
            }
        }

        $classes = $query->orderBy('name')->get()->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->name,
                'cycle' => $c->level?->cycle?->name ?? 'Général',
                'level' => $c->level?->name ?? '',
                'room_number' => $c->room_number ?? 'Salle N/A',
                'students_count' => (int) ($c->enrollments_count ?? 0),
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

        $schoolClass = SchoolClass::with(['enrollments.student'])->findOrFail($classId);

        $students = $schoolClass->enrollments->map(function ($enrollment) {
            $student = $enrollment->student;

            return [
                'id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'matricule' => $student->matricule,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'name' => "{$student->first_name} {$student->last_name}",
                'gender' => $student->gender,
                'photo_path' => $student->photo_path,
            ];
        })->sortBy('last_name')->values();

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

        $schoolClass = SchoolClass::with('enrollments.student')->findOrFail($classId);

        $records = Attendance::where('class_id', $classId)
            ->whereDate('attendance_date', $date)
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->get()
            ->keyBy('student_id');

        $students = $schoolClass->enrollments->map(function ($enrollment) use ($records) {
            $student = $enrollment->student;
            $record = $records->get($student->id);

            return [
                'id' => $student->id,
                'name' => "{$student->first_name} {$student->last_name}",
                'matricule' => $student->matricule,
                'gender' => $student->gender,
                'status' => $record ? $record->status : 'PRESENT',
                'reason' => $record?->reason,
            ];
        })->sortBy('name')->values();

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
        $childrenList = [];
        $studentIds = collect();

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
            $requestedId = $request->query('student_id') ? (int) $request->query('student_id') : null;
            if ($requestedId && $studentIds->contains($requestedId)) {
                $studentIds = collect([$requestedId]);
            }
        } elseif ($user->student) {
            $studentIds = collect([$user->student->id]);
        } elseif ($request->query('student_id')) {
            $studentIds = collect([(int) $request->query('student_id')]);
        }

        $records = Attendance::with(['student.enrollments.schoolClass', 'subject'])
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

        $periods = Period::where('academic_year_id', $activeYear?->id ?? 0)
            ->orderBy('order')
            ->get(['id', 'name', 'type', 'order']);

        $subjectsQuery = Subject::where('is_active', true);

        if ($user->teacher) {
            $assignedSubjectIds = TeacherAssignment::where('academic_year_id', $activeYear?->id ?? 0)
                ->where('teacher_id', $user->teacher->id)
                ->pluck('subject_id')
                ->unique();

            if ($assignedSubjectIds->isNotEmpty()) {
                $subjectsQuery->whereIn('id', $assignedSubjectIds);
            }
        }

        $subjects = $subjectsQuery->orderBy('name')->get(['id', 'name', 'code']);

        $types = [
            ['code' => 'DEVOIR', 'label' => 'Devoir surveillé'],
            ['code' => 'COMPOSITION', 'label' => 'Composition trimestrielle'],
            ['code' => 'CONTROLE', 'label' => 'Contrôle continu'],
            ['code' => 'EXAMEN', 'label' => 'Examen blanc'],
        ];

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

        $validated = $request->validate([
            'period_id' => 'required|exists:periods,id',
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:125',
            'type' => 'required|in:DEVOIR,COMPOSITION,CONTROLE,EXAMEN',
            'max_score' => 'required|numeric|min:1|max:100',
            'evaluation_date' => 'required|date',
            'grades' => 'required|array',
            'grades.*.student_id' => 'required|exists:students,id',
            'grades.*.score' => 'nullable|numeric|min:0',
            'grades.*.is_absent' => 'nullable|boolean',
            'grades.*.comment' => 'nullable|string|max:255',
        ]);

        $teacher = $user->teacher ?? Teacher::first();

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
     * Consultation des Bulletins Scolaires Officiels (Report Cards).
     */
    public function reportCards(Request $request, ReportCardService $reportCardService): JsonResponse
    {
        $user = $request->user();
        $activeYear = AcademicYear::getActive();
        $childrenList = [];
        $targetStudents = collect();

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

            $requestedId = $request->query('student_id') ? (int) $request->query('student_id') : null;
            $targetStudents = $requestedId
                ? $children->where('id', $requestedId)->values()
                : $children;
        } elseif ($user->student) {
            $targetStudents = collect([$user->student->load('enrollments.schoolClass.level.cycle')]);
        } elseif ($request->query('student_id')) {
            $st = Student::with('enrollments.schoolClass.level.cycle')->find((int) $request->query('student_id'));
            if ($st) {
                $targetStudents = collect([$st]);
            }
        }

        $cardsData = [];
        foreach ($targetStudents as $student) {
            $storedCards = ReportCard::with(['period', 'schoolClass.level.cycle'])
                ->where('student_id', $student->id)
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

        $query = Invoice::with(['student.enrollments.schoolClass.level.cycle', 'feeType', 'payments']);
        $childrenList = [];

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
            });
        } elseif ($user->student) {
            // Un élève ne doit JAMAIS voir les messages d'absence/retard (visibles au parent et à l'administration uniquement)
            $query->where('student_id', $user->student->id)
                ->where(function ($q) use ($user) {
                    $q->where('recipient_id', $user->id)
                        ->orWhereNull('recipient_id');
                })
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        } elseif ($user->teacher && ! $isAdmin) {
            // Un enseignant ne voit que ses messages directs et JAMAIS les alertes d'absence aux parents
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
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        }

        if ($request->filled('category')) {
            $query->where('category', strtoupper((string) $request->query('category')));
        }

        $messages = $query->with(['student.enrollments.schoolClass', 'guardian', 'sender'])->take(50)->get();
        $unreadCount = $messages->where('is_from_school', true)->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'children' => $childrenList,
            'unread_count' => $unreadCount,
            'messages' => $messages->map(function ($m) {
                $schoolClass = $m->student?->enrollments->last()?->schoolClass;

                return [
                    'id' => $m->id,
                    'category' => $m->category,
                    'subject' => $m->subject,
                    'body' => $m->body,
                    'is_from_school' => (bool) $m->is_from_school,
                    'is_automated' => (bool) $m->is_automated,
                    'is_broadcast' => (bool) $m->is_broadcast,
                    'is_read' => (bool) $m->is_read,
                    'student_id' => $m->student_id,
                    'student_name' => $m->student ? "{$m->student->first_name} {$m->student->last_name}" : null,
                    'class_name' => $schoolClass?->name ?? '',
                    'guardian_id' => $m->guardian_id,
                    'guardian_name' => $m->guardian ? "{$m->guardian->first_name} {$m->guardian->last_name}" : null,
                    'sender_name' => $m->sender?->name ?? ($m->is_from_school ? 'Administration CSP Les Rois du Sahel' : 'Parent d\'élève'),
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

        $isFromSchool = ! $user->guardian && ! $user->student;
        $guardianId = $user->guardian?->id ?? ($validated['guardian_id'] ?? null);
        $studentId = $validated['student_id'] ?? null;

        if ($user->guardian && ! $studentId) {
            $studentId = $user->guardian->students()->first()?->id;
        }
        if (! $guardianId && $studentId) {
            $student = Student::with('guardians')->find($studentId);
            $guardianId = $student?->guardians->first()?->id;
        }

        $targetGuardian = $guardianId ? Guardian::find($guardianId) : null;

        $msg = SchoolMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => $isFromSchool ? $targetGuardian?->user_id : null,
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
