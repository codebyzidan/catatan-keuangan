<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Period
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    public static function month(int $year, int $month): self
    {
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, config('app.timezone'))->startOfMonth();

        return new self($start, $start->endOfMonth());
    }

    public static function fromDate(CarbonInterface|string $date): self
    {
        $value = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, config('app.timezone'));

        return self::month($value->year, $value->month);
    }

    public static function current(): self
    {
        return self::fromDate(CarbonImmutable::now(config('app.timezone')));
    }

    public static function fromKey(string $key): self
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $key, $matches)) {
            return self::current();
        }

        $month = (int) $matches[2];

        if ($month < 1 || $month > 12) {
            return self::current();
        }

        return self::month((int) $matches[1], $month);
    }

    public function key(): string
    {
        return $this->start->format('Y-m');
    }

    public function label(): string
    {
        return $this->start->locale('id')->translatedFormat('F Y');
    }

    public function shortLabel(): string
    {
        return $this->start->locale('id')->translatedFormat('M Y');
    }

    public function startDate(): string
    {
        return $this->start->toDateString();
    }

    public function endDate(): string
    {
        return $this->end->toDateString();
    }

    public function previous(): self
    {
        return self::fromDate($this->start->subMonthNoOverflow());
    }

    public function next(): self
    {
        return self::fromDate($this->start->addMonthNoOverflow());
    }

    public function contains(CarbonInterface|string $date): bool
    {
        $value = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, config('app.timezone'));

        return $value->betweenIncluded($this->start, $this->end);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function toArray(): array
    {
        return [$this->startDate(), $this->endDate()];
    }
}
