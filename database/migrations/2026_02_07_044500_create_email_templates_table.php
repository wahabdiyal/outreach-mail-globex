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
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('subject');
            $table->longText('body');
            $table->enum('type', ['initial', 'followup', 'response', 'negotiation', 'confirmation']);
            $table->enum('language', ['en', 'es', 'fr', 'de', 'it', 'pt'])->default('en');
            $table->json('variables')->nullable();
            $table->json('personalization_rules')->nullable();
            $table->integer('priority')->default(1);
            $table->integer('usage_count')->default(0);
            $table->decimal('success_rate', 5, 2)->default(0);
            $table->decimal('reply_rate', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            
            $table->index(['type', 'is_active']);
            $table->index(['user_id', 'language']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
