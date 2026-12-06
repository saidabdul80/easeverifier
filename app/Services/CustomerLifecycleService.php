<?php

namespace App\Services;

use App\Jobs\SendCustomerLifecycleEmail;
use App\Models\CustomerKycSubmission;
use App\Models\CustomerLifecycleEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class CustomerLifecycleService
{
    public function record(User $user, string $kind, ?CustomerKycSubmission $submission = null): void
    {
        if (! in_array($kind, CustomerLifecycleEmail::KINDS, true)) {
            throw new InvalidArgumentException('Unknown customer email kind.');
        }

        try {
            $email = CustomerLifecycleEmail::query()->firstOrCreate([
                'user_id' => $user->id,
                'deduplication_key' => $kind.($submission ? ':'.$submission->id : ''),
            ], [
                'kind' => $kind,
                'kyc_submission_id' => $submission?->id,
            ]);

            DB::afterCommit(fn () => $this->dispatch($email));
        } catch (Throwable $exception) {
            Log::error('Unable to schedule customer email.', ['user_id' => $user->id, 'kind' => $kind, 'exception' => $exception::class]);
        }
    }

    public function scheduleReminders(): void
    {
        User::role('customer')
            ->where('is_active', true)
            ->whereBetween('created_at', [now()->subDays(14), now()->subDay()])
            ->whereHas('customer')
            ->whereDoesntHave('verificationRequests', fn (Builder $query) => $query->where('status', 'completed')->where('amount_charged', '>', 0))
            ->whereDoesntHave('resultPinOrders', fn (Builder $query) => $query->where('status', 'completed'))
            ->with('customer.latestKycSubmission')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    if ($user->customer->kycStatus() === 'pending') {
                        continue;
                    }

                    $kind = $user->created_at->lte(now()->subDays(7)) ? 'onboarding_day_7' : 'onboarding_day_1';
                    $this->record($user, $kind);
                }
            });
    }

    public function dispatchPending(): void
    {
        CustomerLifecycleEmail::query()
            ->whereNull('sent_at')->whereNull('cancelled_at')->whereNull('failed_at')
            ->where(fn (Builder $query) => $query->whereNull('queued_at')->orWhere('queued_at', '<=', now()->subHour()))
            ->chunkById(100, function ($emails): void {
                foreach ($emails as $email) {
                    $this->dispatch($email);
                }
            });
    }

    public function shouldSend(CustomerLifecycleEmail $email): bool
    {
        $user = $email->user;
        if (! $user?->is_active || ! $user->isCustomer() || ! $user->customer || blank($user->email)) {
            return false;
        }

        if (str_starts_with($email->kind, 'onboarding_')) {
            return $user->created_at->gte(now()->subDays(14))
                && ($email->kind !== 'onboarding_day_1' || $user->created_at->gt(now()->subDays(7)))
                && $user->customer->kycStatus() !== 'pending'
                && ! $user->verificationRequests()->where('status', 'completed')->where('amount_charged', '>', 0)->exists()
                && ! $user->resultPinOrders()->where('status', 'completed')->exists();
        }

        if (str_starts_with($email->kind, 'kyc_')) {
            $submission = $email->kycSubmission;

            return $submission !== null
                && $submission->customer_id === $user->customer->id
                && $user->customer->latestKycSubmission?->id === $submission->id
                && $user->customer->kycStatus() === ($email->kind === 'kyc_submitted' ? 'pending' : substr($email->kind, 4));
        }

        return $user->created_at->gte(now()->subDays(14));
    }

    private function dispatch(CustomerLifecycleEmail $email): void
    {
        try {
            $claimed = CustomerLifecycleEmail::query()->whereKey($email->id)
                ->whereNull('sent_at')->whereNull('cancelled_at')->whereNull('failed_at')
                ->where(fn (Builder $query) => $query->whereNull('queued_at')->orWhere('queued_at', '<=', now()->subHour()))
                ->update(['queued_at' => now()]);

            if ($claimed) {
                SendCustomerLifecycleEmail::dispatch($email->id)->afterCommit();
            }
        } catch (Throwable $exception) {
            Log::error('Unable to queue customer email.', ['email_id' => $email->id, 'exception' => $exception::class]);

            try {
                CustomerLifecycleEmail::query()->whereKey($email->id)->update(['queued_at' => null]);
            } catch (Throwable) {
            }
        }
    }
}
