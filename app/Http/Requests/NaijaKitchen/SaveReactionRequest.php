<?php

namespace App\Http\Requests\NaijaKitchen;

use Illuminate\Foundation\Http\FormRequest;

class SaveReactionRequest extends FormRequest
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
            'liked' => ['required', 'boolean'],
            'rating' => ['present', 'nullable', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.between' => 'Choose a rating from 1 to 5 stars.',
        ];
    }
}
