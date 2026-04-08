<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_worker_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->string('worker_uuid')->unique();

            // Worker identification
            $table->string('worker_type'); // queue, sender, listener, retry, logger
            $table->string('worker_name');
            $table->string('queue_name')->nullable();
            $table->string('process_id')->nullable();

            // Status
            $table->enum('status', [
                'starting',
                'running',
                'idle',
                'busy',
                'paused',
                'stopping',
                'stopped',
                'failed',
                'dead'
            ])->default('starting');

            // Health monitoring
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->integer('heartbeat_interval_seconds')->default(30);
            $table->integer('missed_heartbeats')->default(0);
            $table->boolean('is_healthy')->default(true);

            // Performance metrics
            $table->integer('jobs_processed')->default(0);
            $table->integer('jobs_failed')->default(0);
            $table->integer('jobs_retried')->default(0);
            $table->decimal('average_processing_time_ms', 10, 2)->default(0);
            $table->decimal('memory_usage_mb', 10, 2)->default(0);
            $table->decimal('cpu_usage_percent', 5, 2)->default(0);

            // Current job info
            $table->string('current_job_id')->nullable();
            $table->string('current_job_type')->nullable();
            $table->timestamp('current_job_started_at')->nullable();

            // Error tracking
            $table->text('last_error')->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->integer('consecutive_errors')->default(0);

            // Metadata
            $table->json('capabilities')->nullable();
            $table->json('configuration')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['campaign_id', 'worker_type']);
            $table->index(['status', 'is_healthy']);
            $table->index(['last_heartbeat_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_worker_statuses');
    }
};
