<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    /**
     * Display a listing of classes.
     */
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::getActive();
        $selectedYearId = $activeYear?->id ?? 0;

        $levels = Level::with('cycle')->orderBy('order_index')->get();
        $teachers = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Enseignant', 'Super Admin', 'Directeur', 'Censeur']))->get();

        $classes = SchoolClass::with(['level.cycle', 'academicYear', 'mainTeacher'])
            ->withCount([
                'enrollments' => fn ($q) => $q->where('academic_year_id', $selectedYearId)
                    ->whereIn('status', ['EN_ATTENTE', 'VALIDE']),
                'enrollments as boys_count' => fn ($q) => $q->where('academic_year_id', $selectedYearId)
                    ->whereIn('status', ['EN_ATTENTE', 'VALIDE'])
                    ->whereHas('student', fn ($sq) => $sq->where('gender', 'M')),
                'enrollments as girls_count' => fn ($q) => $q->where('academic_year_id', $selectedYearId)
                    ->whereIn('status', ['EN_ATTENTE', 'VALIDE'])
                    ->whereHas('student', fn ($sq) => $sq->where('gender', 'F')),
                'enrollments as all_enrollments_count',
            ])
            ->where('academic_year_id', $selectedYearId)
            ->get()
            ->sortBy(fn (SchoolClass $c) => [
                $c->level?->cycle?->pedagogicalOrder() ?? 99,
                $c->level?->order_index ?? 999,
                $c->name,
            ])
            ->values()
            ->groupBy('level.cycle.name');

        return view('classes.index', compact('classes', 'activeYear', 'levels', 'teachers', 'selectedYearId'));
    }

    /**
     * Build shared form data (levels grouped by cycle, teachers with cycle & titulaire status, existing classes)
     * for class creation and editing.
     *
     * @return array{
     *     levels: \Illuminate\Support\Collection<int, Level>,
     *     levelsByCycle: \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, Level>>,
     *     teachers: \Illuminate\Support\Collection<int, array<string, mixed>>,
     *     existingClassesByLevel: array<int, list<string>>
     * }
     */
    private function buildFormData(?AcademicYear $activeYear, ?SchoolClass $editingClass = null): array
    {
        $activeYearId = $activeYear?->id ?? 0;

        $levels = Level::with('cycle')
            ->where(function ($q) use ($editingClass) {
                $q->whereHas('cycle', fn ($cq) => $cq->where('is_active', true));
                if ($editingClass) {
                    $q->orWhere('id', $editingClass->level_id);
                }
            })
            ->orderBy('order_index')
            ->get()
            ->sortBy(fn (Level $l) => [$l->cycle?->pedagogicalOrder() ?? 99, $l->order_index, $l->id])
            ->values();

        $levelsByCycle = $levels->groupBy(fn (Level $l) => $l->cycle?->name ?? 'Autre');

        // Enseignants déjà titulaires d'une classe sur l'année active (hors classe en cours d'édition)
        $occupiedByTeacher = SchoolClass::where('academic_year_id', $activeYearId)
            ->whereNotNull('main_teacher_id')
            ->when($editingClass, fn ($q) => $q->where('id', '!=', $editingClass->id))
            ->pluck('name', 'main_teacher_id');

        $teachers = User::where(function ($q) use ($editingClass) {
            $q->whereHas('teacher', fn ($tq) => $tq->where('status', 'ACTIF'));
            if ($editingClass && $editingClass->main_teacher_id) {
                $q->orWhere('id', $editingClass->main_teacher_id);
            }
        })
            ->with(['teacher.cycle', 'teacher.cycles'])
            ->orderBy('name')
            ->get()
            ->map(function (User $u) use ($occupiedByTeacher): array {
                $teacherProfile = $u->teacher;
                $cycle = $teacherProfile?->cycle;
                $isRestricted = (bool) $teacherProfile?->isRestrictedToOneClass();
                $occupiedClass = $isRestricted ? $occupiedByTeacher->get($u->id) : null;

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'cycle_code' => strtoupper((string) ($cycle?->code ?? '')),
                    'cycle_name' => $cycle?->name ?? 'Secondaire',
                    'is_maternelle' => (bool) $cycle?->isMaternelle(),
                    'is_primaire' => (bool) $cycle?->isPrimaire(),
                    'is_secondary' => $cycle ? ($cycle->isCollege() || $cycle->isLycee()) : false,
                    'is_polyvalent' => (bool) $teacherProfile?->is_polyvalent,
                    'is_restricted_to_one_class' => $isRestricted,
                    'occupied_class_name' => $occupiedClass,
                    'speciality' => $teacherProfile?->speciality ?? 'Enseignant',
                ];
            })
            ->values();

        $existingClassesByLevel = SchoolClass::where('academic_year_id', $activeYearId)
            ->when($editingClass, fn ($q) => $q->where('id', '!=', $editingClass->id))
            ->orderBy('name')
            ->get(['level_id', 'name'])
            ->groupBy('level_id')
            ->map(fn ($items) => $items->pluck('name')->values()->all())
            ->all();

        return compact('levels', 'levelsByCycle', 'teachers', 'existingClassesByLevel');
    }

    /**
     * Show the form for creating a new class.
     */
    public function create(Request $request): View
    {
        $activeYear = AcademicYear::getActive();
        $selectedYearId = $activeYear?->id;
        $selectedLevelId = $request->query('level_id');

        $formData = $this->buildFormData($activeYear);

        return view('classes.create', array_merge($formData, compact('activeYear', 'selectedYearId', 'selectedLevelId')));
    }

    /**
     * Store a newly created class in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $activeYear = AcademicYear::getActive();
        if (! $activeYear) {
            return redirect()->route('classes.index')->with('error', 'Aucune année scolaire active.');
        }

        $request->merge(['academic_year_id' => $activeYear->id]);

        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'level_id' => 'required|exists:levels,id',
            'name' => [
                'required', 'string', 'max:125',
                Rule::unique('classes')->where(fn ($q) => $q
                    ->where('academic_year_id', $activeYear->id)
                    ->where('level_id', $request->level_id)
                ),
            ],
            'capacity' => 'required|integer|min:1|max:100',
            'room_number' => 'nullable|string|max:50',
            'main_teacher_id' => 'nullable|exists:users,id',
        ]);

        if (! empty($validated['main_teacher_id'])) {
            $mainTeacher = Teacher::with('cycle')->where('user_id', $validated['main_teacher_id'])->first();
            if ($mainTeacher && $mainTeacher->isRestrictedToOneClass()) {
                $otherClass = SchoolClass::where('academic_year_id', $validated['academic_year_id'])
                    ->where('main_teacher_id', $validated['main_teacher_id'])
                    ->first();

                if ($otherClass) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'main_teacher_id' => "Cet enseignant de cycle {$mainTeacher->cycle?->name} est déjà titulaire de la classe {$otherClass->name} pour cette année scolaire.",
                        ]);
                }
            }
        }

        SchoolClass::create($validated);

        return redirect()->route('classes.index')
            ->with('status', 'La classe a été créée avec succès.');
    }

    /**
     * Display the specified class.
     */
    public function show(SchoolClass $schoolClass): View
    {
        $activeYear = AcademicYear::getActive();
        if ($activeYear && (int) $schoolClass->academic_year_id !== (int) $activeYear->id) {
            abort(404);
        }

        $schoolClass->load([
            'level.cycle',
            'academicYear',
            'mainTeacher',
            'enrollments' => fn ($q) => $q->where('enrollments.academic_year_id', $schoolClass->academic_year_id)
                ->join('students', 'enrollments.student_id', '=', 'students.id')
                ->orderBy('students.last_name')
                ->orderBy('students.first_name')
                ->select('enrollments.*')
                ->with('student'),
            'assignments' => fn ($q) => $q->where('academic_year_id', $schoolClass->academic_year_id)
                ->with(['teacher.user', 'subject']),
        ]);

        return view('classes.show', compact('schoolClass'));
    }

    /**
     * Show the form for editing the specified class.
     */
    public function edit(SchoolClass $schoolClass): View
    {
        $activeYear = AcademicYear::getActive();
        if ($activeYear && (int) $schoolClass->academic_year_id !== (int) $activeYear->id) {
            abort(404);
        }

        $formData = $this->buildFormData($activeYear, $schoolClass);

        return view('classes.edit', array_merge($formData, compact('schoolClass', 'activeYear')));
    }

    /**
     * Update the specified class in storage.
     */
    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $activeYear = AcademicYear::getActive();
        if ($activeYear && (int) $schoolClass->academic_year_id !== (int) $activeYear->id) {
            abort(404);
        }

        $validated = $request->validate([
            'level_id' => 'required|exists:levels,id',
            'name' => [
                'required', 'string', 'max:125',
                Rule::unique('classes')->where(fn ($q) => $q
                    ->where('academic_year_id', $schoolClass->academic_year_id)
                    ->where('level_id', $request->level_id)
                )->ignore($schoolClass->id),
            ],
            'capacity' => 'required|integer|min:1|max:100',
            'room_number' => 'nullable|string|max:50',
            'main_teacher_id' => 'nullable|exists:users,id',
        ]);

        if (! empty($validated['main_teacher_id'])) {
            $mainTeacher = Teacher::with('cycle')->where('user_id', $validated['main_teacher_id'])->first();
            if ($mainTeacher && $mainTeacher->isRestrictedToOneClass()) {
                $otherClass = SchoolClass::where('academic_year_id', $schoolClass->academic_year_id)
                    ->where('main_teacher_id', $validated['main_teacher_id'])
                    ->where('id', '!=', $schoolClass->id)
                    ->first();

                if ($otherClass) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'main_teacher_id' => "Cet enseignant de cycle {$mainTeacher->cycle?->name} est déjà titulaire de la classe {$otherClass->name} pour cette année scolaire.",
                        ]);
                }
            }
        }

        $schoolClass->update($validated);

        return redirect()->route('classes.index')
            ->with('status', 'La classe a été mise à jour avec succès.');
    }

    /**
     * Remove the specified class from storage.
     */
    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $activeYear = AcademicYear::getActive();
        if ($activeYear && (int) $schoolClass->academic_year_id !== (int) $activeYear->id) {
            abort(404);
        }

        if ($schoolClass->enrollments()->exists()) {
            return redirect()->route('classes.index')
                ->with('error', "Impossible de supprimer la classe {$schoolClass->name} : {$schoolClass->enrollments()->count()} inscription(s) y sont rattachées.");
        }

        $schoolClass->delete();

        return redirect()->route('classes.index')
            ->with('status', 'La classe a été supprimée.');
    }
}
