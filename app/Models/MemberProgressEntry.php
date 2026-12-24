<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProgressEntry extends Model
{
    use HasAutoCode;

    public static function autoCodePrefix(): string
    {
        return 'MPE';
    }

    protected $fillable = [
        'code',
        'member_schedule_booking_id',
        'user_id',
        'trainer_id',
        'class_schedule_session_id',
        'metrics',
        'note',
        'submitted_at',
    ];

    protected $casts = [
        'metrics' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(MemberScheduleBooking::class, 'member_schedule_booking_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassScheduleSession::class, 'class_schedule_session_id');
    }

    public function isEditable(): bool
    {
        return $this->submitted_at !== null
            && $this->submitted_at->gt(now()->subDay());
    }

    /**
     * Best-effort extract of a weight-like metric value (numeric kg).
     */
    public function weightMetricKg(): ?float
    {
        foreach ($this->metrics ?? [] as $metric) {
            $label = mb_strtolower((string) ($metric['label'] ?? ''));
            $value = (string) ($metric['value'] ?? '');

            if (! str_contains($label, 'berat') && ! str_contains($label, 'weight') && ! str_contains($label, 'bb')) {
                continue;
            }

            if (preg_match('/(\d+(?:[.,]\d+)?)/', $value, $matches)) {
                return (float) str_replace(',', '.', $matches[1]);
            }
        }

        return null;
    }
}
