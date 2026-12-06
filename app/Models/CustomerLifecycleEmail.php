<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerLifecycleEmail extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerLifecycleEmailFactory> */
    use HasFactory;

    public const KINDS = ['welcome', 'onboarding_day_1', 'onboarding_day_7', 'kyc_submitted', 'kyc_approved', 'kyc_rejected'];

    public const MAX_ATTEMPTS = 8;

    protected $fillable = ['user_id', 'kyc_submission_id', 'kind', 'deduplication_key', 'queued_at', 'sent_at', 'cancelled_at', 'attempts', 'failed_at'];

    protected function casts(): array
    {
        return ['queued_at' => 'datetime', 'sent_at' => 'datetime', 'cancelled_at' => 'datetime', 'attempts' => 'integer', 'failed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kycSubmission(): BelongsTo
    {
        return $this->belongsTo(CustomerKycSubmission::class);
    }
}
