<?php

namespace App\Console\Commands;

use App\Services\RecurringBillService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class GenerateRecurringBills extends Command
{
    protected $signature = 'bills:generate';

    protected $description = 'Buat transaksi untuk tagihan berulang yang jatuh tempo (termasuk catch-up)';

    public function handle(RecurringBillService $bills): int
    {
        $generated = $bills->generateDue();

        Cache::put('scheduler:last_run', now(), now()->addDay());

        $this->info("Selesai. {$generated} transaksi tagihan dibuat.");

        return self::SUCCESS;
    }
}
