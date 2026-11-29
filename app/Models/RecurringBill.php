<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Support\Frequency;
use Database\Factories\RecurringBillFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringBill extends Model
{
    /** @use HasFactory<RecurringBillFactory> */
    use BelongsToUser, HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_STOPPED = 'stopped';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_ACTIVE => 'Aktif',
        self::STATUS_PAUSED => 'Dijeda',
        self::STATUS_STOPPED => 'Dihentikan',
    ];

    protected $fillable = [
        'name',
        'amount',
        'account_id',
        'category_id',
        'frequency',
        'start_date',
        'due_day',
        'auto_create',
        'status',
        'next_run_date',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'auto_create' => 'boolean',
            'due_day' => 'integer',
            'start_date' => 'date',
            'next_run_date' => 'date',
            'last_generated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->active()
            ->whereNotNull('next_run_date')
            ->whereDate('next_run_date', '<=', today());
    }

    public function frequencyLabel(): string
    {
        return Frequency::label($this->frequency);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isReminderOnly(): bool
    {
        return ! $this->auto_create || $this->amount <= 0;
    }

    public function scheduleLabel(): string
    {
        if ($this->status !== self::STATUS_ACTIVE || ! $this->next_run_date) {
            return $this->statusLabel();
        }

        if ($this->next_run_date->isToday()) {
            return 'Jatuh tempo hari ini';
        }

        if ($this->next_run_date->lt(today())) {
            return 'Terlewat';
        }

        return 'Berikutnya '.$this->next_run_date->locale('id')->translatedFormat('d M Y');
    }
}
