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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
             $table->string('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['guest_posting', 'link_insertion', 'press_release', 'price_check'])->default('guest_posting');
            $table->text('description')->nullable();
            $table->foreignId('primary_template_id')->nullable()->constrained('email_templates');
            $table->foreignId('followup_template_id')->nullable()->constrained('email_templates');
            $table->integer('target_count');
            $table->integer('sent_count')->default(0);
            $table->integer('delivered_count')->default(0);
            $table->integer('opened_count')->default(0);
            $table->integer('clicked_count')->default(0);
            $table->integer('replied_count')->default(0);
            $table->integer('positive_reply_count')->default(0);
            $table->integer('negative_reply_count')->default(0);
            $table->integer('price_shared_count')->default(0);
            $table->decimal('conversion_rate', 5, 2)->default(0);
            $table->decimal('average_price', 10, 2)->default(0);
            $table->json('filters')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', ['draft', 'scheduled', 'running', 'paused', 'completed', 'failed'])->default('draft')->index();
            $table->integer('priority')->default(1);
            $table->boolean('is_recurring')->default(false);
            $table->string('recurring_pattern')->nullable();
            $table->json('performance_metrics')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'scheduled_for']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
