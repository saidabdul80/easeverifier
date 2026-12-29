<?php

namespace App\Http\Controllers\Api\NaijaKitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\NaijaKitchen\SaveBoardRequest;
use App\Models\NaijaKitchenBoard;
use App\Models\NaijaKitchenBoardCode;
use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\PremiumAccess;
use App\Services\NaijaKitchen\PushNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Timetables and shopping lists shared between people. The owner can always change
 * theirs; the people it is shared with can see it, and change it if they have Premium.
 */
class ShareController extends Controller
{
    public function __construct(private PremiumAccess $premium) {}

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $canEdit = ! $this->premium->locked($user);

        return response()->json(['success' => true, 'data' => [
            'mine' => $user->boards()->with(['members:id,name,email', 'changedBy:id,name'])->get()->map(fn (NaijaKitchenBoard $board): array => $this->present($board, $user, true)),
            'shared' => $user->sharedBoards()->with(['owner:id,name', 'changedBy:id,name'])->get()->map(fn (NaijaKitchenBoard $board): array => $this->present($board, $user, $canEdit)),
        ]]);
    }

    /**
     * Start sharing a timetable or list. What the owner has now becomes the shared copy,
     * unless a shared copy already exists. Someone has one timetable but many lists, told apart by the app's ref.
     */
    public function start(SaveBoardRequest $request, string $kind): JsonResponse
    {
        $user = $this->user($request);
        $ref = $kind === NaijaKitchenBoard::LIST ? (string) $request->input('ref') : '';
        $lists = $user->boards()->where('kind', NaijaKitchenBoard::LIST);

        if ($ref !== '' && (clone $lists)->count() >= NaijaKitchenBoard::MAX_LISTS && (clone $lists)->where('ref', $ref)->doesntExist()) {
            return response()->json(['success' => false, 'message' => 'You can share up to '.NaijaKitchenBoard::MAX_LISTS.' lists. Stop sharing one you no longer need.'], 422);
        }

        $board = $user->boards()->firstOrCreate(['kind' => $kind, 'ref' => $ref], ['data' => $request->input('data'), 'version' => 1, 'changed_by_id' => $user->id]);

        return response()->json(['success' => true, 'data' => $this->present($board->load('members:id,name,email'), $user, true)], $board->wasRecentlyCreated ? 201 : 200);
    }

    public function update(SaveBoardRequest $request, NaijaKitchenBoard $board): JsonResponse
    {
        $user = $this->user($request);
        $owner = $board->isOwnedBy($user);
        $this->mustSee($board, $user);

        if (! $owner && $this->premium->locked($user)) {
            return response()->json(['success' => false, 'message' => 'Get Premium to make changes to a shared '.($board->kind === NaijaKitchenBoard::PLAN ? 'timetable.' : 'list.')], 403);
        }

        $saved = DB::transaction(function () use ($request, $board, $user): ?NaijaKitchenBoard {
            $fresh = NaijaKitchenBoard::query()->whereKey($board->id)->lockForUpdate()->firstOrFail();

            if ($request->filled('version') && (int) $request->input('version') !== $fresh->version) {
                return null;
            }

            $fresh->update(['data' => $request->input('data'), 'version' => $fresh->version + 1, 'changed_by_id' => $user->id]);

            return $fresh;
        });

        if (! $saved) {
            return response()->json([
                'success' => false,
                'message' => 'Someone changed this a moment ago. Here is the latest.',
                'data' => $this->present($board->refresh()->load(['owner:id,name', 'changedBy:id,name']), $user, true),
            ], 409);
        }

        $this->tellOthers($saved, $user);

        return response()->json(['success' => true, 'data' => $this->present($saved->load(['owner:id,name', 'changedBy:id,name']), $user, true)]);
    }

    public function addMember(Request $request, NaijaKitchenBoard $board): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($board->isOwnedBy($user), 404);
        $request->validate(['email' => ['required', 'email', 'max:190']], ['email.email' => 'Type a full email address.']);

        $person = NaijaKitchenUser::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($request->input('email')))])->first();

        if (! $person) {
            return response()->json(['success' => false, 'message' => 'Nobody uses Naija Kitchen with that email yet. Ask them to sign in to the app first, or let them scan your code.'], 422);
        }

        return $this->join($board, $person, $user);
    }

    public function code(Request $request, NaijaKitchenBoard $board): JsonResponse
    {
        abort_unless($board->isOwnedBy($this->user($request)), 404);
        $code = $board->liveCode();

        return response()->json(['success' => true, 'data' => ['code' => $code->code, 'expires_at' => $code->expires_at->toIso8601String()]]);
    }

    public function redeem(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:40']]);
        $text = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('code')));
        $code = NaijaKitchenBoardCode::query()->where('code', substr($text, -8))->where('expires_at', '>', now())->with('board.owner')->first();

        if (! $code) {
            return response()->json(['success' => false, 'message' => 'That code has run out or is wrong. Ask for a new one.'], 422);
        }

        $user = $this->user($request);

        if ($code->board->isOwnedBy($user)) {
            return response()->json(['success' => false, 'message' => 'That is your own code. Let someone else scan it.'], 422);
        }

        return $this->join($code->board, $user, $user);
    }

    /**
     * The owner takes someone off, or someone leaves a board shared with them.
     */
    public function removeMember(Request $request, NaijaKitchenBoard $board, NaijaKitchenUser $member): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($board->isOwnedBy($user) || $member->is($user), 404);
        $board->members()->detach($member->id);

        return response()->json(['success' => true]);
    }

    /**
     * Stop seeing a board someone shared with you.
     */
    public function leave(Request $request, NaijaKitchenBoard $board): JsonResponse
    {
        $board->members()->detach($this->user($request)->id);

        return response()->json(['success' => true]);
    }

    /**
     * Stop sharing altogether. The owner keeps their own copy on their phone.
     */
    public function destroy(Request $request, NaijaKitchenBoard $board): JsonResponse
    {
        abort_unless($board->isOwnedBy($this->user($request)), 404);
        $board->delete();

        return response()->json(['success' => true]);
    }

    private function join(NaijaKitchenBoard $board, NaijaKitchenUser $person, NaijaKitchenUser $user): JsonResponse
    {
        if ($board->isOwnedBy($person)) {
            return response()->json(['success' => false, 'message' => 'That is your own email.'], 422);
        }

        if (! $board->members()->whereKey($person->id)->exists()) {
            if ($board->members()->count() >= NaijaKitchenBoard::MAX_MEMBERS) {
                return response()->json(['success' => false, 'message' => 'You can share with up to '.NaijaKitchenBoard::MAX_MEMBERS.' people.'], 422);
            }

            $board->members()->attach($person->id);

            if ($board->isOwnedBy($user)) { // when they scan a code, they are the one joining and already know
                $what = $this->label($board);
                PushNotifications::later(fn (PushNotifications $push) => $push->toUser($person, "{$user->name} shared {$what} with you",
                    'Open Naija Kitchen to see it.', PushNotifications::SHARED, ['open' => "shared:{$board->id}", 'kind' => $board->kind]));
            }
        }

        $mine = $board->isOwnedBy($user);
        $board->load($mine ? ['members:id,name,email', 'changedBy:id,name'] : ['owner:id,name', 'changedBy:id,name']);

        return response()->json(['success' => true, 'data' => $this->present($board, $user, $mine || ! $this->premium->locked($user))]);
    }

    private function mustSee(NaijaKitchenBoard $board, NaijaKitchenUser $user): void
    {
        abort_unless($board->isOwnedBy($user) || $board->members()->whereKey($user->id)->exists(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(NaijaKitchenBoard $board, NaijaKitchenUser $user, bool $canEdit): array
    {
        $mine = $board->isOwnedBy($user);

        return [
            'id' => $board->id,
            'kind' => $board->kind,
            'ref' => (string) $board->ref,
            'version' => $board->version,
            'data' => $board->data,
            'mine' => $mine,
            'can_edit' => $mine || $canEdit,
            'owner' => $mine ? null : ['name' => $board->owner?->name],
            'members' => $mine ? $board->members->map(fn (NaijaKitchenUser $member): array => ['id' => $member->id, 'name' => $member->name, 'email' => $member->email])->values() : null,
            'changed_by' => $board->changedBy?->name,
            'updated_at' => $board->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Everyone else on the board hears about a change, at most once every half hour, so a busy shopping trip isn't a stream of buzzing.
     */
    private function tellOthers(NaijaKitchenBoard $board, NaijaKitchenUser $user): void
    {
        $others = NaijaKitchenUser::query()->whereKey([$board->naija_kitchen_user_id, ...$board->members()->pluck('naija_kitchen_users.id')])->whereKeyNot($user->id)->get()
            ->filter(fn (NaijaKitchenUser $person): bool => Cache::add("naija-kitchen:push:board:{$board->id}:{$person->id}", true, now()->addMinutes(30)));

        if ($others->isEmpty()) {
            return;
        }

        $what = $this->label($board);
        PushNotifications::later(fn (PushNotifications $push) => $others->each(fn (NaijaKitchenUser $person) => $push->toUser($person, "{$user->name} changed {$what}",
            'See the latest in Naija Kitchen.', PushNotifications::SHARED, ['open' => "shared:{$board->id}", 'kind' => $board->kind])));
    }

    private function label(NaijaKitchenBoard $board): string
    {
        return $board->kind === NaijaKitchenBoard::PLAN ? 'a food timetable' : 'the shopping list "'.Str::limit((string) ($board->data['name'] ?? 'Shopping list'), 40).'"';
    }

    private function user(Request $request): NaijaKitchenUser
    {
        return $request->attributes->get('naijaKitchenUser');
    }
}
