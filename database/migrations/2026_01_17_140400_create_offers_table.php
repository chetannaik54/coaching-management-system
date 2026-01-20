<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->enum('type', ['discount', 'cashback', 'free_course', 'bonus_points'])->default('discount');
            $table->decimal('value', 10, 2);
            $table->string('code')->unique();
            $table->integer('max_uses')->nullable();
            $table->integer('current_uses')->default(0);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'inactive', 'expired'])->default('active');
            $table->timestamps();

            $table->index(['code']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
