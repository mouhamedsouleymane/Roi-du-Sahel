<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Level;
use App\Models\Subject;
use Illuminate\View\View;

class LevelController extends Controller
{
    /**
     * Display the specified level and its subjects/coefficients & active-year classes.
     */
    public function show(Cycle $cycle, Level $level): View
    {
        abort_if((int) $level->cycle_id !== (int) $cycle->id, 404);

        $activeYear = AcademicYear::getActive();
        $activeYearId = $activeYear?->id ?? 0;

        $level->load([
            'cycle',
            'classes' => fn ($q) => $q
                ->where('academic_year_id', $activeYearId)
                ->withCount([
                    'enrollments' => fn ($eq) => $eq
                        ->where('academic_year_id', $activeYearId)
                        ->whereIn('status', ['VALIDE', 'EN_ATTENTE']),
                ]),
            'coefficients.subject',
        ]);

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        return view('levels.show', compact('cycle', 'level', 'subjects', 'activeYear'));
    }
}
