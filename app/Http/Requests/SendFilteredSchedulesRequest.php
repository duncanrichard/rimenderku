<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendFilteredSchedulesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('schedules.update') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['required', 'in:date,month'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'required_if:filter,date'],
            'due_month' => ['nullable', 'date_format:Y-m', 'required_if:filter,month'],
        ];
    }
}
