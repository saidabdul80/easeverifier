<?php

namespace App\Http\Requests\NaijaKitchen;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A shared timetable ({slots, foods}) or shopping list ({name, items}). Kept small and plain:
 * the app only ever sends dish ids, short names and prices.
 */
class SaveBoardRequest extends FormRequest
{
    public const MAX_BYTES = 60000;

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
            'version' => ['nullable', 'integer', 'min:0'],
            'ref' => ['nullable', 'string', 'alpha_dash:ascii', 'max:40'],
            'data' => ['required', 'array', function (string $attribute, mixed $value, Closure $fail): void {
                if (strlen((string) json_encode($value)) > self::MAX_BYTES) {
                    $fail('This is too big to share.');
                }
            }],
            'data.slots' => ['sometimes', 'array', 'max:21'],
            'data.slots.*.ids' => ['array', 'max:6'],
            'data.slots.*.ids.*' => ['string', 'max:40'],
            'data.slots.*.pinned' => ['sometimes', 'boolean'],
            'data.foods' => ['sometimes', 'array', 'max:60'],
            'data.foods.*.id' => ['required', 'string', 'max:40'],
            'data.foods.*.title' => ['required', 'string', 'max:120'],
            'data.foods.*.cat' => ['nullable', 'string', 'max:60'],
            'data.foods.*.time' => ['nullable', 'integer', 'min:0', 'max:43200'],
            'data.name' => ['nullable', 'string', 'max:60'],
            'data.items' => ['sometimes', 'array', 'max:300'],
            'data.items.*.name' => ['required', 'string', 'max:80'],
            'data.items.*.got' => ['sometimes', 'boolean'],
            'data.items.*.price' => ['sometimes', 'numeric', 'min:0', 'max:100000000'],
        ];
    }
}
