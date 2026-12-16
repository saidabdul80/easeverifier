<?php

namespace App\Http\Requests\NaijaKitchen;

use Illuminate\Foundation\Http\FormRequest;

class SaveRecipePhotoRequest extends FormRequest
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
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=480,min_height=320'],
            'credit' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.mimes' => 'Use a JPG, PNG or WebP photo.',
            'photo.max' => 'Use a photo smaller than 8 MB.',
            'photo.dimensions' => 'Use a photo at least 480 by 320 pixels, so it stays sharp.',
        ];
    }
}
