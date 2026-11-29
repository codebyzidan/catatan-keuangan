<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debt extends Model
{
    /** @use HasFactory<DebtFactory> */
    use BelongsToUser, HasFactory;

    public const TYPE_DEBT = 'debt';

    public const TYPE_RECEIVABLE = 'receivable';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_DEBT => 'Hutang',
        self::TYPE_RECEIVABLE => 'Piutang',
    ];

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_UNPAID => 'Belum lunas',
        self::STATUS_PARTIAL => 'Sebagian',
        self::STATUS_PAID => 'Lunas',
    ];

    protected $fillable = [
        'counterparty',
        'principal',
        'account_id',
        'start_date',
        'due_date',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'principal' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function principalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'principal_transaction_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->where('status', '!=', self::STATUS_PAID);
    }

    public function paidAmount(): int
    {
        // withSum/loadSum tetap menyimpan alias walau hasilnya null (belum ada
        // pembayaran), sehingga tidak perlu query ulang per baris di daftar.
        $attributes = $this->getAttributes();

        if (array_key_exists('payments_sum_amount', $attributes)) {
            return (int) ($attributes['payments_sum_amount'] ?? 0);
        }

        return (int) $this->payments()->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->principal - $this->paidAmount());
    }

    public function isReceivable(): bool
    {
        return $this->type === self::TYPE_RECEIVABLE;
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->lt(today())
            && $this->status !== self::STATUS_PAID;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function ageInDays(): int
    {
        return (int) $this->start_date->diffInDays(today());
    }
}
