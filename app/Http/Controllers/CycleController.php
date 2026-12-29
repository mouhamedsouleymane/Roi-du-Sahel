<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Level;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CycleController extends Controller
{
    /** @var array<string, string> */
    protected array $colorClasses = [
        'Violet' => 'bg-purple-600',
        'Jaune' => 'bg-amber-500',
        'Vert' => 'bg-green-600',
        'Bleu' => 'bg-blue-600',
        'Rouge' => 'bg-red-600',
    ];

    /**
     * Normalize time input to H:i (handles MySQL TIME values like "08:00:00").
     */
    private function normalizeTime(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed) === 1) {
            return substr($trimmed, 0, 5);
        }

        return $trimmed;
    }

    /**
     * Count active-year classes attached to this cycle.
     */
    private function countActiveYearClasses(Cycle $cycle, ?AcademicYear $activeYear): int
    {
        if (! $activeYear) {
            return 0;
        }

        return SchoolClass::where('academic_year_id', $activeYear->id)
            ->whereHas('level', fn ($q) => $q->where('cycle_id', $cycle->id))
            ->count();
    }

    /**
     * Display listing of cycles and levels (active academic year classes only).
     */
    public function index(): View
    {
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $cycles = Cycle::with([
            'levels' => fn ($q) => $q->withCount([
                'classes as active_classes_count' => fn ($cq) => $cq->where('academic_year_id', $activeYearId),
                'classes as total_classes_count',
            ]),
        ])
            ->get()
            ->sortBy(fn (Cycle $cycle) => [$cycle->pedagogicalOrder(), $cycle->id])
            ->values();

        return view('cycles.index', compact('cycles', 'activeYear'));
    }

    /**
     * Show the form for creating a new cycle.
     */
    public function create(): View
    {
        return view('cycles.create');
    }

    /**
     * Store a newly created cycle in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
            'start_time' => $this->normalizeTime($request->input('start_time')),
            'end_time' => $this->normalizeTime($request->input('end_time')),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:125',
            'code' => 'required|string|max:50|unique:cycles,code',
            'description' => 'nullable|string',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => [
                'nullable',
                'date_format:H:i',
                Rule::when($request->filled('start_time'), ['after:start_time']),
            ],
            'uniform_tshirt_color' => ['nullable', 'string', Rule::in(Cycle::ALLOWED_UNIFORM_COLORS)],
        ], [
            'start_time.date_format' => 'L\'heure de début doit être au format HH:MM.',
            'end_time.date_format' => 'L\'heure de fin doit être au format HH:MM.',
            'end_time.after' => 'L\'heure de fin doit être postérieure à l\'heure de début.',
            'uniform_tshirt_color.in' => 'La couleur de tenue sélectionnée n\'est pas valide.',
        ]);

        $validated['is_active'] = true;

        Cycle::create($validated);

        return redirect()->route('cycles.index')
            ->with('status', 'Le cycle a été créé avec succès.');
    }

    /**
     * Display the specified cycle (active academic year classes and enrollments only).
     */
    public function show(Cycle $cycle): View
    {
        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $cycle->load([
            'levels' => fn ($q) => $q
                ->withCount([
                    'classes as total_classes_count',
                    'coefficients as coefficients_count',
                    'teachers as teachers_count',
                    'feeStructures as fee_structures_count',
                ])
                ->with([
                    'classes' => fn ($cq) => $cq
                        ->where('academic_year_id', $activeYearId)
                        ->withCount([
                            'enrollments' => fn ($eq) => $eq
                                ->where('academic_year_id', $activeYearId)
                                ->whereIn('status', ['VALIDE', 'EN_ATTENTE']),
                        ]),
                ]),
        ]);

        return view('cycles.show', compact('cycle', 'activeYear'));
    }

    /**
     * Show the form for editing the specified cycle.
     */
    public function edit(Cycle $cycle): View
    {
        return view('cycles.edit', compact('cycle'));
    }

    /**
     * Update the specified cycle in storage.
     */
    public function update(Request $request, Cycle $cycle): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
            'start_time' => $this->normalizeTime($request->input('start_time')),
            'end_time' => $this->normalizeTime($request->input('end_time')),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:125',
            'code' => 'required|string|max:50|unique:cycles,code,'.$cycle->id,
            'description' => 'nullable|string',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => [
                'nullable',
                'date_format:H:i',
                Rule::when($request->filled('start_time'), ['after:start_time']),
            ],
            'uniform_tshirt_color' => ['nullable', 'string', Rule::in(Cycle::ALLOWED_UNIFORM_COLORS)],
            'is_active' => 'boolean',
        ], [
            'start_time.date_format' => 'L\'heure de début doit être au format HH:MM.',
            'end_time.date_format' => 'L\'heure de fin doit être au format HH:MM.',
            'end_time.after' => 'L\'heure de fin doit être postérieure à l\'heure de début.',
            'uniform_tshirt_color.in' => 'La couleur de tenue sélectionnée n\'est pas valide.',
        ]);

        $wantActive = $request->boolean('is_active');
        if ($cycle->is_active && ! $wantActive) {
            $activeYear = AcademicYear::getActive();
            $activeClassesCount = $this->countActiveYearClasses($cycle, $activeYear);
            if ($activeClassesCount > 0) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Impossible de désactiver le cycle {$cycle->name} : {$activeClassesCount} classe(s) sont actives pour l'année {$activeYear->name}.");
            }
        }

        $validated['is_active'] = $wantActive;

        $cycle->update($validated);

        return redirect()->route('cycles.index')
            ->with('status', 'Le cycle a été mis à jour avec succès.');
    }

    /**
     * Activate or deactivate the specified cycle.
     */
    public function toggleActive(Cycle $cycle): RedirectResponse
    {
        if ($cycle->is_active) {
            $activeYear = AcademicYear::getActive();
            $activeClassesCount = $this->countActiveYearClasses($cycle, $activeYear);
            if ($activeClassesCount > 0) {
                return redirect()->route('cycles.index')
                    ->with('error', "Impossible de désactiver le cycle {$cycle->name} : {$activeClassesCount} classe(s) sont actives pour l'année {$activeYear->name}.");
            }
        }

        $cycle->update(['is_active' => ! $cycle->is_active]);

        $status = $cycle->is_active ? 'activé' : 'désactivé';

        return redirect()->route('cycles.index')
            ->with('status', "Le cycle a été {$status} avec succès.");
    }

    /**
     * Remove the specified cycle from storage.
     */
    public function destroy(Cycle $cycle): RedirectResponse
    {
        if ($cycle->levels()->exists()) {
            return redirect()->route('cycles.index')
                ->with('error', "Impossible de supprimer le cycle {$cycle->name} : {$cycle->levels()->count()} niveau(x) y sont rattachés.");
        }

        $cycle->delete();

        return redirect()->route('cycles.index')
            ->with('status', 'Le cycle a été supprimé avec succès.');
    }

    // ==================== NIVEAUX ====================

    /**
     * Store a new level for the specified cycle.
     */
    public function storeLevel(Request $request, Cycle $cycle): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:125',
            'order_index' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
        ]);

        // Validation manuelle pour l'unicité composite
        if ($cycle->levels()->where('code', $validated['code'])->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Le code '{$validated['code']}' existe déjà pour ce cycle.")
                ->withInput();
        }

        if (empty($validated['order_index'])) {
            $validated['order_index'] = ((int) $cycle->levels()->max('order_index')) + 1;
        }

        $cycle->levels()->create($validated);

        return redirect()->route('cycles.show', $cycle)
            ->with('status', 'Le niveau a été ajouté avec succès.');
    }

    /**
     * Update the specified level.
     */
    public function updateLevel(Request $request, Cycle $cycle, Level $level): RedirectResponse
    {
        abort_if((int) $level->cycle_id !== (int) $cycle->id, 404);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:125',
            'order_index' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
        ]);

        // Validation manuelle pour l'unicité composite
        if ($cycle->levels()->where('code', $validated['code'])->where('id', '!=', $level->id)->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Le code '{$validated['code']}' existe déjà pour ce cycle.")
                ->withInput();
        }

        if (empty($validated['order_index'])) {
            $validated['order_index'] = $level->order_index;
        }

        $level->update($validated);

        return redirect()->route('cycles.show', $cycle)
            ->with('status', 'Le niveau a été mis à jour avec succès.');
    }

    /**
     * Remove the specified level.
     */
    public function destroyLevel(Cycle $cycle, Level $level): RedirectResponse
    {
        abort_if((int) $level->cycle_id !== (int) $cycle->id, 404);

        if ($level->classes()->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Impossible de supprimer le niveau {$level->name} : {$level->classes()->count()} classe(s) y sont rattachées.");
        }

        if ($level->coefficients()->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Impossible de supprimer le niveau {$level->name} : {$level->coefficients()->count()} coefficient(s) y sont associés.");
        }

        if ($level->teachers()->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Impossible de supprimer le niveau {$level->name} : {$level->teachers()->count()} enseignant(s) y sont rattachés.");
        }

        if ($level->feeStructures()->exists()) {
            return redirect()->route('cycles.show', $cycle)
                ->with('error', "Impossible de supprimer le niveau {$level->name} : {$level->feeStructures()->count()} grille(s) tarifaire(s) y sont associées.");
        }

        $level->delete();

        return redirect()->route('cycles.show', $cycle)
            ->with('status', 'Le niveau a été supprimé avec succès.');
    }
}
