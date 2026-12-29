<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Schedule extends Model
{
    use HasFactory;

    /**
     * Périodes horaires officielles du Collège et du Lycée (1ère à 7ème Heure).
     *
     * @var array<int, array{period: int, label: string, start: string, end: string}>
     */
    public const SECONDARY_PERIODS = [
        1 => ['period' => 1, 'label' => '1ère Heure', 'start' => '08:00', 'end' => '09:00'],
        2 => ['period' => 2, 'label' => '2ème Heure', 'start' => '09:00', 'end' => '10:00'],
        3 => ['period' => 3, 'label' => '3ème Heure', 'start' => '10:00', 'end' => '11:00'],
        4 => ['period' => 4, 'label' => '4ème Heure', 'start' => '11:30', 'end' => '12:30'],
        5 => ['period' => 5, 'label' => '5ème Heure', 'start' => '12:30', 'end' => '13:30'],
        6 => ['period' => 6, 'label' => '6ème Heure', 'start' => '13:30', 'end' => '14:30'],
        7 => ['period' => 7, 'label' => '7ème Heure', 'start' => '14:30', 'end' => '15:30'],
    ];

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
     * Formate l'intitulé d'un créneau horaire (1ère Heure..7ème Heure au Secondaire, HH:MM - HH:MM au Primaire).
     */
    public static function formatSlotLabel(string $start, string $end, bool $isSecondary = false): string
    {
        if (! $isSecondary) {
            return "{$start} - {$end}";
        }

        $startPeriod = null;
        $endPeriod = null;

        foreach (self::SECONDARY_PERIODS as $period) {
            if ($period['start'] === $start && $period['end'] === $end) {
                return $period['label'];
            }
            if ($period['start'] === $start) {
                $startPeriod = $period['period'];
            }
            if ($period['end'] === $end) {
                $endPeriod = $period['period'];
            }
        }

        if ($startPeriod !== null && $endPeriod !== null && $endPeriod > $startPeriod) {
            $startOrdinal = $startPeriod === 1 ? '1ère' : "{$startPeriod}ème";

            return "{$startOrdinal} - {$endPeriod}ème Heure";
        }

        return "{$start} - {$end}";
    }

    /**
     * Extrait dynamiquement les plages horaires uniques (lignes horizontales)
     * à partir d'une collection de créneaux de cours.
     * Pour les classes du cycle primaire, injecte automatiquement les deux récréations.
     *
     * @param  iterable|null  $schedules
     * @return Collection<int, array{start: string, end: string, label: string, is_pause: bool, pause_title?: string, pause_subtitle?: string}>
     */
    public static function extractTimeSlots($schedules, bool $isPrimaire = false, bool $isSecondary = false): Collection
    {
        $hasCourses = ! empty($schedules) && (! is_countable($schedules) || count($schedules) > 0);

        if (! $hasCourses && ! $isPrimaire) {
            return collect();
        }

        $slots = collect($schedules ?? [])->map(function ($s) use ($isSecondary) {
            $start = is_string($s->start_time) ? substr($s->start_time, 0, 5) : $s->start_time?->format('H:i');
            $end = is_string($s->end_time) ? substr($s->end_time, 0, 5) : $s->end_time?->format('H:i');

            return [
                'start' => $start,
                'end' => $end,
                'label' => ($start && $end) ? self::formatSlotLabel($start, $end, $isSecondary) : '',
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

        if ($isSecondary && ($hasCourses || $slots->isNotEmpty())) {
            $slots = $slots->reject(fn ($item) => $item['start'].'-'.$item['end'] === '11:00-11:30');

            $slots->push([
                'start' => '11:00',
                'end' => '11:30',
                'label' => '11:00 - 11:30',
                'is_pause' => true,
                'pause_title' => "11h00 - 11h30'",
                'pause_subtitle' => 'RÉCRÉATION',
            ]);
        }

        return $slots
            ->unique(fn ($item) => $item['start'].'-'.$item['end'])
            ->sortBy(fn ($item) => $item['start'].'-'.$item['end'])
            ->values();
    }
}
