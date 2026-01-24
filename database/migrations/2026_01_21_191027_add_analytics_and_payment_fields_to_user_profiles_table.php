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
        Schema::table('user_profiles', function (Blueprint $table) {
            // Analytics fields
            $table->json('analytics_preferences')->nullable()->after('social_media_links');
            $table->boolean('data_sharing_consent')->default(false)->after('analytics_preferences');
            $table->enum('performance_tracking', ['none', 'basic', 'detailed', 'advanced'])
                  ->default('basic')->after('data_sharing_consent');
            
            // Payment fields
            $table->enum('payment_method_preference', ['cash', 'bank_transfer', 'upi', 'card', 'cheque'])
                  ->nullable()->after('performance_tracking');
            $table->text('billing_address')->nullable()->after('payment_method_preference');
            $table->boolean('payment_notifications')->default(true)->after('billing_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'analytics_preferences',
                'data_sharing_consent',
                'performance_tracking',
                'payment_method_preference',
                'billing_address',
                'payment_notifications'
            ]);
        });
    }
};
