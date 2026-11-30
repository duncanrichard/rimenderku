<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'whatsapp_numbers' => collect($this->input('whatsapp_numbers', []))
                ->map(fn (mixed $number): string => preg_replace('/[\s-]+/', '', (string) $number) ?? '')
                ->filter()
                ->values()
                ->all(),
        ]);
    }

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
            'title' => ['required', 'string', 'max:255'],
            'scheduled_for' => ['required', 'date'],
            'reminder_minutes' => ['required', 'integer', Rule::in([4320, 10080, 17280, 43200])],
            'whatsapp_numbers' => ['nullable', 'array', 'max:10'],
            'whatsapp_numbers.*' => ['required', 'string', 'distinct', 'regex:/^(?:\+?62|0)\d{8,13}$/'],
        ];
    }
}
