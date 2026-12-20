<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenEvent;
use App\Models\NaijaKitchenFeedback;
use App\Models\NaijaKitchenIngredient;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenPlan;
use App\Models\NaijaKitchenReaction;
use App\Models\NaijaKitchenRecipe;
use App\Models\NaijaKitchenSubscription;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\KitchenSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class NaijaKitchenController extends Controller
{
    private const TABS = ['users', 'recipes', 'ingredients', 'feedback', 'premium', 'coupons', 'ads', 'updates'];

    private const CHART_DAYS = 30;

    public function index(Request $request, KitchenSettings $settings): Response
    {
        $tab = in_array($request->input('tab'), self::TABS, true) ? $request->input('tab') : 'users';

        return Inertia::render('Admin/NaijaKitchen/Index', [
            'tab' => $tab,
            'stats' => $this->stats(),
            'activity' => $this->dailyActiveUsers(),
            'users' => $tab === 'users' ? $this->users($request) : null,
            'recipes' => $tab === 'recipes' ? $this->recipes() : null,
            'ingredients' => $tab === 'ingredients' ? $this->ingredients() : null,
            'ingredientGroups' => NaijaKitchenIngredient::GROUPS,
            'feedback' => $tab === 'feedback' ? $this->feedback($request) : null,
            'premium' => $tab === 'premium' ? $this->premium($settings) : null,
            'coupons' => $tab === 'coupons' ? $this->coupons($request, $settings) : null,
            'ads' => $tab === 'ads' ? $settings->get(KitchenSettings::ADS) : null,
            'updates' => $tab === 'updates' ? $settings->get(KitchenSettings::UPDATES) : null,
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
            'subscriptions' => $naijaKitchenUser->subscriptions()->latest('id')->get(['id', 'source', 'label', 'starts_at', 'ends_at']),
            'invited' => NaijaKitchenUser::query()->where('referred_by_id', $naijaKitchenUser->id)->count(),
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
     * Every recipe with how people use it, most viewed first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function recipes(): Collection
    {
        $usage = NaijaKitchenEvent::query()
            ->selectRaw('recipe_id, SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as views, SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as cooked', [NaijaKitchenEvent::RECIPE_VIEW, NaijaKitchenEvent::RECIPE_COOKED])
            ->whereNotNull('recipe_id')
            ->groupBy('recipe_id')
            ->toBase()->get()->keyBy('recipe_id');

        $reactions = NaijaKitchenReaction::query()
            ->selectRaw('recipe_id, SUM(CASE WHEN liked THEN 1 ELSE 0 END) as likes, AVG(rating) as average, COUNT(rating) as ratings')
            ->groupBy('recipe_id')
            ->toBase()->get()->keyBy('recipe_id');

        return NaijaKitchenRecipe::query()->orderBy('title')->get(['id', 'recipe_id', 'title', 'category', 'status'])
            ->map(fn (NaijaKitchenRecipe $recipe): array => [
                ...$recipe->only(['id', 'recipe_id', 'title', 'category', 'status']),
                'views' => (int) ($usage[$recipe->recipe_id]->views ?? 0),
                'cooked' => (int) ($usage[$recipe->recipe_id]->cooked ?? 0),
                'likes' => (int) ($reactions[$recipe->recipe_id]->likes ?? 0),
                'average' => isset($reactions[$recipe->recipe_id]->average) ? round((float) $reactions[$recipe->recipe_id]->average, 1) : null,
                'ratings' => (int) ($reactions[$recipe->recipe_id]->ratings ?? 0),
            ])->sortByDesc('views')->values();
    }

    /**
     * Every ingredient with the number of recipes that use it.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function ingredients(): Collection
    {
        $uses = NaijaKitchenRecipe::query()->pluck('items')->flatten(1)->countBy('n');

        return NaijaKitchenIngredient::query()->orderBy('name')->get(['id', 'name', 'group', 'keeps_days', 'is_basic'])
            ->map(fn (NaijaKitchenIngredient $ingredient): array => [...$ingredient->toArray(), 'recipes' => $uses[$ingredient->name] ?? 0]);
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

    /**
     * @return array<string, mixed>
     */
    private function premium(KitchenSettings $settings): array
    {
        $paid = NaijaKitchenPayment::query()->where('status', NaijaKitchenPayment::PAID);

        return [
            'settings' => $settings->get(KitchenSettings::PREMIUM),
            'plans' => NaijaKitchenPlan::query()->orderByDesc('is_active')->orderBy('price')->get(),
            'subscribers' => NaijaKitchenSubscription::query()->where('ends_at', '>', now())->distinct()->count('naija_kitchen_user_id'),
            'income_this_month' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'income_total' => (int) (clone $paid)->sum('amount'),
            'to_review' => NaijaKitchenPayment::query()->where('status', NaijaKitchenPayment::REVIEW)->count(),
            'payments' => NaijaKitchenPayment::query()->with('user:id,name,email')->latest('id')->paginate(20)->withQueryString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function coupons(Request $request, KitchenSettings $settings): array
    {
        $search = trim((string) $request->input('search', ''));

        return [
            'list' => NaijaKitchenCoupon::query()
                ->with(['plan:id,name', 'owner:id,name'])
                ->withCount('redemptions')
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nestedQuery) => $nestedQuery
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")))
                ->latest('id')->paginate(20)->withQueryString(),
            'plans' => NaijaKitchenPlan::query()->orderBy('price')->get(['id', 'name']),
            'referral' => $settings->get(KitchenSettings::REFERRAL),
            'joined' => NaijaKitchenUser::query()->whereNotNull('referred_by_id')->count(),
            'made' => $request->session()->get('kitchenCodes'),
        ];
    }

    private function withUsageCounts(Builder $query): Builder
    {
        return $query->withMax('subscriptions as premium_until', 'ends_at')->withCount([
            'events as opens_count' => fn (Builder $events) => $events->where('type', NaijaKitchenEvent::APP_OPEN),
            'events as views_count' => fn (Builder $events) => $events->where('type', NaijaKitchenEvent::RECIPE_VIEW),
            'reactions as likes_count' => fn (Builder $reactions) => $reactions->where('liked', true),
            'reactions as ratings_count' => fn (Builder $reactions) => $reactions->whereNotNull('rating'),
            'feedback',
        ]);
    }
}
