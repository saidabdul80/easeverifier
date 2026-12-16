<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendFeedbackRequest extends FormRequest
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
            'uuid' => ['required', 'uuid'],
            'category' => ['required', Rule::in(NaijaKitchenFeedback::CATEGORIES)],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'app_version' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Write your feedback first.',
            'message.min' => 'Tell us a little more.',
            'message.max' => 'Keep your feedback below 2,000 characters.',
        ];
    }
}
