<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A board is one person's timetable or shopping list, kept on the server once they share it.
     */
    public function up(): void
    {
        Schema::create('naija_kitchen_boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->json('data')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->foreignId('changed_by_id')->nullable()->constrained('naija_kitchen_users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['naija_kitchen_user_id', 'kind']);
        });

        Schema::create('naija_kitchen_board_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['naija_kitchen_board_id', 'naija_kitchen_user_id'], 'nk_board_members_unique');
        });

        Schema::create('naija_kitchen_board_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_board_id')->constrained()->cascadeOnDelete();
            $table->string('code', 12)->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('naija_kitchen_board_codes');
        Schema::dropIfExists('naija_kitchen_board_members');
        Schema::dropIfExists('naija_kitchen_boards');
    }
};
