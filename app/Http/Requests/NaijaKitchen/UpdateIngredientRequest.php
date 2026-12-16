<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenIngredient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request. The name is fixed because stock lists on phones refer to it.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group' => ['required', Rule::in(NaijaKitchenIngredient::GROUPS)],
            'keeps_days' => ['nullable', 'integer', 'between:1,365'],
            'is_basic' => ['required', 'boolean'],
        ];
    }
}
