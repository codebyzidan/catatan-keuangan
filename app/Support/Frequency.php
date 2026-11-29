<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final class Frequency
{
    public const DAILY = 'daily';

    public const WEEKLY = 'weekly';

    public const MONTHLY = 'monthly';

    public const YEARLY = 'yearly';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return [self::DAILY, self::WEEKLY, self::MONTHLY, self::YEARLY];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::values() as $value) {
            $options[$value] = self::label($value);
        }

        return $options;
    }

    public static function label(string $frequency): string
    {
        return match ($frequency) {
            self::DAILY => 'Harian',
            self::WEEKLY => 'Mingguan',
            self::MONTHLY => 'Bulanan',
            self::YEARLY => 'Tahunan',
            default => throw new InvalidArgumentException("Frekuensi tidak dikenal: {$frequency}"),
        };
    }

    /**
     * Jadwal berikutnya setelah tanggal tertentu (dipakai setelah tagihan dieksekusi).
     */
    public static function next(string $frequency, CarbonInterface|string $from, ?int $dueDay = null): CarbonImmutable
    {
        $date = self::toCarbon($from);

        return match ($frequency) {
            self::DAILY => $date->addDay(),
            self::WEEKLY => $date->addWeek(),
            self::MONTHLY => self::nextMonthly($date, $dueDay),
            self::YEARLY => $date->addYearNoOverflow(),
            default => throw new InvalidArgumentException("Frekuensi tidak dikenal: {$frequency}"),
        };
    }

    /**
     * Kemunculan pertama pada atau setelah tanggal mulai (dipakai saat membuat template).
     */
    public static function firstOnOrAfter(string $frequency, CarbonInterface|string $start, ?int $dueDay = null): CarbonImmutable
    {
        $date = self::toCarbon($start);

        return match ($frequency) {
            self::DAILY, self::WEEKLY, self::YEARLY => $date,
            self::MONTHLY => self::monthlyOnOrAfter($date, $dueDay),
            default => throw new InvalidArgumentException("Frekuensi tidak dikenal: {$frequency}"),
        };
    }

    private static function nextMonthly(CarbonImmutable $date, ?int $dueDay): CarbonImmutable
    {
        $month = $date->addMonthNoOverflow()->startOfMonth();
        $day = min(max($dueDay ?? $date->day, 1), $month->daysInMonth);

        return $month->setDay($day);
    }

    private static function monthlyOnOrAfter(CarbonImmutable $date, ?int $dueDay): CarbonImmutable
    {
        $day = min(max($dueDay ?? $date->day, 1), $date->daysInMonth);
        $candidate = $date->setDay($day);

        if ($candidate->greaterThanOrEqualTo($date)) {
            return $candidate;
        }

        $nextMonth = $date->addMonthNoOverflow()->startOfMonth();

        return $nextMonth->setDay(min($day, $nextMonth->daysInMonth));
    }

    private static function toCarbon(CarbonInterface|string $date): CarbonImmutable
    {
        return $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date, config('app.timezone'));
    }
}
