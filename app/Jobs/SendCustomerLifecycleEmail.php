<?php

namespace App\Jobs;

use App\Models\CustomerLifecycleEmail;
use App\Notifications\CustomerLifecycleNotification;
use App\Services\CustomerLifecycleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendCustomerLifecycleEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 60;

    public function __construct(public int $emailId)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('customer-email:'.$this->emailId))->releaseAfter(60)->expireAfter(120)];
    }

    public function handle(CustomerLifecycleService $lifecycle): void
    {
        $email = CustomerLifecycleEmail::query()->with(['user.customer.latestKycSubmission', 'kycSubmission'])->find($this->emailId);
        if (! $email || $email->sent_at || $email->cancelled_at || $email->failed_at) {
            return;
        }

        if (! $lifecycle->shouldSend($email)) {
            $email->update(['cancelled_at' => now()]);

            return;
        }

        if ($email->attempts >= CustomerLifecycleEmail::MAX_ATTEMPTS) {
            $email->update(['failed_at' => now()]);

            return;
        }

        $email->increment('attempts');
        $email->user->notifyNow(new CustomerLifecycleNotification($email->kind));
        $email->update(['sent_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        $email = CustomerLifecycleEmail::query()->find($this->emailId);
        $email?->update(['queued_at' => null, 'failed_at' => $email->attempts >= CustomerLifecycleEmail::MAX_ATTEMPTS ? now() : null]);
        Log::error('Customer email delivery failed.', ['email_id' => $this->emailId, 'exception' => $exception ? $exception::class : null]);
    }
}
