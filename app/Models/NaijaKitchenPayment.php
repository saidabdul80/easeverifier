<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Paystack checkout. The plan is copied in, so later price changes never alter what was bought.
 */
class NaijaKitchenPayment extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenPaymentFactory> */
    use HasFactory;

    public const PREFIX = 'NKP-';

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    /** Money arrived, but not the amount or currency that was asked for. */
    public const REVIEW = 'review';

    protected $fillable = [
        'naija_kitchen_user_id', 'naija_kitchen_plan_id', 'naija_kitchen_coupon_id', 'reference', 'plan_name', 'interval', 'length',
        'price', 'discount', 'amount', 'coupon_code', 'status', 'channel', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['length' => 'integer', 'price' => 'integer', 'discount' => 'integer', 'amount' => 'integer', 'paid_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenCoupon::class, 'naija_kitchen_coupon_id');
    }
}
