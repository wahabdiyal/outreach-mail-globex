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
        Schema::create('price_quotes', function (Blueprint $table) {
            $table->id();
           $table->foreignId('blogger_id')->constrained()->onDelete('cascade');
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('sent_email_id')->nullable()->constrained('sent_emails');
            $table->decimal('guest_posting_price', 10, 2)->nullable();
            $table->decimal('link_insertion_price', 10, 2)->nullable();
            $table->decimal('press_release_price', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->decimal('converted_price_usd', 10, 2)->nullable();
            $table->enum('intent', [
                'price_shared',
                'asks_for_offer',
                'negotiate',
                'accepted',
                'rejected',
                'unclear',
                'irrelevant'
            ])->index();
            $table->enum('confidence', ['high', 'medium', 'low'])->index();
            $table->text('original_message')->nullable();
            $table->json('analysis_raw')->nullable();
            $table->json('extracted_data')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_negotiated')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamps();
            
            $table->index(['blogger_id', 'intent']);
            $table->index(['campaign_id', 'created_at']);
            $table->index(['intent', 'confidence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_quotes');
    }
};
