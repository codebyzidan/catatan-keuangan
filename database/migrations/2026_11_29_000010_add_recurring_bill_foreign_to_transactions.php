<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('recurring_bill_id')
                ->references('id')
                ->on('recurring_bills')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['recurring_bill_id']);
        });
    }
};
