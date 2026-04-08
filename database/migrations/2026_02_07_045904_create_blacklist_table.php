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
        Schema::create('blacklist', function (Blueprint $table) {
            $table->id();
             $table->string('email')->nullable()->index();
            $table->string('website')->nullable()->index();
            $table->string('domain')->nullable()->index();
            $table->string('ip_address')->nullable()->index();
            $table->enum('type', ['spam', 'bounce', 'complaint', 'manual', 'unsubscribe']);
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users');
            $table->timestamps();
            
            $table->unique(['email', 'type']);
            $table->index(['domain', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blacklist');
    }
};
