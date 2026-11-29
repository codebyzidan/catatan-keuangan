<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->string('direction', 3);
            $table->unsignedBigInteger('amount');
            $table->date('date');
            $table->string('note', 255)->nullable();
            $table->uuid('transfer_group_id')->nullable();
            $table->unsignedBigInteger('recurring_bill_id')->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'type', 'date']);
            $table->index(['account_id', 'date']);
            $table->index(['category_id', 'date']);
            $table->index('transfer_group_id');
            $table->index(['user_id', 'deleted_at', 'date']);
            $table->unique(['recurring_bill_id', 'date']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT chk_transactions_amount_positive CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
