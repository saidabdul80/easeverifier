<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A plan can be sold as a Google Play product, and each Play purchase is kept by a hash of its
     * purchase token so the same purchase never gives time twice.
     */
    public function up(): void
    {
        Schema::table('naija_kitchen_plans', function (Blueprint $table) {
            $table->string('play_product_id', 100)->nullable()->unique();
        });

        Schema::table('naija_kitchen_payments', function (Blueprint $table) {
            $table->char('play_token_hash', 64)->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('naija_kitchen_payments', function (Blueprint $table) {
            $table->dropUnique(['play_token_hash']);
            $table->dropColumn('play_token_hash');
        });

        Schema::table('naija_kitchen_plans', function (Blueprint $table) {
            $table->dropUnique(['play_product_id']);
            $table->dropColumn('play_product_id');
        });
    }
};
