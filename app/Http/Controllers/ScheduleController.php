<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Chronological day order for weekly sorting.
     *
     * @var array<string, int>
     */
    private const DAY_ORDER = [
        'LUNDI' => 1,
        'MARDI' => 2,
        'MERCREDI' => 3,
        'JEUDI' => 4,
        'VENDREDI' => 5,
        'SAMEDI' => 6,
        'DIMANCHE' => 7,
    ];

    /**
     * Retrieve the authenticated teacher when access must be scoped (non-administrator).
     */
    private function getRestrictedTeacher(): ?Teacher
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $adminRoles = ['Super Admin', 'Admin', 'Administrateur', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Fondatrice', 'Comptable'];
        if ($user->hasRole($adminRoles)) {
            return null;
        }

        return $user->teacher ?? ($user->hasRole('Enseignant') ? Teacher::where('user_id', $user->id)->first() : null);
    }

    /**
     * Abort when a non-administrative account (teacher, parent, student) attempts schedule mutations.
     */
    private function ensureCanManageSchedules(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        $adminRoles = ['Super Admin', 'Admin', 'Administrateur', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Fondatrice', 'Comptable'];
        if ($user->hasRole($adminRoles)) {
            return;
        }

        if ($this->getRestrictedTeacher() !== null || $user->guardian !== null || $user->hasRole('Parent') || $user->student !== null || $user->hasRole('Élève')) {
            abort(403, 'Accès réservé à l\'administration scolaire.');
        }
    }

    /**
     * Display weekly timetable for a class or teacher with intelligent conflict management.
     */
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $restrictedTeacher = $this->getRestrictedTeacher();
        $isRestrictedTeacher = $restrictedTeacher !== null;

        $defaultViewType = $isRestrictedTeacher ? 'teacher' : 'class';
        $viewType = $request->query('view_type', $defaultViewType); // 'class' or 'teacher'
        if (! in_array($viewType, ['class', 'teacher'], true)) {
            $viewType = $defaultViewType;
        }

        $assignedClassIds = collect();
        if ($isRestrictedTeacher) {
            $assignedClassIds = TeacherAssignment::where('academic_year_id', $activeYearId)
                ->where('teacher_id', $restrictedTeacher->id)
                ->pluck('class_id')
                ->merge(
                    Schedule::where('academic_year_id', $activeYearId)
                        ->where('teacher_id', $restrictedTeacher->id)
                        ->pluck('class_id')
                )
                ->filter()
                ->unique()
                ->values();
        }

        // Si aucun identifiant n'est spécifié, on reste à null pour afficher tous les emplois du temps par défaut
        $selectedClassId = $request->filled('class_id') ? (int) $request->query('class_id') : null;
        $selectedTeacherId = $request->filled('teacher_id') ? (int) $request->query('teacher_id') : null;

        if ($isRestrictedTeacher) {
            if ($viewType === 'teacher') {
                $selectedTeacherId = $restrictedTeacher->id;
            }
            if ($viewType === 'class' && $selectedClassId && ! $assignedClassIds->contains($selectedClassId)) {
                abort(403, 'Accès non autorisé. Cette classe ne vous est pas affectée.');
            }
        }

        $loadAllClassSchedules = $viewType === 'class' && ! $selectedClassId;
        $loadAllTeacherSchedules = $viewType === 'teacher' && ! $selectedTeacherId;

        $classesQuery = SchoolClass::with(['level.cycle'])
            ->withCount(['schedules' => fn ($q) => $q->where('academic_year_id', $activeYearId)])
            ->where('academic_year_id', $activeYearId);

        if ($loadAllClassSchedules || ($viewType === 'class' && $selectedClassId)) {
            $classesQuery->with(['schedules' => function ($q) use ($activeYearId, $selectedClassId) {
                $q->where('academic_year_id', $activeYearId)
                    ->when($selectedClassId, fn ($sq) => $sq->where('class_id', $selectedClassId))
                    ->with(['subject', 'teacher.user'])
                    ->orderBy('start_time');
            }]);
        }

        if ($isRestrictedTeacher) {
            $classesQuery->whereIn('id', $assignedClassIds);
        }

        $classes = $classesQuery->get()
            ->sortBy(fn (SchoolClass $c) => [
                $c->level?->cycle?->pedagogicalOrder() ?? 99,
                $c->level?->order_index ?? 999,
                $c->name,
            ])
            ->values();

        $teachersQuery = Teacher::with(['user', 'cycle'])
            ->withCount(['schedules' => fn ($q) => $q->where('academic_year_id', $activeYearId)])
            ->where('status', 'ACTIF');

        if ($loadAllTeacherSchedules || ($viewType === 'teacher' && $selectedTeacherId)) {
            $teachersQuery->with(['schedules' => function ($q) use ($activeYearId, $selectedTeacherId) {
                $q->where('academic_year_id', $activeYearId)
                    ->when($selectedTeacherId, fn ($sq) => $sq->where('teacher_id', $selectedTeacherId))
                    ->with(['subject', 'schoolClass.level.cycle'])
                    ->orderBy('start_time');
            }]);
        }

        if ($isRestrictedTeacher) {
            $teachersQuery->where('id', $restrictedTeacher->id);
        }

        $teachers = $teachersQuery->get();

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;
        $selectedTeacher = $selectedTeacherId ? $teachers->firstWhere('id', $selectedTeacherId) : null;

        // Affectations officielles pour la classe sélectionnée (liaison intelligente)
        $classAssignments = $selectedClassId
            ? TeacherAssignment::with(['subject', 'teacher.user'])
                ->where('academic_year_id', $activeYearId)
                ->where('class_id', $selectedClassId)
                ->get()
            : collect();

        // Récupération des créneaux selon le mode de vue
        if ($viewType === 'teacher') {
            if ($selectedTeacherId) {
                $schedules = Schedule::with(['subject', 'schoolClass.level.cycle', 'teacher.user'])
                    ->where('academic_year_id', $activeYearId)
                    ->where('teacher_id', $selectedTeacherId)
                    ->orderBy('start_time')
                    ->get()
                    ->groupBy('day_of_week');
            } else {
                $schedules = Schedule::with(['subject', 'schoolClass.level.cycle', 'teacher.user'])
                    ->where('academic_year_id', $activeYearId)
                    ->orderBy('start_time')
                    ->get()
                    ->groupBy('teacher_id');
            }
        } else {
            if ($selectedClassId) {
                $schedules = Schedule::with(['subject', 'teacher.user', 'schoolClass.level.cycle'])
                    ->where('academic_year_id', $activeYearId)
                    ->where('class_id', $selectedClassId)
                    ->orderBy('start_time')
                    ->get()
                    ->groupBy('day_of_week');
            } else {
                $schedulesQuery = Schedule::with(['subject', 'teacher.user', 'schoolClass.level.cycle'])
                    ->where('academic_year_id', $activeYearId)
                    ->orderBy('start_time');

                if ($isRestrictedTeacher) {
                    $schedulesQuery->whereIn('class_id', $assignedClassIds);
                }

                $schedules = $schedulesQuery->get()->groupBy('class_id');
            }
        }

        // Statistiques globales de l'emploi du temps
        $totalSlotsCount = $isRestrictedTeacher
            ? Schedule::where('academic_year_id', $activeYearId)->where('teacher_id', $restrictedTeacher->id)->count()
            : Schedule::where('academic_year_id', $activeYearId)->count();
        $classSlotsCount = $selectedClass ? $selectedClass->schedules->count() : $totalSlotsCount;

        return view('schedules.index', compact(
            'schedules',
            'classes',
            'teachers',
            'subjects',
            'classAssignments',
            'selectedClassId',
            'selectedTeacherId',
            'selectedClass',
            'selectedTeacher',
            'viewType',
            'activeYear',
            'totalSlotsCount',
            'classSlotsCount',
            'isRestrictedTeacher'
        ));
    }

    /**
     * Show the form for creating a new timetable slot (strictly scoped to a class from classes.show).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $requestedClassId = (int) $request->query('class_id', 0);
        $selectedClass = $requestedClassId > 0
            ? SchoolClass::with(['level.cycle', 'level.coefficients.subject', 'mainTeacher.teacher'])
                ->where('academic_year_id', $activeYearId)
                ->find($requestedClassId)
            : null;

        if (! $selectedClass) {
            return redirect()->route('classes.index')
                ->with('error', 'Veuillez ouvrir la fiche d\'une classe pour ajouter un créneau.');
        }

        $selectedClassId = $selectedClass->id;

        $classAssignments = TeacherAssignment::with(['subject', 'teacher.user'])
            ->where('academic_year_id', $activeYearId)
            ->where('class_id', $selectedClassId)
            ->get();

        // Pré-remplir avec les matières configurées sur le niveau de cette classe (+ celles déjà affectées)
        $levelCoefficients = $selectedClass->level?->coefficients ?? collect();
        $coefficientsBySubject = $levelCoefficients->keyBy('subject_id');

        $levelSubjectIds = $levelCoefficients->pluck('subject_id')
            ->merge($classAssignments->pluck('subject_id'))
            ->filter()
            ->unique()
            ->values();

        $hasLevelSubjects = $levelSubjectIds->isNotEmpty();

        $subjects = $hasLevelSubjects
            ? Subject::whereIn('id', $levelSubjectIds)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : Subject::where('is_active', true)
                ->orderBy('name')
                ->get();

        // Filtrer les enseignants actifs selon le cycle de la classe (+ enseignants déjà affectés à cette classe)
        $assignedTeacherIds = $classAssignments->pluck('teacher_id')->filter()->unique()->all();
        $classCycle = $selectedClass->level?->cycle;

        $teachers = Teacher::with(['user', 'cycle'])
            ->where('status', 'ACTIF')
            ->get()
            ->filter(function (Teacher $teacher) use ($classCycle, $assignedTeacherIds): bool {
                if (in_array($teacher->id, $assignedTeacherIds, true)) {
                    return true;
                }
                if (! $classCycle) {
                    return true;
                }
                if ($classCycle->isMaternelle()) {
                    return (bool) $teacher->cycle?->isMaternelle();
                }
                if ($classCycle->isPrimaire()) {
                    return (bool) $teacher->cycle?->isPrimaire();
                }
                if ($classCycle->isCollege() || $classCycle->isLycee()) {
                    return ! $teacher->cycle || $teacher->cycle->isCollege() || $teacher->cycle->isLycee();
                }

                return true;
            })
            ->sortBy(fn (Teacher $t) => $t->user?->name ?? '')
            ->values();

        $allowedDays = ['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI'];
        $requestedDay = strtoupper(trim((string) $request->query('day', '')));
        $selectedDay = in_array($requestedDay, $allowedDays, true) ? $requestedDay : 'LUNDI';

        $requestedStart = substr(trim((string) $request->query('start_time', '')), 0, 5);
        $requestedEnd = substr(trim((string) $request->query('end_time', '')), 0, 5);
        $selectedStartTime = preg_match('/^\d{2}:\d{2}$/', $requestedStart) ? $requestedStart : '08:00';
        $selectedEndTime = preg_match('/^\d{2}:\d{2}$/', $requestedEnd) ? $requestedEnd : '09:00';

        $selectedSecondaryPeriod = '1';
        if ($selectedClass->isSecondary()) {
            foreach (Schedule::SECONDARY_PERIODS as $num => $period) {
                if ($period['start'] === $selectedStartTime && $period['end'] === $selectedEndTime) {
                    $selectedSecondaryPeriod = (string) $num;
                    break;
                }
            }
        }

        $isPrefilledSlot = in_array($requestedDay, $allowedDays, true)
            && preg_match('/^\d{2}:\d{2}$/', (string) $requestedStart) === 1
            && preg_match('/^\d{2}:\d{2}$/', (string) $requestedEnd) === 1;

        $defaultTeacherId = $selectedClass->mainTeacher?->teacher?->id;

        return view('schedules.create', compact(
            'teachers',
            'subjects',
            'coefficientsBySubject',
            'hasLevelSubjects',
            'classAssignments',
            'selectedClassId',
            'selectedClass',
            'selectedDay',
            'selectedStartTime',
            'selectedEndTime',
            'selectedSecondaryPeriod',
            'isPrefilledSlot',
            'defaultTeacherId',
            'activeYear'
        ));
    }

    /**
     * Store a new timetable slot with collision check.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $activeYear = AcademicYear::getActive();
        if (! $activeYear) {
            return redirect()->back()->withErrors(['error' => 'Aucune année scolaire active.']);
        }

        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',
            'day_of_week' => 'required|in:LUNDI,MARDI,MERCREDI,JEUDI,VENDREDI,SAMEDI',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room_number' => 'nullable|string|max:50',
        ]);

        // Vérification de la règle d'unicité de l'enseignant par matière et par classe
        $teacherConflict = $this->checkSingleTeacherPerSubjectConflict(
            $activeYear->id,
            (int) $validated['class_id'],
            (int) $validated['subject_id'],
            (int) $validated['teacher_id']
        );

        if ($teacherConflict) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['conflict' => $teacherConflict]);
        }

        // Vérification intelligente des conflits horaires
        $conflict = $this->checkScheduleConflict(
            $activeYear->id,
            (int) $validated['class_id'],
            (int) $validated['teacher_id'],
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time'],
            $validated['room_number'] ?? null
        );

        if ($conflict) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['conflict' => $conflict]);
        }

        Schedule::create([
            'academic_year_id' => $activeYear->id,
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'],
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'room_number' => $validated['room_number'] ?? null,
        ]);

        return redirect()->route('classes.show', $validated['class_id'])
            ->with('status', 'Le créneau de cours a été programmé avec succès.');
    }

    /**
     * Display the specified schedule slot.
     */
    public function show(Schedule $schedule): View
    {
        $restrictedTeacher = $this->getRestrictedTeacher();
        $isRestrictedTeacher = $restrictedTeacher !== null;

        if ($isRestrictedTeacher) {
            $isAssignedClass = TeacherAssignment::where('academic_year_id', $schedule->academic_year_id)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $schedule->class_id)
                ->exists();

            if ((int) $schedule->teacher_id !== (int) $restrictedTeacher->id && ! $isAssignedClass) {
                abort(403, 'Accès non autorisé à ce créneau.');
            }
        }

        $schedule->load(['subject', 'teacher.user', 'schoolClass.level.cycle', 'academicYear']);

        $sortChronologically = fn ($slots) => $slots->sortBy(
            fn ($s) => (self::DAY_ORDER[strtoupper(trim((string) $s->day_of_week))] ?? 9).'-'.$s->start_time
        )->values();

        // Calcul du volume horaire hebdomadaire de cette matière pour cette classe
        $subjectWeeklySlots = $sortChronologically(
            Schedule::where('academic_year_id', $schedule->academic_year_id)
                ->where('class_id', $schedule->class_id)
                ->where('subject_id', $schedule->subject_id)
                ->orderBy('start_time')
                ->get()
        );

        // Créneaux de cet enseignant dans la semaine
        $teacherWeeklySlots = $sortChronologically(
            Schedule::with(['schoolClass'])
                ->where('academic_year_id', $schedule->academic_year_id)
                ->where('teacher_id', $schedule->teacher_id)
                ->orderBy('start_time')
                ->get()
        );

        return view('schedules.show', compact('schedule', 'subjectWeeklySlots', 'teacherWeeklySlots', 'isRestrictedTeacher'));
    }

    /**
     * Show the form for editing the specified schedule slot.
     */
    public function edit(Schedule $schedule): View
    {
        $this->ensureCanManageSchedules();

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $classes = SchoolClass::with('level.cycle')->where('academic_year_id', $activeYearId)->get();
        $teachers = Teacher::with('user')->where('status', 'ACTIF')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        $classAssignments = TeacherAssignment::with(['subject', 'teacher.user'])
            ->where('academic_year_id', $activeYearId)
            ->where('class_id', $schedule->class_id)
            ->get();

        return view('schedules.edit', compact('schedule', 'classes', 'teachers', 'subjects', 'classAssignments'));
    }

    /**
     * Update the specified schedule slot in storage with collision check.
     */
    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',
            'day_of_week' => 'required|in:LUNDI,MARDI,MERCREDI,JEUDI,VENDREDI,SAMEDI',
            'start_time' => 'required',
            'end_time' => 'required',
            'room_number' => 'nullable|string|max:50',
        ]);

        // Vérification de la règle d'unicité de l'enseignant par matière et par classe
        $teacherConflict = $this->checkSingleTeacherPerSubjectConflict(
            $schedule->academic_year_id,
            (int) $validated['class_id'],
            (int) $validated['subject_id'],
            (int) $validated['teacher_id'],
            $schedule->id
        );

        if ($teacherConflict) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['conflict' => $teacherConflict]);
        }

        // Vérification des conflits en excluant le créneau actuel
        $conflict = $this->checkScheduleConflict(
            $schedule->academic_year_id,
            (int) $validated['class_id'],
            (int) $validated['teacher_id'],
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time'],
            $validated['room_number'] ?? null,
            $schedule->id
        );

        if ($conflict) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['conflict' => $conflict]);
        }

        $schedule->update($validated);

        return redirect()->route('schedules.index', [
            'class_id' => $validated['class_id'],
            'view_type' => 'class',
        ])->with('status', 'Le créneau horaire a été mis à jour avec succès.');
    }

    /**
     * Duplicate a schedule slot to another day or slot dynamically.
     */
    public function duplicate(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $targetDay = $request->input('target_day', $schedule->day_of_week);
        $startTime = $request->input('start_time', substr($schedule->start_time, 0, 5));
        $endTime = $request->input('end_time', substr($schedule->end_time, 0, 5));

        $conflict = $this->checkScheduleConflict(
            $schedule->academic_year_id,
            $schedule->class_id,
            $schedule->teacher_id,
            $targetDay,
            $startTime,
            $endTime,
            $schedule->room_number
        );

        if ($conflict) {
            return redirect()->back()->withErrors(['conflict' => "Impossible de dupliquer : {$conflict}"]);
        }

        Schedule::create([
            'academic_year_id' => $schedule->academic_year_id,
            'class_id' => $schedule->class_id,
            'subject_id' => $schedule->subject_id,
            'teacher_id' => $schedule->teacher_id,
            'day_of_week' => $targetDay,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room_number' => $schedule->room_number,
        ]);

        return redirect()->route('schedules.index', [
            'class_id' => $schedule->class_id,
            'view_type' => 'class',
        ])->with('status', "Le créneau de {$schedule->subject?->name} a été dupliqué avec succès pour le {$targetDay}.");
    }

    /**
     * Clear all schedules for a selected class.
     */
    public function clearClass(Request $request): RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $request->validate([
            'class_id' => 'required|exists:classes,id',
        ]);

        $activeYear = AcademicYear::getActive();
        $classId = (int) $request->input('class_id');

        $deletedCount = Schedule::where('academic_year_id', $activeYear?->id ?? 0)
            ->where('class_id', $classId)
            ->delete();

        return redirect()->route('schedules.index', [
            'class_id' => $classId,
            'view_type' => 'class',
        ])->with('status', "L'emploi du temps a été réinitialisé ({$deletedCount} créneau(x) supprimé(s)).");
    }

    /**
     * Export the weekly timetable of a class as a PDF file.
     */
    public function exportPdf(SchoolClass $schoolClass): Response
    {
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        if ($restrictedTeacher = $this->getRestrictedTeacher()) {
            $isAssignedClass = TeacherAssignment::where('academic_year_id', $activeYearId)
                ->where('teacher_id', $restrictedTeacher->id)
                ->where('class_id', $schoolClass->id)
                ->exists()
                || Schedule::where('academic_year_id', $activeYearId)
                    ->where('teacher_id', $restrictedTeacher->id)
                    ->where('class_id', $schoolClass->id)
                    ->exists();

            if (! $isAssignedClass) {
                abort(403, 'Accès non autorisé à cette classe.');
            }
        }

        $schoolName = SchoolSetting::get('school_name', 'Établissement Scolaire');
        $schoolAddress = SchoolSetting::get('school_address', '');

        $schoolClass->load(['level.cycle']);

        $schedules = Schedule::with(['subject', 'teacher.user'])
            ->where('academic_year_id', $activeYearId)
            ->where('class_id', $schoolClass->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $pdf = Pdf::loadView('schedules.pdf', compact(
            'schoolClass',
            'schedules',
            'activeYear',
            'schoolName',
            'schoolAddress'
        ))->setPaper('a4', 'portrait');

        $filename = 'emploi-du-temps-'.str($schoolClass->name)->slug().'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Remove the specified schedule slot from storage.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        $this->ensureCanManageSchedules();

        $classId = $schedule->class_id;
        Schedule::destroy($schedule->id);

        return redirect()->route('schedules.index', ['class_id' => $classId])
            ->with('status', 'Le créneau horaire a été supprimé.');
    }

    /**
     * Intelligent collision detector across Class, Teacher and Room.
     */
    private function checkScheduleConflict(
        int $academicYearId,
        int $classId,
        int $teacherId,
        string $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $roomNumber = null,
        ?int $excludeId = null
    ): ?string {
        // 1. Conflit Classe (la classe a-t-elle déjà cours sur ce créneau ?)
        $classConflict = Schedule::with(['subject', 'teacher.user'])
            ->where('academic_year_id', $academicYearId)
            ->where('class_id', $classId)
            ->where('day_of_week', $dayOfWeek)
            ->where(function ($q) use ($startTime, $endTime) {
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            })
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->first();

        if ($classConflict) {
            $start = substr($classConflict->start_time, 0, 5);
            $end = substr($classConflict->end_time, 0, 5);

            return "Collision de classe : cette classe a déjà un cours de {$classConflict->subject?->name} avec {$classConflict->teacher?->user?->name} programmé de {$start} à {$end} le {$dayOfWeek}.";
        }

        // 2. Conflit Enseignant (l'enseignant est-il déjà pris dans une autre classe ?)
        $teacherConflict = Schedule::with(['schoolClass', 'subject', 'teacher.user'])
            ->where('academic_year_id', $academicYearId)
            ->where('teacher_id', $teacherId)
            ->where('day_of_week', $dayOfWeek)
            ->where(function ($q) use ($startTime, $endTime) {
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            })
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->first();

        if ($teacherConflict) {
            $start = substr($teacherConflict->start_time, 0, 5);
            $end = substr($teacherConflict->end_time, 0, 5);
            $teacherName = $teacherConflict->teacher?->user?->name ?? 'L\'enseignant';

            return "Collision enseignant : {$teacherName} donne déjà un cours de {$teacherConflict->subject?->name} à la classe {$teacherConflict->schoolClass?->name} de {$start} à {$end} le {$dayOfWeek}.";
        }

        // 3. Conflit de Salle physique (si renseignée)
        if (! empty(trim((string) $roomNumber))) {
            $roomConflict = Schedule::with(['schoolClass', 'subject', 'teacher.user'])
                ->where('academic_year_id', $academicYearId)
                ->where('room_number', trim((string) $roomNumber))
                ->where('day_of_week', $dayOfWeek)
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                        ->where('end_time', '>', $startTime);
                })
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->first();

            if ($roomConflict) {
                $start = substr($roomConflict->start_time, 0, 5);
                $end = substr($roomConflict->end_time, 0, 5);

                return "Collision de salle : La salle '{$roomNumber}' est déjà occupée par la classe {$roomConflict->schoolClass?->name} ({$roomConflict->subject?->name}) de {$start} à {$end} le {$dayOfWeek}.";
            }
        }

        return null;
    }

    /**
     * Ensure single-teacher-per-subject-per-class rule.
     * Deux enseignants ne peuvent pas enseigner la même matière pour la même classe.
     */
    private function checkSingleTeacherPerSubjectConflict(
        int $academicYearId,
        int $classId,
        int $subjectId,
        int $teacherId,
        ?int $excludeScheduleId = null
    ): ?string {
        // 1. Vérifier par rapport à l'affectation officielle (TeacherAssignment)
        $officialAssignment = TeacherAssignment::where('academic_year_id', $academicYearId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->with(['teacher.user', 'subject', 'schoolClass'])
            ->first();

        if ($officialAssignment && (int) $officialAssignment->teacher_id !== $teacherId) {
            $officialTeacher = $officialAssignment->teacher?->user?->name ?? 'un autre enseignant';
            $subj = $officialAssignment->subject?->name ?? 'cette matière';
            $cls = $officialAssignment->schoolClass?->name ?? 'cette classe';

            return "Conflit d'attribution : Pour la classe {$cls}, la matière {$subj} est officiellement attribuée à {$officialTeacher}. Deux enseignants ne peuvent pas enseigner la même matière pour la même classe.";
        }

        // 2. Vérifier par rapport aux créneaux déjà existants dans l'emploi du temps
        $existingSlot = Schedule::where('academic_year_id', $academicYearId)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('teacher_id', '!=', $teacherId)
            ->when($excludeScheduleId, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
            ->with(['teacher.user', 'subject', 'schoolClass'])
            ->first();

        if ($existingSlot) {
            $otherTeacher = $existingSlot->teacher?->user?->name ?? 'un autre enseignant';
            $subj = $existingSlot->subject?->name ?? 'cette matière';
            $cls = $existingSlot->schoolClass?->name ?? 'cette classe';

            return "Incohérence pédagogique : {$otherTeacher} donne déjà les cours de {$subj} pour la classe {$cls}. Deux enseignants différents ne peuvent pas enseigner la même matière pour la même classe.";
        }

        return null;
    }
}
