<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\EvaluationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EvaluationTypeController extends Controller
{
    /**
     * Store a new evaluation type.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:40|regex:/^[A-Za-z0-9_]+$/|unique:evaluation_types,code',
            'label' => 'required|string|max:120',
            'short_label' => 'required|string|max:30',
            'bucket' => 'required|in:MC,NC',
            'default_coefficient' => 'required|numeric|min:0.25|max:20',
        ]);

        EvaluationType::create([
            'code' => strtoupper(trim($validated['code'])),
            'label' => trim($validated['label']),
            'short_label' => trim($validated['short_label']),
            'bucket' => $validated['bucket'],
            'default_coefficient' => (float) $validated['default_coefficient'],
            'is_active' => true,
            'order_index' => (int) EvaluationType::max('order_index') + 1,
        ]);

        return redirect()->back()->with('status', "Type d'évaluation créé avec succès.");
    }

    /**
     * Update an existing evaluation type.
     */
    public function update(Request $request, EvaluationType $evaluationType): RedirectResponse
    {
        $validated = $request->validate([
            'label' => 'required|string|max:120',
            'short_label' => 'required|string|max:30',
            'bucket' => 'required|in:MC,NC',
            'default_coefficient' => 'required|numeric|min:0.25|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        $evaluationType->update([
            'label' => trim($validated['label']),
            'short_label' => trim($validated['short_label']),
            'bucket' => $validated['bucket'],
            'default_coefficient' => (float) $validated['default_coefficient'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->back()->with('status', "Type d'évaluation mis à jour.");
    }

    /**
     * Delete an evaluation type if unused.
     */
    public function destroy(EvaluationType $evaluationType): RedirectResponse
    {
        if (Evaluation::where('type', $evaluationType->code)->exists()) {
            $evaluationType->update(['is_active' => false]);

            return redirect()->back()->with('status', "Type utilisé par des évaluations existantes : il a été désactivé au lieu d'être supprimé.");
        }

        $evaluationType->delete();

        return redirect()->back()->with('status', "Type d'évaluation supprimé.");
    }
}
