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
        Schema::table('message_recipients', function (Blueprint $table) {
            $table->timestamp('processed_at')->nullable()->after('read_at');
            $table->timestamp('failed_at')->nullable()->after('processed_at');
            $table->text('delivery_error')->nullable()->after('error_message');
            $table->enum('delivery_status', ['pending', 'processing', 'sent', 'delivered', 'failed', 'read'])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('message_recipients', function (Blueprint $table) {
            $table->dropColumn(['processed_at', 'failed_at', 'delivery_error']);
            $table->enum('delivery_status', ['pending', 'sent', 'delivered', 'failed', 'read'])->default('pending')->change();
        });
    }
};