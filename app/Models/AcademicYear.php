<?php

namespace App\Models;

use App\Traits\HasEndDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class AcademicYear extends Model
{
    use HasEndDate, HasFactory;

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
        'is_closed',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'is_closed' => 'boolean',
        ];
    }

    public function periods(): HasMany
    {
        return $this->hasMany(Period::class)->orderBy('order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'academic_year_id');
    }

    public function generatePeriods(): void
    {
        $start = $this->start_date ? $this->start_date->copy() : now()->startOfYear();
        $end = $this->end_date ? $this->end_date->copy() : now()->endOfYear();

        $periods = [
            [
                'name' => '1er Trimestre',
                'type' => 'TRIMESTRE',
                'order' => 1,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addMonths(3)->toDateString(),
                'is_closed' => false,
            ],
            [
                'name' => '2ème Trimestre',
                'type' => 'TRIMESTRE',
                'order' => 2,
                'start_date' => $start->copy()->addMonths(3)->addDay()->toDateString(),
                'end_date' => $start->copy()->addMonths(6)->toDateString(),
                'is_closed' => false,
            ],
            [
                'name' => '3ème Trimestre',
                'type' => 'TRIMESTRE',
                'order' => 3,
                'start_date' => $start->copy()->addMonths(6)->addDay()->toDateString(),
                'end_date' => $end->toDateString(),
                'is_closed' => false,
            ],
            [
                'name' => '1er Semestre',
                'type' => 'SEMESTRE',
                'order' => 1,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addMonths(4)->addDays(15)->toDateString(),
                'is_closed' => false,
            ],
            [
                'name' => '2ème Semestre',
                'type' => 'SEMESTRE',
                'order' => 2,
                'start_date' => $start->copy()->addMonths(4)->addDays(16)->toDateString(),
                'end_date' => $end->toDateString(),
                'is_closed' => false,
            ],
        ];

        foreach ($periods as $p) {
            $this->periods()->firstOrCreate(
                ['type' => $p['type'], 'order' => $p['order']],
                $p
            );
        }
    }

    protected static ?self $cachedActive = null;

    /** @var array<int, ?self> */
    protected static array $cachedById = [];

    protected static function booted(): void
    {
        static::saved(function () {
            static::$cachedActive = null;
            static::$cachedById = [];
            Cache::forget('active_academic_year_id');
            Cache::forget('active_academic_year');
        });

        static::deleted(function () {
            static::$cachedActive = null;
            static::$cachedById = [];
            Cache::forget('active_academic_year_id');
            Cache::forget('active_academic_year');
        });
    }

    public static function resetCache(): void
    {
        static::$cachedActive = null;
        static::$cachedById = [];
    }

    /**
     * Retourne l'année scolaire officiellement active pour tout l'établissement.
     */
    public static function getRealActive(): ?static
    {
        if (static::$cachedActive !== null) {
            return static::$cachedActive;
        }

        $id = Cache::remember('active_academic_year_id', 3600, function () {
            return static::where('is_active', true)->value('id');
        });

        if (! $id) {
            return null;
        }

        return static::$cachedActive = static::find($id);
    }

    public static function getActive(): ?static
    {
        if (! app()->runningInConsole()) {
            $request = request();
            if ($request && ! $request->is('api/*') && $request->hasSession()) {
                $viewingId = $request->session()->get('viewing_academic_year_id');
                if ($viewingId) {
                    $viewingId = (int) $viewingId;
                    if (! array_key_exists($viewingId, static::$cachedById)) {
                        static::$cachedById[$viewingId] = static::find($viewingId);
                    }

                    if (static::$cachedById[$viewingId]) {
                        return static::$cachedById[$viewingId];
                    }

                    $request->session()->forget('viewing_academic_year_id');
                }
            }
        }

        return static::getRealActive();
    }

    /**
     * Indique si l'utilisateur consulte actuellement une année archivée/inactive en session.
     */
    public static function isViewingArchive(): bool
    {
        $real = static::getRealActive();
        $active = static::getActive();

        return $active !== null && ($real === null || $active->id !== $real->id);
    }

    public function activate(): bool
    {
        if ($this->is_closed) {
            return false;
        }

        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->is_active = true;
        static::$cachedActive = null;
        Cache::forget('active_academic_year_id');
        Cache::forget('active_academic_year');

        return $this->save();
    }
}
