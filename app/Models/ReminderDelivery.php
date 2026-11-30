<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['schedule_id', 'occurrence_at', 'reminder_at', 'attempted_at', 'sent_at', 'read_at', 'last_error'])]
class ReminderDelivery extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'occurrence_at' => 'datetime',
            'reminder_at' => 'datetime',
            'attempted_at' => 'datetime',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
