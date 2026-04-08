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
        Schema::create('bloggers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('website');
            $table->string('website_hash')->unique()->virtualAs('MD5(website)');
            $table->integer('domain_rating')->nullable()->index();
            $table->integer('monthly_traffic')->nullable()->index();
            $table->string('niche')->nullable()->index();
            $table->string('country')->nullable();
            $table->string('language')->default('en');
            $table->json('contact_info')->nullable();
            $table->json('social_links')->nullable();
            $table->decimal('guest_posting_price', 10, 2)->nullable()->index();
            $table->decimal('link_insertion_price', 10, 2)->nullable()->index();
            $table->decimal('press_release_price', 10, 2)->nullable()->index();
            $table->string('currency')->default('USD');
            $table->enum('status', ['active', 'pending', 'blacklisted', 'unresponsive'])->default('active')->index();
            $table->integer('email_quality_score')->default(0);
            $table->timestamp('last_contacted')->nullable();
            $table->integer('contact_count')->default(0);
            $table->integer('reply_count')->default(0);
            $table->decimal('reply_rate', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['status', 'domain_rating']);
            $table->index(['status', 'niche']);
            $table->index(['last_contacted', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bloggers');
    }
};
