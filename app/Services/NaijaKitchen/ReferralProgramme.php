<?php

namespace App\Services\NaijaKitchen;

use App\Models\NaijaKitchenCoupon;
use App\Models\NaijaKitchenPayment;
use App\Models\NaijaKitchenRedemption;
use App\Models\NaijaKitchenUser;
use Illuminate\Support\Facades\DB;

/**
 * People invite friends with a code. Both sides are thanked with a coupon.
 */
class ReferralProgramme
{
    /** Only new people can be referred. */
    public const JOIN_WITHIN_DAYS = 14;

    public function __construct(private KitchenSettings $settings, private CouponCodes $codes) {}

    public function findReferrer(string $code): ?NaijaKitchenUser
    {
        return $this->settings->get(KitchenSettings::REFERRAL)['enabled']
            ? NaijaKitchenUser::query()->where('referral_code', $code)->first()
            : null;
    }

    /**
     * Link a new person to the friend who invited them.
     *
     * @return NaijaKitchenCoupon|null the friend's welcome coupon, when the programme gives one
     */
    public function join(NaijaKitchenUser $user, NaijaKitchenUser $referrer): ?NaijaKitchenCoupon
    {
        if ($referrer->is($user)) {
            throw new KitchenRefusal('This is your own invite code. Share it with a friend.', 'OWN_CODE');
        }

        return DB::transaction(function () use ($user, $referrer): ?NaijaKitchenCoupon {
            $locked = NaijaKitchenUser::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! $this->canJoin($locked)) {
                throw new KitchenRefusal('Invite codes are for new people only.', 'NOT_NEW');
            }

            NaijaKitchenRedemption::record(NaijaKitchenRedemption::REFERRAL, $locked);
            $locked->update(['referred_by_id' => $referrer->id]);
            $settings = $this->settings->get(KitchenSettings::REFERRAL);

            if ($settings['reward_on'] === KitchenSettings::ON_JOINING) {
                $this->rewardFor($locked);
            }

            return $this->give($locked, $settings['friend_kind'], $settings['friend_value'], 'Welcome from a friend');
        });
    }

    /**
     * Thank whoever invited this person, once.
     */
    public function rewardFor(NaijaKitchenUser $friend): void
    {
        $settings = $this->settings->get(KitchenSettings::REFERRAL);
        $referrer = $friend->referrer()->lockForUpdate()->first();

        if (! $settings['enabled'] || ! $referrer || $friend->referral_rewarded_at) {
            return;
        }

        $friend->update(['referral_rewarded_at' => now()]);

        if ($this->joined($referrer)->whereNotNull('referral_rewarded_at')->count() <= $settings['max_rewards']) {
            $this->give($referrer, $settings['reward_kind'], $settings['reward_value'], 'Thank you for inviting a friend');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function state(NaijaKitchenUser $user): ?array
    {
        $settings = $this->settings->get(KitchenSettings::REFERRAL);

        if (! $settings['enabled']) {
            return null;
        }

        if (! $user->referral_code) {
            $user->forceFill(['referral_code' => $this->codes->unique(7)])->save();
        }

        return [
            'code' => $user->referral_code,
            'reward' => $settings['reward_value'] ? NaijaKitchenCoupon::describe($settings['reward_kind'], $settings['reward_value']) : null,
            'friend' => $settings['friend_value'] ? NaijaKitchenCoupon::describe($settings['friend_kind'], $settings['friend_value']) : null,
            'when' => $settings['reward_on'],
            'joined' => $this->joined($user)->count(),
            'link' => $settings['app_link'],
            'can_enter' => $this->canJoin($user),
        ];
    }

    private function canJoin(NaijaKitchenUser $user): bool
    {
        return ! $user->referred_by_id
            && $user->created_at->gt(now()->subDays(self::JOIN_WITHIN_DAYS))
            && ! $user->payments()->where('status', NaijaKitchenPayment::PAID)->exists()
            && ! NaijaKitchenRedemption::has(NaijaKitchenRedemption::REFERRAL, $user);
    }

    private function joined(NaijaKitchenUser $referrer): \Illuminate\Database\Eloquent\Builder
    {
        return NaijaKitchenUser::query()->where('referred_by_id', $referrer->id);
    }

    private function give(NaijaKitchenUser $user, string $kind, int $value, string $note): ?NaijaKitchenCoupon
    {
        return $value < 1 ? null : NaijaKitchenCoupon::create([
            'code' => $this->codes->unique(8),
            'kind' => $kind,
            'value' => $value,
            'naija_kitchen_user_id' => $user->id,
            'source' => 'referral',
            'max_uses' => 1,
            'expires_at' => now()->addDays($this->settings->get(KitchenSettings::REFERRAL)['valid_days']),
            'note' => $note,
        ]);
    }
}
