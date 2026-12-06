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
        Schema::create('customer_lifecycle_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kyc_submission_id')->nullable()->constrained('customer_kyc_submissions')->nullOnDelete();
            $table->string('kind', 40);
            $table->string('deduplication_key', 80);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'deduplication_key']);
            $table->index(['sent_at', 'cancelled_at', 'queued_at'], 'customer_email_pending_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_lifecycle_emails');
    }
};
