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
        Schema::create('sent_emails', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('blogger_id')->constrained()->onDelete('cascade');
            $table->foreignId('gmail_account_id')->constrained()->onDelete('cascade');
            $table->foreignId('template_id')->nullable()->constrained('email_templates');
            $table->string('message_id')->nullable()->index();
            $table->string('thread_id')->nullable()->index();
            $table->string('tracking_token')->unique()->index();
            $table->string('subject');
            $table->longText('content');
            $table->enum('type', ['initial', 'followup_1', 'followup_2', 'followup_3', 'response', 'negotiation']);
            $table->enum('status', ['queued', 'sent', 'delivered', 'opened', 'clicked', 'replied', 'bounced', 'failed'])->default('queued')->index();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->integer('open_count')->default(0);
            $table->integer('click_count')->default(0);
            $table->json('tracking_data')->nullable();
            $table->json('engagement_data')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('attempt_count')->default(0);
            $table->timestamps();
            
            $table->index(['campaign_id', 'status']);
            $table->index(['blogger_id', 'created_at']);
            $table->index(['gmail_account_id', 'sent_at']);
            $table->index(['tracking_token', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sent_emails');
    }
};
