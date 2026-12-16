<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Services\NaijaKitchen\RecipePhotos;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves dish photos. A name is never reused, so phones may keep each one for a year.
 */
class PhotoController extends Controller
{
    public function __invoke(string $file): BinaryFileResponse
    {
        $path = RecipePhotos::path($file);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
