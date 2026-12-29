<?php

use App\Services\NaijaKitchen\RecipeCatalogue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cooking videos on recipes, and the phones that can receive Firebase notifications.
     */
    public function up(): void
    {
        Schema::table('naija_kitchen_recipes', function (Blueprint $table) {
            $table->string('video', 11)->nullable(); // a YouTube video id
        });

        Schema::create('naija_kitchen_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained('naija_kitchen_users')->cascadeOnDelete();
            $table->string('token', 400)->unique();
            $table->string('platform', 10)->default('android');
            $table->timestamps();
        });

        // The first video: Dodo (fried plantain)
        DB::table('naija_kitchen_recipes')->where('recipe_id', 'r145')->whereNull('video')->update(['video' => 'X3WIyXLU11I', 'updated_at' => now()]);
        RecipeCatalogue::forget();
    }

    public function down(): void
    {
        Schema::dropIfExists('naija_kitchen_devices');
        Schema::table('naija_kitchen_recipes', function (Blueprint $table) {
            $table->dropColumn('video');
        });
    }
};
