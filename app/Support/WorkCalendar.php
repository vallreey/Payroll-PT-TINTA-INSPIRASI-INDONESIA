<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Aturan jam & hari kerja dari config/attendance.php. Satu-satunya tempat aturan ini dihitung. */
final class WorkCalendar
{
    public static function isWorkingDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, config('attendance.work_days', [1, 2, 3, 4, 5]), true);
    }

    /** Jam masuk pada tanggal tersebut. */
    public static function workStart(CarbonInterface $date): CarbonImmutable
    {
        return self::at($date, (string) config('attendance.work_start', '09:00'));
    }

    public static function workEnd(CarbonInterface $date): CarbonImmutable
    {
        return self::at($date, (string) config('attendance.work_end', '16:00'));
    }

    /** Check-in pada atau sebelum waktu ini dianggap "Early Clock In". */
    public static function earlyCutoff(CarbonInterface $date): CarbonImmutable
    {
        return self::workStart($date)->subMinutes((int) config('attendance.early_minutes', 30));
    }

    /** Hari libur nasional/cuti bersama yang diisi di config/payroll.php (PAYROLL_HOLIDAYS). */
    public static function isHoliday(CarbonInterface $date): bool
    {
        return in_array($date->toDateString(), config('payroll.holidays', []), true);
    }

    /** Hari kerja yang bukan hari libur. Dipakai untuk total hari izin/cuti dan potongan gaji. */
    public static function isPayableWorkingDay(CarbonInterface $date): bool
    {
        return self::isWorkingDay($date) && ! self::isHoliday($date);
    }

    /** Jumlah hari kerja (bukan libur) pada rentang tanggal, batas awal dan akhir ikut dihitung. */
    public static function workingDaysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $count = 0;
        for ($day = CarbonImmutable::parse($from->toDateString()); $day->lte($to); $day = $day->addDay()) {
            if (self::isPayableWorkingDay($day)) {
                $count++;
            }
        }

        return $count;
    }

    private static function at(CarbonInterface $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString())->setTimeFromTimeString($time);
    }
}
