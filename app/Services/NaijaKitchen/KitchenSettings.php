<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Models\Setting;

/**
 * What an admin can change about the app without publishing a new version of it.
 */
class KitchenSettings
{
    public const PREMIUM = 'premium';

    public const REFERRAL = 'referral';

    public const ADS = 'ads';

    public const UPDATES = 'updates';

    public const ON_PAYMENT = 'payment';

    public const ON_JOINING = 'joining';

    /** Google's public sample adverts. Real ones must never be used for testing. */
    private const TEST_ADS = [
        'app_id' => 'ca-app-pub-3940256099942544~3347511713',
        'banner_id' => 'ca-app-pub-3940256099942544/9214589741',
        'interstitial_id' => 'ca-app-pub-3940256099942544/1033173712',
    ];

    private const DEFAULTS = [
        self::PREMIUM => ['locked' => true],
        self::REFERRAL => [
            'enabled' => false,
            'reward_on' => self::ON_PAYMENT,
            'reward_kind' => NaijaKitchenCoupon::DAYS,
            'reward_value' => 7,
            'friend_kind' => NaijaKitchenCoupon::PERCENT,
            'friend_value' => 10,
            'valid_days' => 60,
            'max_rewards' => 20,
            'app_link' => null,
        ],
        self::ADS => [
            'enabled' => false,
            'test_mode' => true,
            'app_id' => null,
            'banner_id' => null,
            'interstitial_id' => null,
            'every' => 5,
            'gap_minutes' => 5,
        ],
        self::UPDATES => ['oldest' => null],
    ];

    /**
     * @return array<string, mixed>
     */
    public function get(string $section): array
    {
        return [...self::DEFAULTS[$section], ...array_intersect_key(Setting::get("naija_kitchen.{$section}", []) ?? [], self::DEFAULTS[$section])];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(string $section, array $values): void
    {
        Setting::set("naija_kitchen.{$section}", [...$this->get($section), ...$values], 'json', 'naija_kitchen');
    }

    /**
     * The oldest Android version code that may still be used, or null when nobody has to update.
     */
    public function oldestApp(): ?int
    {
        return $this->get(self::UPDATES)['oldest'];
    }

    /**
     * The advert settings the app follows, or null when there is nothing to show.
     *
     * @return array<string, mixed>|null
     */
    public function adsForApp(): ?array
    {
        $ads = $this->get(self::ADS);

        if (! $ads['enabled']) {
            return null;
        }

        $ids = $ads['test_mode']
            ? array_filter([...self::TEST_ADS, 'interstitial_id' => $ads['every'] > 0 ? self::TEST_ADS['interstitial_id'] : null])
            : array_filter(array_intersect_key($ads, self::TEST_ADS));

        if (! isset($ids['app_id']) || count($ids) < 2) {
            return null;
        }

        return [
            'app_id' => $ids['app_id'],
            'banner' => $ids['banner_id'] ?? null,
            'interstitial' => $ads['every'] > 0 ? ($ids['interstitial_id'] ?? null) : null,
            'every' => $ads['every'],
            'gap' => $ads['gap_minutes'],
        ];
    }
}
