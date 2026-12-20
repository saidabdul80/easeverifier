<?php

namespace App\Http\Requests\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Services\NaijaKitchen\KitchenSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSettingsRequest extends FormRequest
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
        return match ($this->route('section')) {
            KitchenSettings::PREMIUM => ['locked' => ['required', 'boolean']],
            KitchenSettings::UPDATES => ['oldest' => ['present', 'nullable', 'integer', 'between:1,100000']],
            KitchenSettings::REFERRAL => [
                'enabled' => ['required', 'boolean'],
                'reward_on' => ['required', Rule::in([KitchenSettings::ON_PAYMENT, KitchenSettings::ON_JOINING])],
                'reward_kind' => ['required', Rule::in(NaijaKitchenCoupon::KINDS)],
                'reward_value' => ['required', 'integer', 'between:0,'.$this->largest('reward_kind')],
                'friend_kind' => ['required', Rule::in(NaijaKitchenCoupon::KINDS)],
                'friend_value' => ['required', 'integer', 'between:0,'.$this->largest('friend_kind')],
                'valid_days' => ['required', 'integer', 'between:1,730'],
                'max_rewards' => ['required', 'integer', 'between:1,10000'],
                'app_link' => ['nullable', 'url:https', 'max:300'],
            ],
            default => [
                'enabled' => ['required', 'boolean'],
                'test_mode' => ['required', 'boolean'],
                'app_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}~\d{10}$/', Rule::requiredIf($this->showsRealAds())],
                'banner_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/', Rule::requiredIf($this->showsRealAds() && blank($this->input('interstitial_id')))],
                'interstitial_id' => ['nullable', 'regex:/^ca-app-pub-\d{16}\/\d{10}$/'],
                'every' => ['required', 'integer', 'between:0,50'],
                'gap_minutes' => ['required', 'integer', 'between:1,240'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'oldest.between' => 'Use the version code from Play Console, such as 3, not the version name.',
            'oldest.integer' => 'Use the version code from Play Console, such as 3, not the version name.',
            'app_id.regex' => 'An AdMob app ID looks like ca-app-pub-1234567890123456~1234567890.',
            'app_id.required' => 'Add your AdMob app ID, or keep test adverts on.',
            'banner_id.regex' => 'An ad unit ID looks like ca-app-pub-1234567890123456/1234567890.',
            'banner_id.required' => 'Add a banner or a full-screen ad unit.',
            'interstitial_id.regex' => 'An ad unit ID looks like ca-app-pub-1234567890123456/1234567890.',
        ];
    }

    private function showsRealAds(): bool
    {
        return $this->boolean('enabled') && ! $this->boolean('test_mode');
    }

    private function largest(string $kindField): int
    {
        return match ($this->input($kindField)) {
            NaijaKitchenCoupon::PERCENT => 100,
            NaijaKitchenCoupon::DAYS => 365,
            default => 1000000,
        };
    }
}
