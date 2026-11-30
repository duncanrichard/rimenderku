<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'scheduled_for', 'reminder_minutes', 'whatsapp_numbers', 'is_active'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'scheduled_for' => 'datetime',
            'reminder_minutes' => 'integer',
            'whatsapp_numbers' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reminderDeliveries(): HasMany
    {
        return $this->hasMany(ReminderDelivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SchedulePayment::class);
    }
}
