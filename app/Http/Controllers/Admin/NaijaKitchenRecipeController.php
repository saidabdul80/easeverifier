<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\SaveRecipePhotoRequest;
use App\Http\Requests\NaijaKitchen\SaveRecipeRequest;
use App\Http\Requests\NaijaKitchen\UpdateIngredientRequest;
use App\Models\NaijaKitchenIngredient;
use App\Models\NaijaKitchenRecipe;
use App\Services\NaijaKitchen\PushNotifications;
use App\Services\NaijaKitchen\RecipeEditor;
use App\Services\NaijaKitchen\RecipePhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class NaijaKitchenRecipeController extends Controller
{
    private const RECIPES_TAB = '/admin/naija-kitchen?tab=recipes';

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(SaveRecipeRequest $request, RecipeEditor $editor): RedirectResponse
    {
        $recipe = $editor->save($request->validated());

        return redirect(self::RECIPES_TAB)->with('success', $this->savedMessage($recipe).$this->announce($request, $recipe, null, null));
    }

    public function edit(NaijaKitchenRecipe $recipe): Response
    {
        return $this->form($recipe);
    }

    public function update(SaveRecipeRequest $request, NaijaKitchenRecipe $recipe, RecipeEditor $editor): RedirectResponse
    {
        [$wasStatus, $hadVideo] = [$recipe->status, $recipe->video];
        $editor->save($request->validated(), $recipe);

        return redirect(self::RECIPES_TAB)->with('success', $this->savedMessage($recipe).$this->announce($request, $recipe, $wasStatus, $hadVideo));
    }

    /**
     * Only drafts can be deleted. Published recipes are on people's phones and in their timetables, so they are hidden instead.
     */
    public function destroy(NaijaKitchenRecipe $recipe): RedirectResponse
    {
        if ($recipe->status !== NaijaKitchenRecipe::DRAFT) {
            return back()->with('error', 'Only drafts can be deleted. Hide this recipe instead.');
        }

        $recipe->delete();

        return redirect(self::RECIPES_TAB)->with('success', 'Draft deleted.');
    }

    public function storePhoto(SaveRecipePhotoRequest $request, NaijaKitchenRecipe $recipe, RecipePhotos $photos): RedirectResponse
    {
        try {
            $photos->replace($recipe, $request->file('photo'), $request->input('credit'));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Photo saved. Phones pick it up the next time they are online.');
    }

    public function destroyPhoto(NaijaKitchenRecipe $recipe, RecipePhotos $photos): RedirectResponse
    {
        $photos->remove($recipe);

        return back()->with('success', 'Photo removed. The app goes back to its own photo or icon.');
    }

    public function updateIngredient(UpdateIngredientRequest $request, NaijaKitchenIngredient $ingredient): RedirectResponse
    {
        $ingredient->update($request->validated());

        return back()->with('success', "{$ingredient->name} saved.");
    }

    private function form(?NaijaKitchenRecipe $recipe): Response
    {
        return Inertia::render('Admin/NaijaKitchen/RecipeForm', [
            'recipe' => $recipe,
            'photoUrl' => $recipe?->photo ? url("/api/naija-kitchen/v1/photos/{$recipe->photo}.webp") : null,
            'categories' => NaijaKitchenRecipe::CATEGORIES,
            'ingredients' => $this->ingredients(),
        ]);
    }

    /**
     * Ingredients with the swaps that other recipes most often give them.
     *
     * @return Collection<int, array{name: string, is_basic: bool, swaps: array<int, string>}>
     */
    private function ingredients(): Collection
    {
        $usualSwaps = NaijaKitchenRecipe::query()->pluck('items')->flatten(1)->whereNotNull('s')->groupBy('n')
            ->map(fn (Collection $items): array => $items->groupBy(fn (array $item): string => json_encode($item['s']))->sortByDesc->count()->first()->first()['s']);

        return NaijaKitchenIngredient::query()->orderBy('name')->get(['name', 'is_basic'])
            ->map(fn (NaijaKitchenIngredient $ingredient): array => [...$ingredient->only(['name', 'is_basic']), 'swaps' => $usualSwaps[$ingredient->name] ?? []]);
    }

    /**
     * Tells every phone about a new video, a newly published recipe, or else changes to one already in the app, when the
     * admin ticked "Send a notification". The message says to open the recipe, and the app fetches the latest recipes first.
     */
    private function announce(SaveRecipeRequest $request, NaijaKitchenRecipe $recipe, ?string $wasStatus, ?string $hadVideo): string
    {
        $newVideo = $recipe->video && $recipe->video !== $hadVideo;
        $newRecipe = $wasStatus === null || $wasStatus === NaijaKitchenRecipe::DRAFT; // not a hidden one shown again
        if (! $request->boolean('notify') || $recipe->status !== NaijaKitchenRecipe::PUBLISHED) {
            return '';
        }

        $push = app(PushNotifications::class);
        if (! $push->ready()) {
            return ' No notification was sent: Firebase isn\'t set up on the server yet.';
        }

        $name = trim(preg_replace('/\s*\(.*$/', '', $recipe->title)) ?: $recipe->title;
        $open = ['open' => $recipe->recipe_id, 'refresh' => 'recipes'];
        $sent = match (true) {
            $newVideo => $push->toEveryone("New video: {$name}", 'Watch how it\'s made, step by step, in Naija Kitchen.', PushNotifications::VIDEOS, $open),
            $newRecipe => $push->toEveryone("New recipe: {$name}", Str::limit((string) $recipe->about, 180) ?: 'See how to make it in Naija Kitchen.', PushNotifications::NEWS, $open),
            default => $push->toEveryone("Updated recipe: {$name}", 'We\'ve improved this recipe. Tap to see what\'s new.', PushNotifications::NEWS, $open),
        };

        return $sent ? ' Everyone with the app was sent a notification.' : ' The notification couldn\'t be sent. Save again with the box ticked to retry.';
    }

    private function savedMessage(NaijaKitchenRecipe $recipe): string
    {
        return match ($recipe->status) {
            NaijaKitchenRecipe::PUBLISHED => "{$recipe->title} is published. Phones get it the next time they are online.",
            NaijaKitchenRecipe::HIDDEN => "{$recipe->title} is hidden. Timetables that already use it keep working.",
            default => "{$recipe->title} is saved as a draft.",
        };
    }
}
