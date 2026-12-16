<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A photo the admin uploads for a dish. Without one, the app shows the photo it ships with, if any.
     */
    public function up(): void
    {
        Schema::table('naija_kitchen_recipes', function (Blueprint $table) {
            $table->string('photo', 40)->nullable();
            $table->string('photo_credit', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('naija_kitchen_recipes', function (Blueprint $table) {
            $table->dropColumn(['photo', 'photo_credit']);
        });
    }
};
