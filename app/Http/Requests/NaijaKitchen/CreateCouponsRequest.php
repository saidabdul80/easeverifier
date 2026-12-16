<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Services\NaijaKitchen\CouponCodes;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCouponsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => CouponCodes::clean($this->input('code')) ?: null]);
    }

    /**
     * Get the validation rules that apply to the request. Leaving the code empty makes random ones.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $largest = match ($this->input('kind')) {
            NaijaKitchenCoupon::PERCENT => 100,
            NaijaKitchenCoupon::DAYS => 730,
            default => 1000000,
        };

        return [
            'code' => ['nullable', 'string', 'between:4,30', 'regex:/^[A-Z0-9-]+$/', function (string $attribute, mixed $value, Closure $fail): void {
                if (app(CouponCodes::class)->taken($value)) {
                    $fail('That code is already in use.');
                }
            }],
            'quantity' => ['required', 'integer', 'between:1,500', Rule::when(filled($this->input('code')), 'in:1')],
            'kind' => ['required', Rule::in(NaijaKitchenCoupon::KINDS)],
            'value' => ['required', 'integer', "between:1,{$largest}"],
            'plan_id' => ['nullable', 'integer', Rule::exists('naija_kitchen_plans', 'id'), Rule::prohibitedIf($this->input('kind') === NaijaKitchenCoupon::DAYS)],
            'max_uses' => ['nullable', 'integer', 'between:1,1000000'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use only letters, numbers and dashes.',
            'expires_at.after_or_equal' => 'Choose today or a later day.',
            'quantity.in' => 'A code you type yourself can only be made once. Clear it to make several.',
            'value.required' => 'Enter how much this gives.',
            'value.between' => $this->input('kind') === NaijaKitchenCoupon::PERCENT ? 'Choose from 1 to 100 percent.' : 'That value is out of range.',
        ];
    }
}
