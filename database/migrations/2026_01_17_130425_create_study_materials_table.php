<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('chapter')->nullable();
            $table->enum('type', ['pdf', 'video', 'link', 'image', 'document']);
            $table->string('file_path')->nullable();
            $table->string('external_link')->nullable();
            $table->integer('file_size')->nullable(); // in bytes
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['batch_id', 'status']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_materials');
    }
};