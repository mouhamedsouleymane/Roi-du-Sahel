<?php

namespace App\Models;

use App\Traits\HasEndDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    use HasEndDate, HasFactory;

    protected $fillable = [
        'academic_year_id',
        'name',
        'type',
        'order',
        'start_date',
        'end_date',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_closed' => 'boolean',
            'order' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    /**
     * Indique si la période n'a pas encore débuté.
     */
    public function isUpcoming(): bool
    {
        return ! $this->is_closed && $this->start_date !== null && today()->lt($this->start_date->copy()->startOfDay());
    }

    /**
     * Indique si ladate du jour se situe dans la période ouverte.
     */
    public function isCurrent(): bool
    {
        return ! $this->is_closed && ! $this->isUpcoming() && ! $this->hasEnded();
    }

    /**
     * Retourne le libellé et les classes CSS du badge d'état réel de la période.
     *
     * @return array{label: string, badge_class: string}
     */
    public function statusMeta(): array
    {
        if ($this->is_closed) {
            return ['label' => '🔒 Clôturé', 'badge_class' => 'bg-red-100 text-red-700'];
        }

        if ($this->isUpcoming()) {
            return ['label' => '⏳ À venir', 'badge_class' => 'bg-slate-200 text-slate-700'];
        }

        if ($this->hasEnded()) {
            return ['label' => '⚠️ Terminé · À clôturer', 'badge_class' => 'bg-amber-100 text-amber-800'];
        }

        return ['label' => '✅ En cours', 'badge_class' => 'bg-emerald-100 text-emerald-800'];
    }

    /**
     * Get the currently active (open) period for a given academic year.
     */
    public static function getActive(int $academicYearId, ?string $type = null): ?static
    {
        $baseQuery = static::where('academic_year_id', $academicYearId)
            ->where('is_closed', false);

        if ($type) {
            $baseQuery->where('type', $type);
        }

        $today = today()->toDateString();
        $current = (clone $baseQuery)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('order')
            ->first();

        if ($current) {
            return $current;
        }

        return $baseQuery->orderBy('order')->first();
    }

    /**
     * Check if this period applies to a specific class.
     */
    public function isApplicableToClass(?SchoolClass $schoolClass): bool
    {
        if (! $schoolClass) {
            return true;
        }

        return $this->type === $schoolClass->expectedPeriodType();
    }
}
