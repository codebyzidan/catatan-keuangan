<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferService
{
    /**
     * Buat sepasang transaksi transfer dalam satu database transaction.
     */
    public function execute(User $user, array $data): string
    {
        return DB::transaction(function () use ($user, $data): string {
            $groupId = (string) Str::uuid();

            $this->createSide($user, $data, $groupId, Transaction::DIRECTION_OUT);
            $this->createSide($user, $data, $groupId, Transaction::DIRECTION_IN);

            return $groupId;
        });
    }

    public function delete(User $user, string $groupId): void
    {
        DB::transaction(function () use ($user, $groupId): void {
            $transactions = Transaction::query()
                ->forUser($user)
                ->where('transfer_group_id', $groupId)
                ->where('type', Transaction::TYPE_TRANSFER)
                ->get();

            abort_if($transactions->isEmpty(), 404);

            $transactions->each->delete();
        });
    }

    private function createSide(User $user, array $data, string $groupId, string $direction): void
    {
        $transaction = $user->transactions()->make([
            'account_id' => $direction === Transaction::DIRECTION_OUT
                ? $data['from_account_id']
                : $data['to_account_id'],
            'category_id' => null,
            'amount' => (int) $data['amount'],
            'date' => $data['date'],
            'note' => $data['note'] ?? null,
        ]);

        $transaction->forceFill([
            'type' => Transaction::TYPE_TRANSFER,
            'direction' => $direction,
            'source' => Transaction::SOURCE_MANUAL,
            'transfer_group_id' => $groupId,
        ]);

        $transaction->save();
    }
}
