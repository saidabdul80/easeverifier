<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['play_product_id.regex' => 'Use the product ID exactly as in Play Console: small letters, numbers, dots and underscores.'];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:160'],
            'interval' => ['required', Rule::in(NaijaKitchenPlan::INTERVALS)],
            'length' => ['required', 'integer', 'between:1,24'],
            'price' => ['required', 'integer', 'between:'.NaijaKitchenPlan::SMALLEST_PRICE.',1000000'],
            'is_active' => ['required', 'boolean'],
            'play_product_id' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9._]*$/', Rule::unique('naija_kitchen_plans', 'play_product_id')->ignore($this->route('plan'))],
        ];
    }
}
