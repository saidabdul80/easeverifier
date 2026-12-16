<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A stretch of Premium time, whether bought, from a coupon or given by an admin.
 */
class NaijaKitchenSubscription extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenSubscriptionFactory> */
    use HasFactory;

    public const PAID = 'paid';

    public const COUPON = 'coupon';

    public const ADMIN = 'admin';

    protected $fillable = ['naija_kitchen_user_id', 'naija_kitchen_payment_id', 'source', 'label', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }
}
