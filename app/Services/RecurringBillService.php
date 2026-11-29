<?php

namespace App\Services;

use App\Models\RecurringBill;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Frequency;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringBillService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function create(User $user, array $data): RecurringBill
    {
        $bill = $user->recurringBills()->make([
            'name' => $data['name'],
            'amount' => (int) ($data['amount'] ?? 0),
            'account_id' => $data['account_id'],
            'category_id' => $data['category_id'],
            'frequency' => $data['frequency'],
            'start_date' => CarbonImmutable::parse($data['start_date'], config('app.timezone'))->toDateString(),
            'due_day' => $data['due_day'] ?? null,
            'auto_create' => (bool) ($data['auto_create'] ?? false),
            'status' => RecurringBill::STATUS_ACTIVE,
            'note' => $data['note'] ?? null,
        ]);

        $bill->next_run_date = $this->initialNextRunDate(
            $bill->frequency,
            CarbonImmutable::parse($bill->start_date),
            $bill->due_day,
        )->toDateString();

        $bill->save();

        return $bill;
    }

    public function update(RecurringBill $bill, array $data): RecurringBill
    {
        $scheduleChanged = ($data['frequency'] ?? $bill->frequency) !== $bill->frequency
            || ($data['start_date'] ?? $bill->start_date?->toDateString()) !== $bill->start_date?->toDateString()
            || ($data['due_day'] ?? null) !== $bill->due_day;

        $bill->fill([
            'name' => $data['name'],
            'amount' => (int) ($data['amount'] ?? 0),
            'account_id' => $data['account_id'],
            'category_id' => $data['category_id'],
            'frequency' => $data['frequency'],
            'start_date' => CarbonImmutable::parse($data['start_date'], config('app.timezone'))->toDateString(),
            'due_day' => $data['due_day'] ?? null,
            'auto_create' => (bool) ($data['auto_create'] ?? false),
            'note' => $data['note'] ?? null,
        ]);

        if ($bill->status === RecurringBill::STATUS_ACTIVE && $scheduleChanged) {
            $bill->next_run_date = $this->initialNextRunDate(
                $bill->frequency,
                CarbonImmutable::parse($bill->start_date),
                $bill->due_day,
            )->toDateString();
        }

        $bill->save();

        return $bill;
    }

    /**
     * Proses semua tagihan aktif yang jatuh tempo, termasuk catch-up.
     */
    public function generateDue(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now(config('app.timezone')))->startOfDay();
        $generated = 0;

        RecurringBill::query()
            ->where('status', RecurringBill::STATUS_ACTIVE)
            ->whereNotNull('next_run_date')
            ->whereDate('next_run_date', '<=', $today)
            ->orderBy('id')
            ->chunkById(50, function ($bills) use ($today, &$generated): void {
                foreach ($bills as $bill) {
                    $generated += $this->generateBill($bill, $today);
                }
            });

        return $generated;
    }

    public function pause(RecurringBill $bill): void
    {
        $bill->forceFill(['status' => RecurringBill::STATUS_PAUSED])->save();
    }

    public function resume(RecurringBill $bill): void
    {
        $bill->forceFill([
            'status' => RecurringBill::STATUS_ACTIVE,
            'next_run_date' => $this->initialNextRunDate(
                $bill->frequency,
                CarbonImmutable::parse($bill->start_date),
                $bill->due_day,
            )->toDateString(),
        ])->save();
    }

    public function stop(RecurringBill $bill): void
    {
        $bill->forceFill(['status' => RecurringBill::STATUS_STOPPED])->save();
    }

    /**
     * Catat transaksi manual dari template mode pengingat.
     */
    public function recordManual(User $user, RecurringBill $bill, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $bill, $data): Transaction {
            $date = CarbonImmutable::parse($data['date'], config('app.timezone'))->startOfDay();

            $exists = Transaction::withTrashed()
                ->where('recurring_bill_id', $bill->getKey())
                ->whereDate('date', $date)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'date' => 'Transaksi untuk tanggal ini sudah ada.',
                ]);
            }

            $transaction = $user->transactions()->make([
                'account_id' => $bill->account_id,
                'category_id' => $bill->category_id,
                'amount' => (int) $data['amount'],
                'date' => $date->toDateString(),
                'note' => $data['note'] ?? $bill->name,
            ]);

            $transaction->forceFill([
                'type' => Transaction::TYPE_EXPENSE,
                'direction' => Transaction::DIRECTION_OUT,
                'source' => Transaction::SOURCE_RECURRING_BILL,
                'recurring_bill_id' => $bill->getKey(),
            ]);

            $transaction->save();

            if ($bill->next_run_date && $bill->next_run_date->lte($date)) {
                $bill->forceFill([
                    'next_run_date' => Frequency::next($bill->frequency, $bill->next_run_date, $bill->due_day)->toDateString(),
                    'last_generated_at' => now(),
                ])->save();
            }

            return $transaction;
        });
    }

    private function generateBill(RecurringBill $bill, CarbonImmutable $today): int
    {
        $generated = 0;

        while (
            $bill->status === RecurringBill::STATUS_ACTIVE
            && $bill->next_run_date !== null
            && $bill->next_run_date->lte($today)
        ) {
            $runDate = CarbonImmutable::instance($bill->next_run_date)->startOfDay();
            $nextDate = Frequency::next($bill->frequency, $runDate, $bill->due_day);

            $created = DB::transaction(function () use ($bill, $runDate, $nextDate): bool {
                $created = false;

                if ($bill->auto_create && $bill->amount > 0) {
                    $exists = Transaction::withTrashed()
                        ->where('recurring_bill_id', $bill->getKey())
                        ->whereDate('date', $runDate)
                        ->exists();

                    if (! $exists) {
                        $transaction = new Transaction([
                            'account_id' => $bill->account_id,
                            'category_id' => $bill->category_id,
                            'amount' => $bill->amount,
                            'date' => $runDate->toDateString(),
                            'note' => $bill->name,
                        ]);

                        $transaction->forceFill([
                            'user_id' => $bill->user_id,
                            'type' => Transaction::TYPE_EXPENSE,
                            'direction' => Transaction::DIRECTION_OUT,
                            'source' => Transaction::SOURCE_RECURRING_BILL,
                            'recurring_bill_id' => $bill->getKey(),
                        ]);

                        $transaction->save();
                        $created = true;
                    }
                } else {
                    $user = User::query()->findOrFail($bill->user_id);

                    $this->notifications->write(
                        $user,
                        'recurring_bill',
                        'Tagihan perlu dicatat',
                        "Tagihan {$bill->name} jatuh tempo pada ".$runDate->format('d M Y').'.',
                        'recurring_bill',
                        $bill->getKey(),
                        "bill:{$bill->getKey()}:{$runDate->toDateString()}",
                    );
                }

                $bill->forceFill([
                    'next_run_date' => $nextDate->toDateString(),
                    'last_generated_at' => now(),
                ])->save();

                return $created;
            });

            if ($created) {
                $generated++;
            }

            $bill->next_run_date = $nextDate->toDateString();
        }

        return $generated;
    }

    private function initialNextRunDate(string $frequency, CarbonImmutable $start, ?int $dueDay): CarbonImmutable
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $anchor = $start->greaterThan($today) ? $start : $today;

        if ($frequency === Frequency::MONTHLY) {
            return Frequency::firstOnOrAfter(Frequency::MONTHLY, $anchor, $dueDay);
        }

        $date = $start->startOfDay();

        while ($date->lessThan($anchor)) {
            $date = Frequency::next($frequency, $date);
        }

        return $date;
    }
}
