<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Services\NaijaKitchen\RecipeCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    /**
     * The recipes, or just "nothing changed" when the app already has this version.
     */
    public function __invoke(Request $request, RecipeCatalogue $catalogue): JsonResponse
    {
        $content = $catalogue->get();

        return response()->json(['success' => true, 'data' => $request->query('version') === $content['version']
            ? ['changed' => false, 'version' => $content['version']]
            : ['changed' => true, ...$content]]);
    }
}
