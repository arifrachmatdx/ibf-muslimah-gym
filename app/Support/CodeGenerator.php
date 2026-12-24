<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Generate next code: PREFIX-YYYYMMDD-XXX (daily sequence per prefix + table).
     */
    public static function next(string $modelClass, ?Carbon $date = null, ?string $prefix = null): string
    {
        /** @var Model $modelClass */
        $prefix ??= $modelClass::autoCodePrefix();
        $date ??= now();
        $dateKey = $date->copy()->timezone(config('app.timezone'))->format('Ymd');
        $pattern = "{$prefix}-{$dateKey}-";

        return DB::transaction(function () use ($modelClass, $prefix, $dateKey, $pattern): string {
            $latest = $modelClass::query()
                ->where('code', 'like', $pattern.'%')
                ->lockForUpdate()
                ->orderByDesc('code')
                ->value('code');

            $sequence = 1;
            if (is_string($latest) && preg_match('/-(\d{3})$/', $latest, $matches)) {
                $sequence = ((int) $matches[1]) + 1;
            }

            return sprintf('%s-%s-%03d', $prefix, $dateKey, $sequence);
        });
    }

    public static function preview(string $prefix): string
    {
        return sprintf('%s-%s-XXX', $prefix, now()->format('Ymd'));
    }
}
