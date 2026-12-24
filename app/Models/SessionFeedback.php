<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionFeedback extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'FBK';
    }

    protected $table = 'session_feedbacks';

    protected $fillable = [
        'code',
        'member_schedule_booking_id',
        'trainer_id',
        'user_id',
        'class_schedule_session_id',
        'rating',
        'body',
        'submitted_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(MemberScheduleBooking::class, 'member_schedule_booking_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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
}
