<?php

namespace App\Services\AshMirror;

use App\Models\Setting;

/**
 * The adverts AshMirror shows, which an admin can change without publishing a new version of the app.
 */
class MirrorAds
{
    private const KEY = 'ash_mirror.ads';

    /** Google's public sample adverts. Real ones must never be used for testing. */
    private const TEST_ADS = [
        'app_id' => 'ca-app-pub-3940256099942544~3347511713',
        'banner_id' => 'ca-app-pub-3940256099942544/9214589741',
        'interstitial_id' => 'ca-app-pub-3940256099942544/1033173712',
    ];

    private const DEFAULTS = [
        'enabled' => false,
        'test_mode' => true,
        'app_id' => null,
        'banner_id' => null,
        'interstitial_id' => null,
        'every' => 3,
        'gap_minutes' => 10,
    ];

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return [...self::DEFAULTS, ...array_intersect_key(Setting::get(self::KEY, []) ?? [], self::DEFAULTS)];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values): void
    {
        Setting::set(self::KEY, [...$this->get(), ...$values], 'json', 'ash_mirror');
    }

    /**
     * The advert settings the app follows, or null when there is nothing to show.
     *
     * @return array{app_id: string, banner: string|null, interstitial: string|null, every: int, gap: int}|null
     */
    public function forApp(): ?array
    {
        $ads = $this->get();

        if (! $ads['enabled']) {
            return null;
        }

        $ids = $ads['test_mode'] ? self::TEST_ADS : $ads;
        $interstitial = $ads['every'] > 0 ? $ids['interstitial_id'] : null;

        if (! $ids['app_id'] || (! $ids['banner_id'] && ! $interstitial)) {
            return null;
        }

        return [
            'app_id' => $ids['app_id'],
            'banner' => $ids['banner_id'],
            'interstitial' => $interstitial,
            'every' => $ads['every'],
            'gap' => $ads['gap_minutes'],
        ];
    }
}
