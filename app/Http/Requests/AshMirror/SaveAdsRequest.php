<?php

namespace App\Http\Requests\AshMirror;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'test_mode' => ['required', 'boolean'],
            'app_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}~\d{10}$/', Rule::requiredIf($this->showsRealAds())],
            'banner_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/', Rule::requiredIf($this->showsRealAds() && ! $this->hasFullScreenAds())],
            'interstitial_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/'],
            'every' => ['required', 'integer', 'between:0,50'],
            'gap_minutes' => ['required', 'integer', 'between:1,240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_id.regex' => 'An AdMob app ID looks like ca-app-pub-1234567890123456~1234567890.',
            'app_id.required' => 'Add your AdMob app ID, or keep test adverts on.',
            'banner_id.regex' => 'An ad unit ID looks like ca-app-pub-1234567890123456/1234567890.',
            'banner_id.required' => 'Add a banner ad unit, or a full-screen one that is switched on.',
            'interstitial_id.regex' => 'An ad unit ID looks like ca-app-pub-1234567890123456/1234567890.',
        ];
    }

    private function showsRealAds(): bool
    {
        return $this->boolean('enabled') && ! $this->boolean('test_mode');
    }

    private function hasFullScreenAds(): bool
    {
        return filled($this->input('interstitial_id')) && $this->integer('every') > 0;
    }
}
