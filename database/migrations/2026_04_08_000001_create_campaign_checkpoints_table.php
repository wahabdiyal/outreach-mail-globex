<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->string('checkpoint_uuid')->unique();

            // Progress tracking
            $table->integer('total_bloggers')->default(0);
            $table->integer('processed_bloggers')->default(0);
            $table->integer('pending_bloggers')->default(0);
            $table->integer('failed_bloggers')->default(0);
            $table->integer('skipped_bloggers')->default(0);

            // Current position
            $table->unsignedBigInteger('last_processed_blogger_id')->nullable();
            $table->integer('current_batch_number')->default(0);
            $table->integer('total_batches')->default(0);

            // Email stats at checkpoint
            $table->integer('emails_queued')->default(0);
            $table->integer('emails_sent')->default(0);
            $table->integer('emails_failed')->default(0);
            $table->integer('emails_retrying')->default(0);

            // State
            $table->enum('state', [
                'initialized',
                'running',
                'paused',
                'resuming',
                'completed',
                'failed',
                'cancelled'
            ])->default('initialized');

            // Error tracking
            $table->text('last_error')->nullable();
            $table->integer('consecutive_failures')->default(0);
            $table->integer('total_failures')->default(0);

            // Timing
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('resumed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->integer('total_runtime_seconds')->default(0);

            // Metadata
            $table->json('processed_blogger_ids')->nullable();
            $table->json('failed_blogger_ids')->nullable();
            $table->json('batch_progress')->nullable();
            $table->json('worker_states')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['campaign_id', 'state']);
            $table->index(['state', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_checkpoints');
    }
};
