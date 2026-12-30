<?php

namespace App\Services;

use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class LetterNumberService
{
    /**
     * Generate registration number for Surat Tugas.
     * Format: [nomor urut]/ST/KEPEG/PERUMDAM/[BULAN ROMAWI]/[TAHUN]
     */
    public static function generateAssignmentNumber(): string
    {
        return self::generateSequenceNumber(
            EmployeeAssignmentLetter::class,
            'letter_number:assignment',
            '/ST/KEPEG/PERUMDAM/',
            false,
        );
    }

    /**
     * Generate registration number for SPPD.
     * Format: [nomor urut]/SPPD/DIR/PERUMDAMTP/[BULAN ROMAWI]/[TAHUN]
     */
    public static function generateBusinessTravelNumber(): string
    {
        return self::generateSequenceNumber(
            EmployeeBusinessTravelLetter::class,
            'letter_number:business_travel',
            '/SPPD/DIR/PERUMDAMTP/',
            true,
        );
    }

    /**
     * @param  class-string  $modelClass
     */
    private static function generateSequenceNumber(
        string $modelClass,
        string $lockPrefix,
        string $middleSegment,
        bool $withTrashed,
    ): string {
        $now = Carbon::now();
        $year = $now->year;
        $monthRoman = self::getRomanMonth($now->month);
        $yearStart = $now->copy()->startOfYear();
        $yearEnd = $now->copy()->endOfYear();

        return Cache::lock("{$lockPrefix}:{$year}", 5)->block(5, function () use (
            $modelClass,
            $middleSegment,
            $monthRoman,
            $year,
            $yearStart,
            $yearEnd,
            $withTrashed,
        ): string {
            $baseQuery = fn () => $withTrashed
                ? $modelClass::withTrashed()
                : $modelClass::query();

            $existingNumbers = $baseQuery()
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->pluck('registration_number');

            $maxSequence = 0;
            foreach ($existingNumbers as $number) {
                if (is_string($number) && preg_match('/^(\d+)\//', $number, $matches)) {
                    $seq = (int) $matches[1];
                    if ($seq > $maxSequence) {
                        $maxSequence = $seq;
                    }
                }
            }

            $next = $maxSequence + 1;

            do {
                $sequence = str_pad((string) $next, 3, '0', STR_PAD_LEFT);
                $candidate = "{$sequence}{$middleSegment}{$monthRoman}/{$year}";
                $next++;
            } while ($baseQuery()->where('registration_number', $candidate)->exists());

            return $candidate;
        });
    }

    /**
     * Convert month number to Roman numeral.
     */
    private static function getRomanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];

        return $map[$month] ?? 'I';
    }
}
