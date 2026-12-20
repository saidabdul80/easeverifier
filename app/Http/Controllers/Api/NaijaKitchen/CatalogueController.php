<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Services\NaijaKitchen\KitchenSettings;
use App\Services\NaijaKitchen\RecipeCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    /**
     * The recipes, or just "nothing changed" when the app already has this version. Either way it carries the
     * oldest app version that may still be used, as every phone asks here when it opens, signed in or not.
     */
    public function __invoke(Request $request, RecipeCatalogue $catalogue, KitchenSettings $settings): JsonResponse
    {
        $content = $catalogue->get();

        return response()->json(['success' => true, 'data' => [
            'oldest_app' => $settings->oldestApp(),
            ...($request->query('version') === $content['version']
                ? ['changed' => false, 'version' => $content['version']]
                : ['changed' => true, ...$content]),
        ]]);
    }
}
