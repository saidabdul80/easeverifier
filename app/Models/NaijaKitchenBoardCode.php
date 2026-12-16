<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A short-lived code, shown as a QR code, that lets someone join a shared board.
 */
class NaijaKitchenBoardCode extends Model
{
    protected $fillable = ['code', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenBoard::class, 'naija_kitchen_board_id');
    }
}
