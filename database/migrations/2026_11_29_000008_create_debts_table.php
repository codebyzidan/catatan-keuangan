<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 12);
            $table->string('counterparty', 100);
            $table->unsignedBigInteger('principal');
            $table->foreignId('account_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('principal_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->date('start_date');
            $table->date('due_date')->nullable();
            $table->string('status', 12)->default('unpaid');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'status']);
            $table->index(['user_id', 'due_date']);
            $table->index('principal_transaction_id');
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['debt_id', 'date']);
            $table->index('account_id');
            $table->index('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debts');
    }
};
