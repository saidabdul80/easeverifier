<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A length of Premium that can be bought in the Naija Kitchen app.
 */
class NaijaKitchenPlan extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenPlanFactory> */
    use HasFactory;

    public const MONTH = 'month';

    public const YEAR = 'year';

    public const INTERVALS = [self::MONTH, self::YEAR];

    /** The smallest amount charged, in naira. */
    public const SMALLEST_PRICE = 100;

    protected $fillable = ['name', 'description', 'interval', 'length', 'price', 'is_active', 'play_product_id'];

    protected function casts(): array
    {
        return ['length' => 'integer', 'price' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * When a period of this kind ends. 31 January plus a month is 28 February, not 3 March.
     */
    public static function endOf(CarbonInterface $start, string $interval, int $length): CarbonInterface
    {
        return $interval === self::YEAR ? $start->copy()->addYearsNoOverflow($length) : $start->copy()->addMonthsNoOverflow($length);
    }

    /**
     * @return array<string, mixed>
     */
    public function toAppArray(): array
    {
        return [
            ...$this->only(['id', 'name', 'interval', 'length', 'price', 'play_product_id']),
            'description' => (string) $this->description,
            'months' => $this->interval === self::YEAR ? $this->length * 12 : $this->length,
        ];
    }
}
