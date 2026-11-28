<?php

namespace App\Support;

use App\Models\PengaturanAplikasi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Aturan jam dan hari kerja aplikasi.
 * Pengaturan dibaca dari database melalui PengaturanAplikasi.
 */
final class WorkCalendar
{
    private static function schedule(): array
    {
        $defaults = [
            'work_start' => config('attendance.work_start', '09:00'),
            'work_end' => config('attendance.work_end', '16:00'),
            'work_days' => config('attendance.work_days', [1, 2, 3, 4, 5]),
            'early_minutes' => config('attendance.early_minutes', 30),
        ];

        $saved = PengaturanAplikasi::getValue('work_schedule', []);

        return array_replace($defaults, (array) $saved);
    }

    public static function isWorkingDay(CarbonInterface $date): bool
    {
        $schedule = self::schedule();

        return in_array(
            $date->dayOfWeekIso,
            $schedule['work_days'],
            true
        );
    }

    public static function workStart(CarbonInterface $date): CarbonImmutable
    {
        $schedule = self::schedule();

        return self::at($date, (string) $schedule['work_start']);
    }

    public static function workEnd(CarbonInterface $date): CarbonImmutable
    {
        $schedule = self::schedule();

        return self::at($date, (string) $schedule['work_end']);
    }

    public static function earlyCutoff(CarbonInterface $date): CarbonImmutable
    {
        $schedule = self::schedule();

        return self::workStart($date)->subMinutes(
            (int) $schedule['early_minutes']
        );
    }

    public static function isHoliday(CarbonInterface $date): bool
    {
        $holidays = PengaturanAplikasi::getValue(
            'holiday_dates',
            config('payroll.holidays', [])
        );

        return in_array(
            $date->toDateString(),
            (array) $holidays,
            true
        );
    }

    public static function isPayableWorkingDay(CarbonInterface $date): bool
    {
        return self::isWorkingDay($date) && !self::isHoliday($date);
    }

    public static function workingDaysBetween(
        CarbonInterface $from,
        CarbonInterface $to
    ): int {
        $count = 0;

        for (
            $day = CarbonImmutable::parse($from->toDateString());
            $day->lte($to);
            $day = $day->addDay()
        ) {
            if (self::isPayableWorkingDay($day)) {
                $count++;
            }
        }

        return $count;
    }

    private static function at(
        CarbonInterface $date,
        string $time
    ): CarbonImmutable {
        return CarbonImmutable::parse($date->toDateString())
            ->setTimeFromTimeString($time);
    }
}