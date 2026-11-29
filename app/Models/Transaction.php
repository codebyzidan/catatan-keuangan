<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Support\Period;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToUser, HasFactory, SoftDeletes;

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_TRANSFER = 'transfer';

    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_RECURRING_BILL = 'recurring_bill';

    public const SOURCE_DEBT_PAYMENT = 'debt_payment';

    public const SOURCE_DEBT_PRINCIPAL = 'debt_principal';

    public const SOURCE_ADJUSTMENT = 'adjustment';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_INCOME => 'Pemasukan',
        self::TYPE_EXPENSE => 'Pengeluaran',
        self::TYPE_TRANSFER => 'Transfer',
    ];

    /** @var array<string, string> */
    public const SOURCES = [
        self::SOURCE_MANUAL => 'Manual',
        self::SOURCE_RECURRING_BILL => 'Tagihan berulang',
        self::SOURCE_DEBT_PAYMENT => 'Pembayaran hutang/piutang',
        self::SOURCE_DEBT_PRINCIPAL => 'Pokok hutang/piutang',
        self::SOURCE_ADJUSTMENT => 'Penyesuaian',
    ];

    protected $fillable = [
        'account_id',
        'category_id',
        'amount',
        'date',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'date' => 'date',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Pastikan kolom DATE selalu tersimpan tanpa komponen waktu, termasuk
     * saat nilai berasal dari objek Carbon (mis. generate tagihan berulang).
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value) => $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value,
        );
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeInPeriod(Builder $query, Period $period): Builder
    {
        return $query->whereBetween('date', [$period->startDate(), $period->endDate()]);
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_INCOME);
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    public function scopeTransfer(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_TRANSFER);
    }

    public function scopeForCashFlow(Builder $query): Builder
    {
        return $query->whereIn('type', [self::TYPE_INCOME, self::TYPE_EXPENSE])
            ->where('source', '!=', self::SOURCE_ADJUSTMENT);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function isTransfer(): bool
    {
        return $this->type === self::TYPE_TRANSFER;
    }

    public function isAdjustment(): bool
    {
        return $this->source === self::SOURCE_ADJUSTMENT;
    }

    public function isEditable(): bool
    {
        return $this->source === self::SOURCE_MANUAL && ! $this->isTransfer();
    }
}
