<?php

namespace App\Http\Requests;

use App\Actions\MonthlyScheduleOccurrence;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MarkSchedulePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('schedule')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'occurrence_at' => ['required', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('occurrence_at')) {
                    return;
                }

                $schedule = $this->route('schedule');

                if (! $schedule instanceof Schedule) {
                    $validator->errors()->add('occurrence_at', 'Jatuh tempo tidak ditemukan.');

                    return;
                }

                $occurrence = CarbonImmutable::parse((string) $this->input('occurrence_at'))
                    ->setTimezone(config('app.timezone'));
                $expectedOccurrence = app(MonthlyScheduleOccurrence::class)->inMonth($schedule, $occurrence);
                $anchor = CarbonImmutable::instance($schedule->scheduled_for)
                    ->setTimezone(config('app.timezone'));

                if (! $occurrence->equalTo($expectedOccurrence) || $occurrence->lessThan($anchor)) {
                    $validator->errors()->add('occurrence_at', 'Jatuh tempo tidak valid untuk jadwal ini.');
                }
            },
        ];
    }
}
