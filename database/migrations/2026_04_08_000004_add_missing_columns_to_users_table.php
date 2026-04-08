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
        Schema::table('users', function (Blueprint $table) {
            // Add timezone
            $table->string('timezone')->default('UTC')->after('email_verified_at');

            // Add language
            $table->string('language')->default('en')->after('timezone');

            // Add user settings (JSON)
            $table->json('settings')->nullable()->after('language');

            // Add activity tracking
            $table->timestamp('last_login_at')->nullable()->after('settings');
            $table->string('last_login_ip')->nullable()->after('last_login_at');

            // Add active status
            $table->boolean('is_active')->default(true)->after('last_login_ip');

            // Add profile image
            $table->string('profile_image')->nullable()->after('is_active');

            // Add description
            $table->text('description')->nullable()->after('profile_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'timezone',
                'language',
                'settings',
                'last_login_at',
                'last_login_ip',
                'is_active',
                'profile_image',
                'description',
            ]);
        });
    }
};
