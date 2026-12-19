<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Recipe ID => [ingredient, section heading] pairs that were stored as a single line.
     */
    private const JOINED = [
        'r135' => [['Water and salt for boiling', 'FOR THE TOMATO STEW:']],
        'r131' => [['3 big cups of Ofada rice (Nigerian local short-grain rice)', 'FOR THE AYAMASE SAUCE:']],
        'r224' => [['Salt to taste', 'FOR THE AGOYIN PEPPER SAUCE:']],
        'r151' => [['Salt for boiling', 'FOR THE EGG SAUCE:']],
        'r152' => [['Salt for boiling', 'FOR THE PALM OIL SAUCE:']],
        'r150' => [['Salt', 'FOR THE ATA DINDIN DIPPING SAUCE:']],
        'r146' => [['Charcoal or a gas grill for cooking', 'FOR THE PEPPER SAUCE (ATA):'], ['Salt to taste', 'TO SERVE:']],
        'r69' => [['1 big onion, sliced', 'THE ESSENTIAL DELTA BANGA SPICES:']],
        'r343' => [['1 whole medium chicken, cut into child-friendly pieces (no large bones for young children)', 'FOR THE CHILDREN\'S MILD STEW:']],
        'r208' => [['Vegetable oil for frying the fish', 'FOR THE STEW:']],
        'r194' => [['Salt to taste', 'FOR THE BATTER / COATING:']],
        'r181' => [['Vegetable oil for frying', 'FOR THE PEPPER SAUCE:']],
        'r10' => [['Salt to taste', 'FOR THE PEPPER SAUCE:']],
        'r199' => [['Vegetable oil for deep-frying', 'FOR THE ATA DINDIN SAUCE:']],
        'r198' => [['Lemon juice and salt for cleaning', 'FOR THE MARINADE AND STUFFING:'], ['2 big tablespoons of vegetable oil', 'FOR THE PEPPER SAUCE (for serving):']],
        'r189' => [['Salt to taste', 'FOR THE STEW:']],
        'r294' => [['Evaporated milk — optional', 'FOR THE AKARA:']],
        'r291' => [['Salt to taste', 'FOR THE AGOYIN SAUCE (the defining element):'], ['Salt to taste', 'TO SERVE:']],
        'r369' => [['1 egg beaten with a little milk — for egg washing the pies', 'FOR THE MEAT FILLING:']],
        'r234' => [['Charcoal for roasting', 'OPTIONAL ACCOMPANIMENTS:']],
    ];

    /**
     * Put each section heading on a line of its own. Only lines that still have the original text are split, so
     * ingredients an admin has rewritten are left alone.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('naija_kitchen_recipes')->whereIn('recipe_id', array_keys(self::JOINED))->get(['id', 'recipe_id', 'ingredients']) as $row) {
                $lines = json_decode((string) $row->ingredients, true) ?? [];
                $split = $this->split($lines, self::JOINED[$row->recipe_id]);

                if ($split !== $lines) {
                    DB::table('naija_kitchen_recipes')->where('id', $row->id)->update([
                        'ingredients' => json_encode($split, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        Cache::forget('naija-kitchen:catalogue');
    }

    /**
     * The lines stay split: joining them again would only bring the mistake back.
     */
    public function down(): void {}

    /**
     * @param  array<int, string>  $lines
     * @param  array<int, array{0: string, 1: string}>  $pairs
     * @return array<int, string>
     */
    private function split(array $lines, array $pairs): array
    {
        $parts = [];

        foreach ($pairs as $pair) {
            $parts[implode(' ', $pair)] = $pair;
        }

        return array_merge(...array_map(fn (string $line): array => $parts[$line] ?? [$line], $lines));
    }
};
