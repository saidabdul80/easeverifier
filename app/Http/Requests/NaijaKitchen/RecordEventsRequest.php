<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordEventsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'events' => ['required', 'array', 'max:100'],
            'events.*.uuid' => ['required', 'uuid'],
            'events.*.type' => ['required', Rule::in(NaijaKitchenEvent::TYPES)],
            'events.*.recipe_id' => ['nullable', 'regex:/^[rb]\d{1,6}$/'],
            'events.*.recipe_title' => ['nullable', 'string', 'max:150'],
            'events.*.occurred_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'events.max' => 'Send at most 100 events at a time.',
        ];
    }
}
