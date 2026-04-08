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
        Schema::create('followup_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sent_email_id')->constrained('sent_emails')->onDelete('cascade');
            $table->foreignId('template_id')->constrained('email_templates');
            $table->integer('sequence_number');
            $table->integer('days_after_previous');
            $table->enum('trigger', ['no_reply', 'opened', 'clicked', 'specific_response']);
            $table->json('trigger_conditions')->nullable();
            $table->timestamp('scheduled_for');
            $table->timestamp('sent_at')->nullable();
            $table->enum('status', ['scheduled', 'sent', 'cancelled', 'failed'])->default('scheduled');
            $table->json('performance_data')->nullable();
            $table->timestamps();
            
            $table->index(['sent_email_id', 'sequence_number']);
            $table->index(['scheduled_for', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('followup_schedules');
    }
};
