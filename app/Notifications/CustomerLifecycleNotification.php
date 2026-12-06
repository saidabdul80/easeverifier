<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerLifecycleNotification extends Notification
{
    public function __construct(public string $kind) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting('Hello '.$notifiable->name.',')->salutation('The EaseVerifier team');

        return match ($this->kind) {
            'welcome' => $mail->subject('Welcome to EaseVerifier')
                ->line('Your account is ready. Choose a verification service, fund your wallet, and run your first dashboard check.')
                ->line('For API integration, submit your KYC for admin approval before using test or live API keys.')
                ->action('Explore verification services', route('customer.verification.index')),
            'kyc_submitted' => $mail->subject('We received your EaseVerifier KYC')
                ->line('Your KYC submission is awaiting admin review. We will email you when a decision is available.')
                ->line('API access remains locked until approval. You can view your submission in your account.')
                ->action('View KYC status', route('customer.kyc.index')),
            'kyc_approved' => $mail->subject('Your EaseVerifier KYC is approved')
                ->line('Your KYC has been approved. You can now create live API keys and use the API.')
                ->line('Fund your wallet before making paid verification requests.')
                ->action('Set up your API keys', route('customer.api.index')),
            'kyc_rejected' => $mail->subject('Your EaseVerifier KYC needs changes')
                ->line('Please sign in to read the review feedback, correct your details, and resubmit your KYC.')
                ->line('The feedback and your documents remain available in your account.')
                ->action('Review KYC feedback', route('customer.kyc.index')),
            default => $this->reminder($mail, $notifiable),
        };
    }

    private function reminder(MailMessage $mail, object $notifiable): MailMessage
    {
        $mail->subject('Need help getting started with EaseVerifier?')
            ->line('Your account is ready when you need it. Here is a next step to help you complete your first verification.');

        if ($notifiable->customer->kycStatus() === 'rejected') {
            return $mail->line('Your KYC needs changes. Read the review feedback and resubmit to continue with API setup.')
                ->action('Review KYC feedback', route('customer.kyc.index'));
        }

        if (($notifiable->wallet?->total_balance ?? 0) <= 0) {
            return $mail->line('Choose the service you need and check its price. Add enough funds to your wallet to run a dashboard verification.')
                ->line('API integration also requires approved KYC.')
                ->action('View verification services', route('customer.verification.index'));
        }

        return $mail->line('Your wallet has funds. Choose a service to run your first dashboard verification.')
            ->line('If you need API access, check your KYC status and API setup in your account.')
            ->action('Start a verification', route('customer.verification.index'));
    }
}
