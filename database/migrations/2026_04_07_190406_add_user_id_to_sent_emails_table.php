<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sent_emails', function (Blueprint $table) {
            // Add user_id column after campaign_id
            $table->foreignId('user_id')->nullable()->after('campaign_id')->constrained()->onDelete('cascade');
        });

        // Populate user_id from campaigns table for existing records
        DB::statement('
            UPDATE sent_emails se
            INNER JOIN campaigns c ON se.campaign_id = c.id
            SET se.user_id = c.user_id
            WHERE se.user_id IS NULL
        ');

        // Make user_id not nullable after populating
        Schema::table('sent_emails', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });

        // Add index for faster queries
        Schema::table('sent_emails', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sent_emails', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn('user_id');
        });
    }
};
