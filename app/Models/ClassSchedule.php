<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ClassSchedule extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'SCH';
    }

    protected $fillable = [
        'code',
        'type',
        'package_slug',
        'package_name',
        'week_start_date',
        'week_end_date',
        'title',
        'default_capacity',
        'is_published',
        'notes',
    ];

    protected $casts = [
        'week_start_date' => 'date',
        'week_end_date' => 'date',
        'is_published' => 'boolean',
        'default_capacity' => 'integer',
    ];

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassScheduleSession::class)->orderBy('session_date')->orderBy('start_time');
    }

    public function setDefaultCapacityAttribute(mixed $value): void
    {
        $this->attributes['default_capacity'] = max(
            1,
            min(ClassScheduleSession::MAX_CAPACITY, (int) ($value ?: ClassScheduleSession::MAX_CAPACITY))
        );
    }

    public function getWeekLabelAttribute(): string
    {
        return $this->week_start_date->translatedFormat('d M').' – '.$this->week_end_date->translatedFormat('d M Y');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'gym' => 'Gym',
            'workout' => 'Workout',
            default => $this->type,
        };
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: "{$this->type_label} — {$this->package_name}";
    }

    public function isPeriodActive(?Carbon $on = null): bool
    {
        $on ??= now()->startOfDay();

        return $this->week_end_date->gte($on);
    }

    public function scopeActivePeriod($query, ?Carbon $on = null)
    {
        $on ??= now()->startOfDay();

        return $query->whereDate('week_end_date', '>=', $on->toDateString());
    }

    public function scopeExpiredPeriod($query, ?Carbon $on = null)
    {
        $on ??= now()->startOfDay();

        return $query->whereDate('week_end_date', '<', $on->toDateString());
    }

    /**
     * Normalize the start of a 7-day schedule period (selected date as-is).
     */
    public static function periodStartOf(Carbon|string $date): Carbon
    {
        return Carbon::parse($date)->startOfDay();
    }

    /**
     * End date of a 7-day period (start + 6 days).
     */
    public static function periodEndOf(Carbon|string $date): Carbon
    {
        return static::periodStartOf($date)->addDays(6);
    }

    /**
     * @deprecated Use periodStartOf(); kept for older call sites.
     */
    public static function mondayOf(Carbon|string $date): Carbon
    {
        return static::periodStartOf($date);
    }
}
