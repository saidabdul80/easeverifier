<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NaijaKitchenEvent;
use App\Models\NaijaKitchenFeedback;
use App\Models\NaijaKitchenReaction;
use App\Models\NaijaKitchenUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class NaijaKitchenController extends Controller
{
    private const TABS = ['users', 'recipes', 'feedback'];

    private const CHART_DAYS = 30;

    public function index(Request $request): Response
    {
        $tab = in_array($request->input('tab'), self::TABS, true) ? $request->input('tab') : 'users';

        return Inertia::render('Admin/NaijaKitchen/Index', [
            'tab' => $tab,
            'stats' => $this->stats(),
            'activity' => $this->dailyActiveUsers(),
            'users' => $tab === 'users' ? $this->users($request) : null,
            'recipes' => $tab === 'recipes' ? $this->recipes() : null,
            'feedback' => $tab === 'feedback' ? $this->feedback($request) : null,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function show(NaijaKitchenUser $naijaKitchenUser): Response
    {
        return Inertia::render('Admin/NaijaKitchen/Show', [
            'kitchenUser' => $this->withUsageCounts(NaijaKitchenUser::query())->findOrFail($naijaKitchenUser->id),
            'reactions' => $naijaKitchenUser->reactions()->latest('updated_at')->get(),
            'feedback' => $naijaKitchenUser->feedback()->latest()->get(),
            'events' => $naijaKitchenUser->events()->latest('occurred_at')->limit(50)->get(['id', 'type', 'recipe_title', 'occurred_at']),
        ]);
    }

    public function toggleFeedback(NaijaKitchenFeedback $feedback): RedirectResponse
    {
        $feedback->update(['reviewed_at' => $feedback->reviewed_at ? null : now()]);

        return back();
    }

    /**
     * @return array<string, int|float|null>
     */
    private function stats(): array
    {
        $averageRating = NaijaKitchenReaction::query()->avg('rating');

        return [
            'users' => NaijaKitchenUser::query()->count(),
            'new_this_week' => NaijaKitchenUser::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'active_this_week' => NaijaKitchenUser::query()->where('last_seen_at', '>=', now()->subDays(7))->count(),
            'likes' => NaijaKitchenReaction::query()->where('liked', true)->count(),
            'average_rating' => $averageRating === null ? null : round((float) $averageRating, 1),
            'ratings' => NaijaKitchenReaction::query()->whereNotNull('rating')->count(),
            'new_feedback' => NaijaKitchenFeedback::query()->whereNull('reviewed_at')->count(),
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function dailyActiveUsers(): array
    {
        $firstDay = now()->subDays(self::CHART_DAYS - 1)->startOfDay();

        $countsByDay = NaijaKitchenEvent::query()
            ->selectRaw('DATE(occurred_at) as day, COUNT(DISTINCT naija_kitchen_user_id) as total')
            ->where('occurred_at', '>=', $firstDay)
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day');

        $days = collect(range(0, self::CHART_DAYS - 1))->map(fn (int $offset) => $firstDay->copy()->addDays($offset));

        return [
            'labels' => $days->map(fn ($day): string => $day->format('j M'))->all(),
            'values' => $days->map(fn ($day): int => (int) ($countsByDay[$day->toDateString()] ?? 0))->all(),
        ];
    }

    private function users(Request $request): LengthAwarePaginator
    {
        $search = trim((string) $request->input('search', ''));

        return $this->withUsageCounts(NaijaKitchenUser::query())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nestedQuery) => $nestedQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderByDesc('last_seen_at')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function recipes(): Collection
    {
        $views = NaijaKitchenEvent::query()
            ->selectRaw('recipe_id, MAX(recipe_title) as title, COUNT(*) as views')
            ->where('type', NaijaKitchenEvent::RECIPE_VIEW)
            ->whereNotNull('recipe_id')
            ->groupBy('recipe_id')
            ->toBase()->get()->keyBy('recipe_id');

        $reactions = NaijaKitchenReaction::query()
            ->selectRaw('recipe_id, MAX(recipe_title) as title, SUM(CASE WHEN liked THEN 1 ELSE 0 END) as likes, AVG(rating) as average, COUNT(rating) as ratings')
            ->groupBy('recipe_id')
            ->toBase()->get()->keyBy('recipe_id');

        return $views->keys()->merge($reactions->keys())->unique()->map(fn (string $recipeId): array => [
            'recipe_id' => $recipeId,
            'title' => $reactions[$recipeId]->title ?? $views[$recipeId]->title ?? $recipeId,
            'views' => (int) ($views[$recipeId]->views ?? 0),
            'likes' => (int) ($reactions[$recipeId]->likes ?? 0),
            'average' => isset($reactions[$recipeId]->average) ? round((float) $reactions[$recipeId]->average, 1) : null,
            'ratings' => (int) ($reactions[$recipeId]->ratings ?? 0),
        ])->sortByDesc('views')->values();
    }

    private function feedback(Request $request): LengthAwarePaginator
    {
        return NaijaKitchenFeedback::query()
            ->with('user:id,name,email')
            ->when($request->input('status') === 'new', fn (Builder $query) => $query->whereNull('reviewed_at'))
            ->when($request->input('status') === 'reviewed', fn (Builder $query) => $query->whereNotNull('reviewed_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }

    private function withUsageCounts(Builder $query): Builder
    {
        return $query->withCount([
            'events as opens_count' => fn (Builder $events) => $events->where('type', NaijaKitchenEvent::APP_OPEN),
            'events as views_count' => fn (Builder $events) => $events->where('type', NaijaKitchenEvent::RECIPE_VIEW),
            'reactions as likes_count' => fn (Builder $reactions) => $reactions->where('liked', true),
            'reactions as ratings_count' => fn (Builder $reactions) => $reactions->whereNotNull('rating'),
            'feedback',
        ]);
    }
}
