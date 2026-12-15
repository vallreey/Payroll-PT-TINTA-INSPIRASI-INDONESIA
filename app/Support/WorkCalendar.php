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
    /**
     * @return array{
     *     work_start: string,
     *     work_end: string,
     *     daily_schedules: array<int, array{work_start: string, work_end: string}>,
     *     work_days: list<int>,
     *     early_minutes: int,
     *     late_tolerance_minutes: int,
     *     auto_approve_on_time: bool
     * }
     */
    private static function schedule(): array
    {
        $defaults = [
            'work_start' => config('attendance.work_start', '09:00'),
            'work_end' => config('attendance.work_end', '16:00'),
            'daily_schedules' => [],
            'work_days' => config('attendance.work_days', [1, 2, 3, 4, 5]),
            'early_minutes' => config('attendance.early_minutes', 30),
            'late_tolerance_minutes' => config('attendance.late_tolerance_minutes', 0),
            'auto_approve_on_time' => config('attendance.auto_approve_on_time', true),
        ];

        $saved = PengaturanAplikasi::getValue('work_schedule', []);

        $schedule = array_replace($defaults, (array) $saved);
        $schedule['work_start'] = (string) $schedule['work_start'];
        $schedule['work_end'] = (string) $schedule['work_end'];
        $savedDailySchedules = is_array($schedule['daily_schedules']) ? $schedule['daily_schedules'] : [];
        $schedule['daily_schedules'] = [];
        foreach (range(1, 7) as $day) {
            $daySchedule = $savedDailySchedules[$day] ?? [];
            $daySchedule = is_array($daySchedule) ? $daySchedule : [];
            $schedule['daily_schedules'][$day] = [
                'work_start' => (string) ($daySchedule['work_start'] ?? $schedule['work_start']),
                'work_end' => (string) ($daySchedule['work_end'] ?? $schedule['work_end']),
            ];
        }
        $schedule['work_days'] = array_values(array_map('intval', (array) $schedule['work_days']));
        $schedule['early_minutes'] = (int) $schedule['early_minutes'];
        $schedule['late_tolerance_minutes'] = (int) $schedule['late_tolerance_minutes'];
        $schedule['auto_approve_on_time'] = (bool) $schedule['auto_approve_on_time'];

        return $schedule;
    }

    /** @return array<string, mixed> */
    public static function settings(): array
    {
        return self::schedule();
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
        $day = (int) $date->dayOfWeekIso;

        return self::at($date, $schedule['daily_schedules'][$day]['work_start']);
    }

    public static function lateCutoff(CarbonInterface $date): CarbonImmutable
    {
        $schedule = self::schedule();

        return self::workStart($date)
            ->addMinutes((int) $schedule['late_tolerance_minutes']);
    }

    public static function workEnd(CarbonInterface $date): CarbonImmutable
    {
        $schedule = self::schedule();
        $day = (int) $date->dayOfWeekIso;

        return self::at($date, $schedule['daily_schedules'][$day]['work_end']);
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
        return self::isWorkingDay($date) && ! self::isHoliday($date);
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
