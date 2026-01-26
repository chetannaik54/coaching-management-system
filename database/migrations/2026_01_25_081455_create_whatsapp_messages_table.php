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
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_phone', 20);
            $table->string('recipient_name')->nullable();
            $table->enum('message_type', ['text', 'template', 'media', 'document']);
            $table->string('template_name', 100)->nullable();
            $table->json('template_data')->nullable(); // Template parameters
            $table->text('message_content')->nullable(); // For text messages
            $table->string('media_url')->nullable(); // For media messages
            $table->enum('status', ['queued', 'sent', 'delivered', 'read', 'failed']);
            $table->string('whatsapp_message_id', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['recipient_phone', 'created_at']);
            $table->index('whatsapp_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};