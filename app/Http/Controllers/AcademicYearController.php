<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    /**
     * Display a listing of academic years.
     */
    public function index(): View
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();

        return view('academic_years.index', compact('academicYears'));
    }

    /**
     * Show the form for creating a new academic year.
     */
    public function create(): View
    {
        return view('academic_years.create');
    }

    /**
     * Store a newly created academic year in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:academic_years,name|max:125',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $year = AcademicYear::create([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'is_closed' => false,
        ]);

        if ($year->is_active) {
            $year->activate();
        }

        $year->generatePeriods();

        return redirect()->route('academic-years.show', $year)
            ->with('status', 'Année scolaire et ses périodes académiques créées avec succès.');
    }

    /**
     * Display the specified academic year.
     */
    public function show(AcademicYear $academicYear): View
    {
        $academicYear->load([
            'periods' => fn ($q) => $q->withCount(['evaluations', 'reportCards'])->orderBy('order'),
        ]);

        return view('academic_years.show', compact('academicYear'));
    }

    /**
     * Show the form for editing the specified academic year.
     */
    public function edit(AcademicYear $academicYear): View|RedirectResponse
    {
        if ($academicYear->is_closed) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible de modifier l'année scolaire {$academicYear->name} car elle est clôturée. Rouvrez-la d'abord si nécessaire.");
        }

        return view('academic_years.edit', compact('academicYear'));
    }

    /**
     * Update the specified academic year in storage.
     */
    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_closed) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible de modifier l'année scolaire {$academicYear->name} car elle est clôturée.");
        }

        $validated = $request->validate([
            'name' => 'required|string|max:125|unique:academic_years,name,'.$academicYear->id,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $minPeriodStart = $academicYear->periods()->min('start_date');
        $maxPeriodEnd = $academicYear->periods()->max('end_date');

        if ($minPeriodStart && $validated['start_date'] > substr((string) $minPeriodStart, 0, 10)) {
            return back()->withInput()->withErrors([
                'start_date' => 'La date de début ne peut pas être postérieure au début des périodes existantes ('.\Carbon\Carbon::parse($minPeriodStart)->format('d/m/Y').').',
            ]);
        }

        if ($maxPeriodEnd && $validated['end_date'] < substr((string) $maxPeriodEnd, 0, 10)) {
            return back()->withInput()->withErrors([
                'end_date' => 'La date de fin ne peut pas être antérieure à la fin des périodes existantes ('.\Carbon\Carbon::parse($maxPeriodEnd)->format('d/m/Y').').',
            ]);
        }

        $academicYear->update([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'description' => $validated['description'] ?? null,
        ]);

        if ($request->boolean('is_active')) {
            $academicYear->activate();
        }

        return redirect()->route('academic-years.index')
            ->with('status', "L'année scolaire {$academicYear->name} a été mise à jour.");
    }

    /**
     * Remove the specified academic year from storage.
     *
     * Seule une année inactive, sans inscription et dont la date de fin prévue
     * est dépassée peut être supprimée.
     */
    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_active) {
            return redirect()->route('academic-years.index')
                ->with('error', 'Impossible de supprimer l\'année scolaire active.');
        }

        if ($academicYear->is_closed) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible de supprimer l'année scolaire {$academicYear->name} car elle est clôturée (archive officielle).");
        }

        if (! $academicYear->hasEnded()) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible de supprimer l'année scolaire {$academicYear->name} : la date de fin prévue ({$academicYear->end_date->format('d/m/Y')}) n'est pas encore dépassée. Suppression possible à partir du {$academicYear->end_date->copy()->addDay()->format('d/m/Y')}.");
        }

        if (
            $academicYear->enrollments()->exists()
            || $academicYear->classes()->exists()
            || $academicYear->periods()->whereHas('evaluations')->exists()
            || $academicYear->periods()->whereHas('reportCards')->exists()
        ) {
            return redirect()->route('academic-years.index')
                ->with('error', 'Impossible de supprimer une année scolaire contenant des classes, inscriptions, évaluations ou bulletins.');
        }

        $academicYear->delete();

        return redirect()->route('academic-years.index')
            ->with('status', "L'année scolaire {$academicYear->name} a été supprimée.");
    }

    /**
     * Activate the specified academic year.
     */
    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_closed) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible d'activer l'année scolaire {$academicYear->name} car elle est clôturée. Rouvrez-la d'abord si nécessaire.");
        }

        $academicYear->activate();

        return redirect()->route('academic-years.index')
            ->with('status', "L'année scolaire {$academicYear->name} est désormais l'année active.");
    }

    /**
     * Toggle close status for academic year.
     *
     * Une année ne peut être clôturée qu'après sa date de fin prévue et uniquement
     * si elle n'est plus l'année active. Sa réouverture reste toujours possible.
     */
    public function toggleClose(AcademicYear $academicYear): RedirectResponse
    {
        if (! $academicYear->is_closed && $academicYear->is_active) {
            return redirect()->route('academic-years.index')
                ->with('error', 'Impossible de clôturer l\'année scolaire active. Activez d\'abord une autre année.');
        }

        if (! $academicYear->is_closed && ! $academicYear->hasEnded()) {
            return redirect()->route('academic-years.index')
                ->with('error', "Impossible de clôturer l'année scolaire {$academicYear->name} : la date de fin prévue ({$academicYear->end_date->format('d/m/Y')}) n'est pas encore dépassée. Clôture possible à partir du {$academicYear->end_date->copy()->addDay()->format('d/m/Y')}.");
        }

        $closingNow = ! $academicYear->is_closed;
        $academicYear->update(['is_closed' => $closingNow]);

        if ($closingNow) {
            $academicYear->periods()->where('is_closed', false)->update(['is_closed' => true]);
        }

        $statusMessage = $academicYear->is_closed ? 'clôturée (avec toutes ses périodes)' : 'réouverte';

        return redirect()->route('academic-years.index')
            ->with('status', "L'année scolaire {$academicYear->name} a été {$statusMessage}.");
    }

    /**
     * Switch the current user's session to view a specific academic year (history/archive mode).
     */
    public function switchView(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $year = AcademicYear::findOrFail($validated['academic_year_id']);
        $realActive = AcademicYear::getRealActive();

        if ($realActive && $year->id === $realActive->id) {
            $request->session()->forget('viewing_academic_year_id');
            AcademicYear::resetCache();

            return redirect()->back()
                ->with('status', "Retour sur l'année scolaire active : {$year->name}.");
        }

        $request->session()->put('viewing_academic_year_id', $year->id);
        AcademicYear::resetCache();

        return redirect()->back()
            ->with('status', "Mode Consultation Historique activé : Année {$year->name}.");
    }

    /**
     * Exit history/archive mode and return to the officially active academic year.
     */
    public function resetView(Request $request): RedirectResponse
    {
        $request->session()->forget('viewing_academic_year_id');
        AcademicYear::resetCache();

        $realActive = AcademicYear::getRealActive();
        $label = $realActive ? $realActive->name : 'active';

        return redirect()->back()
            ->with('status', "Retour sur l'année scolaire active ({$label}).");
    }
}
