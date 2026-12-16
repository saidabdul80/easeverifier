<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Prices and amounts are in whole naira.
     */
    public function up(): void
    {
        Schema::table('naija_kitchen_users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique();
            $table->foreignId('referred_by_id')->nullable()->constrained('naija_kitchen_users')->nullOnDelete();
            $table->timestamp('referral_rewarded_at')->nullable();
        });

        Schema::create('naija_kitchen_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('description', 160)->nullable();
            $table->string('interval', 10);
            $table->unsignedTinyInteger('length')->default(1);
            $table->unsignedInteger('price');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('naija_kitchen_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('kind', 10);
            $table->unsignedInteger('value');
            $table->foreignId('naija_kitchen_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('naija_kitchen_user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source', 10)->default('admin');
            $table->unsignedInteger('max_uses')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('note', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('naija_kitchen_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('naija_kitchen_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('naija_kitchen_coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 60)->unique();
            $table->string('plan_name', 60);
            $table->string('interval', 10);
            $table->unsignedTinyInteger('length');
            $table->unsignedInteger('price');
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('amount');
            $table->string('coupon_code', 30)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('channel', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'paid_at']);
        });

        Schema::create('naija_kitchen_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_user_id')->constrained(indexName: 'nk_subscriptions_user_foreign')->cascadeOnDelete();
            $table->foreignId('naija_kitchen_payment_id')->nullable()->constrained(indexName: 'nk_subscriptions_payment_foreign')->nullOnDelete();
            $table->string('source', 10);
            $table->string('label', 100);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['naija_kitchen_user_id', 'ends_at'], 'nk_subscriptions_user_end_index');
        });

        Schema::create('naija_kitchen_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naija_kitchen_coupon_id')->nullable()->constrained(indexName: 'nk_redemptions_coupon_foreign')->cascadeOnDelete();
            $table->string('claim', 40);
            $table->string('person', 64);
            $table->timestamps();
            $table->unique(['claim', 'person'], 'nk_redemptions_claim_person_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('naija_kitchen_redemptions');
        Schema::dropIfExists('naija_kitchen_subscriptions');
        Schema::dropIfExists('naija_kitchen_payments');
        Schema::dropIfExists('naija_kitchen_coupons');
        Schema::dropIfExists('naija_kitchen_plans');

        Schema::table('naija_kitchen_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_id');
            $table->dropUnique(['referral_code']);
            $table->dropColumn(['referral_code', 'referral_rewarded_at']);
        });
    }
};
