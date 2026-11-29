<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedBigInteger('amount')->default(0);
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('frequency', 10)->default('monthly');
            $table->date('start_date');
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->boolean('auto_create')->default(true);
            $table->string('status', 10)->default('active');
            $table->date('next_run_date')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['next_run_date', 'status']);
            $table->index('account_id');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_bills');
    }
};
