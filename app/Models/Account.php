<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use BelongsToUser, HasFactory;

    public const TYPE_CASH = 'cash';

    public const TYPE_BANK = 'bank';

    public const TYPE_EWALLET = 'ewallet';

    public const TYPE_CREDIT_CARD = 'credit_card';

    /** @var array<string, string> */
    public const TYPES = [
        self::TYPE_CASH => 'Tunai',
        self::TYPE_BANK => 'Rekening bank',
        self::TYPE_EWALLET => 'E-wallet',
        self::TYPE_CREDIT_CARD => 'Kartu kredit',
    ];

    protected $fillable = [
        'name',
        'type',
        'initial_balance',
        'color',
        'icon',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_balance' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
