<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * AshMirror's privacy policy, which Google Play and AdMob ask for and the app links to.
 */
class AshMirrorPrivacyController extends Controller
{
    /** When the privacy policy last changed. */
    private const UPDATED = '19 December 2026';

    public function __invoke(): View
    {
        return view('ash-mirror.privacy', [
            'publisher' => config('services.ash_mirror.publisher'),
            'email' => config('services.ash_mirror.support_email'),
            'updated' => self::UPDATED,
        ]);
    }
}
