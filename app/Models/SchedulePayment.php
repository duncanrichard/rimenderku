<?php

namespace App\Models;

use Database\Factories\SchedulePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['schedule_id', 'occurrence_at', 'paid_at'])]
class SchedulePayment extends Model
{
    /** @use HasFactory<SchedulePaymentFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'occurrence_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
