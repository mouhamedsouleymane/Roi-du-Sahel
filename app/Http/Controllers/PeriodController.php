<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeriodController extends Controller
{
    public function store(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_closed) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', 'Impossible d\'ajouter une période à une année scolaire clôturée.');
        }

        $maxOrder = $request->input('type') === 'SEMESTRE' ? 2 : 3;

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'type' => 'required|in:TRIMESTRE,SEMESTRE',
            'order' => "required|integer|min:1|max:{$maxOrder}",
            'start_date' => [
                'required',
                'date',
                'after_or_equal:'.$academicYear->start_date->toDateString(),
            ],
            'end_date' => [
                'required',
                'date',
                'after:start_date',
                'before_or_equal:'.$academicYear->end_date->toDateString(),
            ],
        ]);

        $currentCount = $academicYear->periods()->where('type', $validated['type'])->count();
        if ($currentCount >= $maxOrder) {
            $label = $validated['type'] === 'SEMESTRE' ? 'semestres (2/2)' : 'trimestres (3/3)';

            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Le quota maximal de {$label} est déjà atteint pour cette année scolaire.");
        }

        $exists = $academicYear->periods()
            ->where('type', $validated['type'])
            ->where('order', $validated['order'])
            ->exists();

        if ($exists) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Un {$validated['type']} n°{$validated['order']} existe déjà pour cette année.");
        }

        $overlap = $this->findOverlappingPeriod(
            $academicYear,
            $validated['type'],
            $validated['start_date'],
            $validated['end_date']
        );

        if ($overlap) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Chevauchement de dates détecté avec {$overlap->name} ({$overlap->start_date->format('d/m/Y')} — {$overlap->end_date->format('d/m/Y')}).");
        }

        $chronologyError = $this->checkChronologicalOrder(
            $academicYear,
            $validated['type'],
            (int) $validated['order'],
            $validated['start_date'],
            $validated['end_date']
        );

        if ($chronologyError) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', $chronologyError);
        }

        $academicYear->periods()->create($validated);

        return redirect()->route('academic-years.show', $academicYear)
            ->with('status', "{$validated['name']} ajouté avec succès.");
    }

    public function update(Request $request, AcademicYear $academicYear, Period $period): RedirectResponse
    {
        abort_if((int) $period->academic_year_id !== (int) $academicYear->id, 404);

        if ($period->is_closed || $academicYear->is_closed) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', 'Impossible de modifier une période clôturée. Rouvrez-la d\'abord si nécessaire.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:'.$academicYear->start_date->toDateString(),
            ],
            'end_date' => [
                'required',
                'date',
                'after:start_date',
                'before_or_equal:'.$academicYear->end_date->toDateString(),
            ],
        ]);

        $overlap = $this->findOverlappingPeriod(
            $academicYear,
            $period->type,
            $validated['start_date'],
            $validated['end_date'],
            $period->id
        );

        if ($overlap) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Chevauchement de dates détecté avec {$overlap->name} ({$overlap->start_date->format('d/m/Y')} — {$overlap->end_date->format('d/m/Y')}).");
        }

        $chronologyError = $this->checkChronologicalOrder(
            $academicYear,
            $period->type,
            (int) $period->order,
            $validated['start_date'],
            $validated['end_date'],
            $period->id
        );

        if ($chronologyError) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', $chronologyError);
        }

        $period->update($validated);

        return redirect()->route('academic-years.show', $academicYear)
            ->with('status', "{$period->name} mis à jour avec succès.");
    }

    public function destroy(AcademicYear $academicYear, Period $period): RedirectResponse
    {
        abort_if((int) $period->academic_year_id !== (int) $academicYear->id, 404);

        if ($period->is_closed || $academicYear->is_closed) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', 'Impossible de supprimer une période clôturée.');
        }

        if ($period->evaluations()->exists() || $period->reportCards()->exists()) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Impossible de supprimer {$period->name} car des évaluations ou des bulletins y sont déjà rattachés.");
        }

        $period->delete();

        return redirect()->route('academic-years.show', $academicYear)
            ->with('status', 'Période supprimée avec succès.');
    }

    /**
     * Toggle close status for a period.
     *
     * Une période ne peut être clôturée qu'après sa date de fin prévue.
     * Sa réouverture reste toujours possible.
     */
    public function toggleClose(AcademicYear $academicYear, Period $period): RedirectResponse
    {
        abort_if((int) $period->academic_year_id !== (int) $academicYear->id, 404);

        if (! $period->is_closed && ! $period->hasEnded()) {
            return redirect()->route('academic-years.show', $academicYear)
                ->with('error', "Impossible de clôturer {$period->name} : la date de fin prévue ({$period->end_date->format('d/m/Y')}) n'est pas encore dépassée. Clôture possible à partir du {$period->end_date->copy()->addDay()->format('d/m/Y')}.");
        }

        $period->update(['is_closed' => ! $period->is_closed]);
        $msg = $period->is_closed ? 'clôturée' : 'réouverte';

        return redirect()->route('academic-years.show', $academicYear)
            ->with('status', "{$period->name} {$msg} avec succès.");
    }

    private function findOverlappingPeriod(
        AcademicYear $academicYear,
        string $type,
        string $startDate,
        string $endDate,
        ?int $ignoreId = null
    ): ?Period {
        return $academicYear->periods()
            ->where('type', $type)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->first();
    }

    private function checkChronologicalOrder(
        AcademicYear $academicYear,
        string $type,
        int $order,
        string $startDate,
        string $endDate,
        ?int $ignoreId = null
    ): ?string {
        $precedingViolation = $academicYear->periods()
            ->where('type', $type)
            ->where('order', '<', $order)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('end_date', '>=', $startDate)
            ->orderByDesc('order')
            ->first();

        if ($precedingViolation) {
            return "Ordre chronologique invalide : la période n°{$order} doit débuter après la fin de {$precedingViolation->name} ({$precedingViolation->end_date->format('d/m/Y')}).";
        }

        $followingViolation = $academicYear->periods()
            ->where('type', $type)
            ->where('order', '>', $order)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $endDate)
            ->orderBy('order')
            ->first();

        if ($followingViolation) {
            return "Ordre chronologique invalide : la période n°{$order} doit se terminer avant le début de {$followingViolation->name} ({$followingViolation->start_date->format('d/m/Y')}).";
        }

        return null;
    }
}
