<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EvaluationType extends Model
{
    protected $fillable = [
        'code',
        'label',
        'short_label',
        'bucket',
        'default_coefficient',
        'is_active',
        'order_index',
    ];

    /** @var Collection<int, EvaluationType>|null */
    protected static ?Collection $memoryCache = null;

    protected function casts(): array
    {
        return [
            'default_coefficient' => 'float',
            'is_active' => 'boolean',
            'order_index' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (): void {
            static::$memoryCache = null;
            Cache::forget('evaluation_types_all');
            Cache::forget('evaluation_types_all_v2');
            Cache::forget('evaluation_types_buckets');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * All evaluation types ordered by order_index then label.
     *
     * @return Collection<int, EvaluationType>
     */
    public static function allCached(): Collection
    {
        if (static::$memoryCache !== null) {
            return static::$memoryCache;
        }

        if (! Schema::hasTable('evaluation_types')) {
            return new Collection;
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = Cache::remember('evaluation_types_all_v2', 300, function (): array {
            return static::orderBy('order_index')
                ->orderBy('label')
                ->get()
                ->map(fn (self $et): array => $et->getAttributes())
                ->all();
        });

        return static::$memoryCache = static::hydrate($rows);
    }

    /**
     * Active evaluation types only.
     *
     * @return Collection<int, EvaluationType>
     */
    public static function activeCached(): Collection
    {
        return static::allCached()->where('is_active', true)->values();
    }

    /**
     * Active evaluation type codes for validation.
     *
     * @return array<int, string>
     */
    public static function activeCodes(): array
    {
        $codes = static::activeCached()->pluck('code')->all();

        return ! empty($codes) ? $codes : ['DEVOIR', 'COMPOSITION', 'CONTROLE', 'EXAMEN'];
    }

    /**
     * Map of UPPERCASE code => bucket ('MC' or 'NC').
     *
     * @return array<string, string>
     */
    public static function bucketMap(): array
    {
        if (! Schema::hasTable('evaluation_types')) {
            return [
                'DEVOIR' => 'MC',
                'CONTROLE' => 'MC',
                'COMPOSITION' => 'NC',
                'EXAMEN' => 'NC',
            ];
        }

        return Cache::remember('evaluation_types_buckets', 300, function (): array {
            $map = [];
            foreach (static::allCached() as $type) {
                $map[strtoupper(trim($type->code))] = strtoupper($type->bucket) === 'NC' ? 'NC' : 'MC';
            }

            return $map;
        });
    }

    /**
     * Resolve whether a given evaluation type code belongs to MC (class average) or NC (composition).
     */
    public static function resolveBucket(string $code): string
    {
        $upper = strtoupper(trim($code));
        $map = static::bucketMap();

        if (isset($map[$upper])) {
            return $map[$upper];
        }

        return in_array($upper, ['COMPOSITION', 'EXAMEN'], true) ? 'NC' : 'MC';
    }
}
