<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year_id',
        'class_id',
        'subject_id',
        'teacher_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room_number',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Extrait dynamiquement les plages horaires uniques (lignes horizontales)
     * à partir d'une collection de créneaux de cours.
     * Pour les classes du cycle primaire, injecte automatiquement les deux récréations.
     *
     * @param  iterable|null  $schedules
     * @return Collection<int, array{start: string, end: string, label: string, is_pause: bool, pause_title?: string, pause_subtitle?: string}>
     */
    public static function extractTimeSlots($schedules, bool $isPrimaire = false): Collection
    {
        $hasCourses = ! empty($schedules) && (! is_countable($schedules) || count($schedules) > 0);

        if (! $hasCourses && ! $isPrimaire) {
            return collect();
        }

        $slots = collect($schedules ?? [])->map(function ($s) {
            $start = is_string($s->start_time) ? substr($s->start_time, 0, 5) : $s->start_time?->format('H:i');
            $end = is_string($s->end_time) ? substr($s->end_time, 0, 5) : $s->end_time?->format('H:i');

            return [
                'start' => $start,
                'end' => $end,
                'label' => "{$start} - {$end}",
                'is_pause' => false,
            ];
        })
            ->filter(fn ($item) => ! empty($item['start']) && ! empty($item['end']))
            ->unique(fn ($item) => $item['start'].'-'.$item['end']);

        if ($isPrimaire && ($hasCourses || $slots->isNotEmpty())) {
            // Éliminer d'éventuels doublons sur ces créneaux pour garantir la ligne de récréation
            $slots = $slots->reject(fn ($item) => in_array($item['start'].'-'.$item['end'], ['10:00-10:30', '12:00-12:30'], true));

            // Ajouter RECREATION 1 (10h - 10h30')
            $slots->push([
                'start' => '10:00',
                'end' => '10:30',
                'label' => '10:00 - 10:30',
                'is_pause' => true,
                'pause_title' => "10h -10h30'",
                'pause_subtitle' => 'RECREATION 1',
            ]);

            // Ajouter RECREATION 2 (12h - 12h30')
            $slots->push([
                'start' => '12:00',
                'end' => '12:30',
                'label' => '12:00 - 12:30',
                'is_pause' => true,
                'pause_title' => "12h -12h30'",
                'pause_subtitle' => 'RECREATION 2',
            ]);
        }

        return $slots
            ->unique(fn ($item) => $item['start'].'-'.$item['end'])
            ->sortBy('start')
            ->values();
    }
}
