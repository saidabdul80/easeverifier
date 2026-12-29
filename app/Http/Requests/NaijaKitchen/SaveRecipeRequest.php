<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenRecipe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveRecipeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request. A draft only needs a title and a category.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isDraft = $this->input('status') === NaijaKitchenRecipe::DRAFT;
        $list = $isDraft ? ['present', 'array'] : ['required', 'array', 'min:1'];

        return [
            'title' => ['required', 'string', 'max:150'],
            'local_name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', Rule::in(NaijaKitchenRecipe::CATEGORIES)],
            'origin' => ['nullable', 'string', 'max:150'],
            'region' => ['nullable', 'string', 'max:150'],
            'minutes' => [$isDraft ? 'nullable' : 'required', 'integer', 'between:'.($isDraft ? 0 : 1).',43200'],
            'serves_amount' => ['nullable', 'string', 'max:20'],
            'serves_label' => ['nullable', 'string', 'max:20'],
            'about' => ['nullable', 'string', 'max:5000'],
            'storage' => ['nullable', 'string', 'max:2000'],
            'ingredients' => [...$list, 'max:60'],
            'ingredients.*' => ['required', 'string', 'max:250'],
            'steps' => [...$list, 'max:40'],
            'steps.*' => ['array'],
            'steps.*.title' => ['nullable', 'string', 'max:150'],
            'steps.*.text' => ['required', 'string', 'max:3000'],
            'serve_with' => ['present', 'array', 'max:20'],
            'serve_with.*' => ['required', 'string', 'max:1000'],
            'tips' => ['present', 'array', 'max:20'],
            'tips.*' => ['required', 'string', 'max:1000'],
            'roles' => ['present', 'array'],
            'roles.*' => ['distinct', Rule::in(NaijaKitchenRecipe::ROLES)],
            'items' => [...$list, 'max:40'],
            'items.*' => ['array'],
            'items.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'items.*.kind' => ['required', Rule::in(NaijaKitchenRecipe::ITEM_KINDS)],
            'items.*.swaps' => ['nullable', 'array', 'max:20'],
            'items.*.swaps.*' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::in($this->allowedStatuses())],
            'video' => ['nullable', 'string', 'max:300', function (string $attribute, mixed $value, \Closure $fail): void {
                if (NaijaKitchenRecipe::videoId($value) === null) {
                    $fail('Paste a YouTube link, such as https://youtu.be/X3WIyXLU11I.');
                }
            }],
            'notify' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $hasMain = collect($this->input('items'))->contains(fn ($item): bool => ($item['kind'] ?? null) === 'main');

            if ($this->input('status') !== NaijaKitchenRecipe::DRAFT && $validator->errors()->isEmpty() && ! $hasMain) {
                $validator->errors()->add('items', 'Mark at least one item as the main ingredient.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ingredients.required' => 'Add at least one ingredient.',
            'steps.required' => 'Add at least one cooking step.',
            'steps.*.text.required' => 'Write what to do in every step, or remove the empty one.',
            'items.required' => 'Add at least one matching item, so the app can find this dish.',
            'items.*.name.required' => 'Choose an item, or remove the empty row.',
            'items.*.name.distinct' => 'This item is already listed.',
            'status.in' => 'A recipe that has been published can be hidden, but not turned back into a draft.',
        ];
    }

    /**
     * Phones already hold published recipes, so those can only be hidden.
     *
     * @return array<int, string>
     */
    private function allowedStatuses(): array
    {
        $recipe = $this->route('recipe');

        return $recipe && $recipe->status !== NaijaKitchenRecipe::DRAFT
            ? [NaijaKitchenRecipe::PUBLISHED, NaijaKitchenRecipe::HIDDEN]
            : [NaijaKitchenRecipe::DRAFT, NaijaKitchenRecipe::PUBLISHED];
    }
}
