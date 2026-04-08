<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thread_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message_uuid')->unique();
            $table->foreignId('campaign_id')->nullable()->constrained()->onDelete('cascade');

            // Message routing
            $table->string('source_worker_type');
            $table->string('source_worker_uuid')->nullable();
            $table->string('destination_worker_type')->nullable(); // null = broadcast
            $table->string('destination_worker_uuid')->nullable();

            // Message content
            $table->enum('message_type', [
                'job_received',
                'job_started',
                'job_complete',
                'job_failed',
                'status_update',
                'checkpoint_created',
                'checkpoint_restored',
                'retry_requested',
                'retry_scheduled',
                'health_check',
                'heartbeat',
                'shutdown_requested',
                'shutdown_acknowledged',
                'error',
                'warning',
                'info'
            ]);

            $table->enum('priority', ['low', 'normal', 'high', 'critical'])->default('normal');
            $table->json('payload')->nullable();

            // Processing status
            $table->boolean('is_processed')->default(false);
            $table->boolean('requires_ack')->default(false);
            $table->boolean('is_acknowledged')->default(false);
            $table->timestamp('acknowledged_at')->nullable();
            $table->string('acknowledged_by')->nullable();

            // TTL and expiry
            $table->integer('ttl_seconds')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(['campaign_id', 'message_type', 'is_processed']);
            $table->index(['destination_worker_type', 'is_processed']);
            $table->index(['expires_at']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thread_messages');
    }
};
