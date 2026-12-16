<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('naija_kitchen_users', function (Blueprint $table) {
            $table->id();
            $table->string('google_id', 64)->unique();
            $table->string('name');
            $table->string('email')->index();
            $table->string('avatar_url', 500)->nullable();
            $table->string('app_version', 20)->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('naija_kitchen_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('naija_kitchen_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->string('recipe_id', 20);
            $table->string('recipe_title', 150);
            $table->boolean('liked')->default(false);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
            $table->unique(['naija_kitchen_user_id', 'recipe_id'], 'nk_reactions_user_recipe_unique');
            $table->index('recipe_id');
        });

        Schema::create('naija_kitchen_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid');
            $table->string('type', 30);
            $table->string('recipe_id', 20)->nullable();
            $table->string('recipe_title', 150)->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
            $table->unique(['naija_kitchen_user_id', 'uuid'], 'nk_events_user_uuid_unique');
            $table->index(['naija_kitchen_user_id', 'occurred_at'], 'nk_events_user_time_index');
            $table->index(['type', 'recipe_id'], 'nk_events_type_recipe_index');
            $table->index('occurred_at');
        });

        Schema::create('naija_kitchen_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid');
            $table->string('category', 20);
            $table->text('message');
            $table->string('app_version', 20)->nullable();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['naija_kitchen_user_id', 'uuid'], 'nk_feedback_user_uuid_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('naija_kitchen_feedback');
        Schema::dropIfExists('naija_kitchen_events');
        Schema::dropIfExists('naija_kitchen_reactions');
        Schema::dropIfExists('naija_kitchen_tokens');
        Schema::dropIfExists('naija_kitchen_users');
    }
};
