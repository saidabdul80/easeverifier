<?php

namespace App\Console\Commands;

use App\Services\CustomerLifecycleService;
use Illuminate\Console\Command;

class SendCustomerOnboardingReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'customers:send-onboarding-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Queue onboarding reminders and retry pending customer emails';

    /**
     * Execute the console command.
     */
    public function handle(CustomerLifecycleService $lifecycle): int
    {
        $lifecycle->scheduleReminders();
        $lifecycle->dispatchPending();

        $this->info('Customer email scheduling completed.');

        return self::SUCCESS;
    }
}
