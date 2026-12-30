<?php

namespace App\Services;

use App\Models\AttendanceMachineLog;
use App\Models\AttendanceSchedule;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\MasterOfficeLocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceService
{
    // GPS anti-fake thresholds
    const MAX_GPS_ACCURACY = 150.0; // meter - tolak jika sinyal terlalu lemah

    const MIN_GPS_JITTER = 0.3;   // meter - terlalu statis = mock GPS

    const MAX_SPEED_KMH = 500.0; // km/h  - teleport → tolak

    const SUSPICIOUS_SPEED = 120.0; // km/h  - mencurigakan → flag

    // Lapisan tambahan anti fake GPS
    const MIN_REALISTIC_ACCURACY = 0.5;  // akurasi <= 0.5m tidak realistis

    const PERFECT_ACCURACY = 3.0;  // < 3m + jitter kecil = mencurigakan

    const MAX_GPS_AGE_SECONDS = 120;  // lokasi harus segar

    const REPEAT_COORDINATE_DAYS = 30;   // koordinat identik berulang = flag

    // Indonesian day name mapping (matches AttendanceSchedule.day seeder)
    private const DAY_MAP = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    /**
     * Get allowed attendance states for an employee at a given time (smart dropdown).
     *
     * Rules:
     *  - Dalam window masuk  → check_in
     *  - Dalam window pulang → check_out
     *  - Setelah jam pulang  → ot_in / ot_out (lembur)
     *  - Di luar semua window / tidak ada jadwal → tampilkan check_in + check_out (fallback)
     *  - Ada surat dinas aktif hari ini → +dl_in / dl_out
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function getAllowedStates(Employee $employee, Carbon $now): array
    {
        $dayEng = strtolower($now->format('l'));
        $dayInd = self::DAY_MAP[$dayEng] ?? ucfirst($dayEng);

        // Cek jadwal khusus per-pegawai hari ini (override)
        $special = AttendanceSpecialSchedule::where('employee_id', $employee->id)
            ->where('date', $now->toDateString())
            ->first();

        $schedule = null;
        if (! $special || $special->is_working) {
            $schedule = AttendanceSchedule::where('is_active', true)
                ->where(function ($q) use ($dayInd, $dayEng) {
                    $q->whereRaw('LOWER(day) = ?', [strtolower($dayInd)])
                        ->orWhereRaw('LOWER(day) = ?', [strtolower($dayEng)]);
                })
                ->first();
        }

        $states = [];
        $timeStr = $now->format('H:i:s');

        if ($schedule) {
            $ciStart = $schedule->check_in_start;
            $ciEnd = $schedule->check_in_end;
            $coStart = $schedule->check_out_start;
            $coEnd = $schedule->check_out_end;

            if ($ciStart && $ciEnd && $timeStr >= $ciStart && $timeStr <= $ciEnd) {
                $states[] = ['value' => 'check_in', 'label' => '🟢 Masuk Kerja  ['.substr($ciStart, 0, 5).'–'.substr($ciEnd, 0, 5).']'];
            }

            if ($coStart && $coEnd && $timeStr >= $coStart && $timeStr <= $coEnd) {
                $states[] = ['value' => 'check_out', 'label' => '🔴 Pulang Kerja  ['.substr($coStart, 0, 5).'–'.substr($coEnd, 0, 5).']'];
            }

            if ($coEnd && $timeStr > $coEnd) {
                $states[] = ['value' => 'ot_in',  'label' => '🟣 Lembur Masuk'];
                $states[] = ['value' => 'ot_out', 'label' => '🟣 Lembur Pulang'];
            }
        }

        // Surat dinas aktif → tampilkan opsi Dinas Luar
        if ($this->hasActiveTravelLetter($employee, $now)) {
            $states[] = ['value' => 'dl_in',  'label' => '🔵 Dinas Luar (Berangkat)'];
            $states[] = ['value' => 'dl_out', 'label' => '🔵 Dinas Luar (Kembali)'];
        }

        return $states;
    }

    /**
     * Check if employee has an active business travel letter today.
     */
    public function hasActiveTravelLetter(Employee $employee, Carbon $date): bool
    {
        $dateStr = $date->toDateString();
        $excluded = ['rejected', 'ditolak', 'cancelled', 'dibatalkan'];

        if (EmployeeBusinessTravelLetter::where('employee_id', $employee->id)
            ->where('start_date', '<=', $dateStr)
            ->where('end_date', '>=', $dateStr)
            ->whereNotIn('status', $excluded)
            ->exists()
        ) {
            return true;
        }

        // Cek sebagai pegawai tambahan
        return EmployeeBusinessTravelLetter::where('start_date', '<=', $dateStr)
            ->where('end_date', '>=', $dateStr)
            ->whereNotIn('status', $excluded)
            ->where(function ($q) use ($employee) {
                $q->whereJsonContains('additional_employee_ids', (string) $employee->id)
                    ->orWhereJsonContains('additional_employee_ids', $employee->id);
            })
            ->exists();
    }

    /**
     * Validate GPS for online attendance — anti-fake berlapis.
     *
     * Layer 1: Akurasi GPS (sinyal lemah → tolak)
     * Layer 2: Jitter check (terlalu statis → suspected mock)
     * Layer 3: Radius kantor (di luar kantor → tolak)
     *
     * @return array{valid: bool, reason: string|null, distance: int|null, suspected_fake: bool, location: MasterOfficeLocation|null}
     */
    public function validateGps(
        Employee $employee,
        float $lat,
        float $lng,
        float $accuracy,
        float $jitter,
        ?int $officeLocationId = null,
        ?int $gpsTimestamp = null
    ): array {
        $suspectedFake = false;
        $flagReasons = [];

        // Layer 1: Akurasi terlalu buruk
        if ($accuracy > self::MAX_GPS_ACCURACY) {
            return [
                'valid' => false,
                'reason' => "Sinyal GPS terlalu lemah (akurasi: {$accuracy}m). Pindah ke area terbuka dan coba lagi.",
                'distance' => null,
                'suspected_fake' => false,
                'location' => null,
            ];
        }

        // Layer 1b: Koordinat nol / akurasi tidak wajar
        if ($lat === 0.0 && $lng === 0.0) {
            return [
                'valid' => false,
                'reason' => 'Koordinat lokasi tidak valid. Aktifkan GPS dan coba lagi.',
                'distance' => null,
                'suspected_fake' => true,
                'location' => null,
            ];
        }

        if ($accuracy <= self::MIN_REALISTIC_ACCURACY) {
            return [
                'valid' => false,
                'reason' => 'Akurasi GPS tidak wajar. Matikan aplikasi lokasi palsu, aktifkan GPS asli lalu coba lagi.',
                'distance' => null,
                'suspected_fake' => true,
                'location' => null,
            ];
        }

        // Layer 1c: Umur data lokasi
        if ($gpsTimestamp !== null) {
            $age = now()->timestamp - $gpsTimestamp;

            if ($age > self::MAX_GPS_AGE_SECONDS) {
                return [
                    'valid' => false,
                    'reason' => 'Data lokasi sudah kedaluwarsa. Tunggu GPS memperbarui posisi lalu coba lagi.',
                    'distance' => null,
                    'suspected_fake' => false,
                    'location' => null,
                ];
            }

            if ($age < -30) {
                return [
                    'valid' => false,
                    'reason' => 'Waktu perangkat tidak sinkron dengan server. Perbaiki jam perangkat lalu coba lagi.',
                    'distance' => null,
                    'suspected_fake' => true,
                    'location' => null,
                ];
            }
        }

        // Layer 2: Jitter terlalu kecil + akurasi terlalu bagus = mock GPS
        // GPS asli selalu bergerak ±2-20m. Jitter < 0.3m + akurasi < 10m = mencurigakan.
        if ($jitter < self::MIN_GPS_JITTER && $accuracy < 10.0) {
            $suspectedFake = true;
            $flagReasons[] = "Statis (jitter: {$jitter}m) — terindikasi GPS palsu";
        }

        if ($accuracy < self::PERFECT_ACCURACY && $jitter < 1.0) {
            $suspectedFake = true;
            $flagReasons[] = "Akurasi terlalu sempurna ({$accuracy}m) — terindikasi lokasi palsu";
        }

        // Layer 2b: koordinat identik berulang dalam 30 hari
        $repeated = EmployeeAttendanceRecord::query()
            ->where('pin', $employee->attendancePin())
            ->where('source', 'online')
            ->where('check_latitude', $lat)
            ->where('check_longitude', $lng)
            ->where('attendance_time', '>=', now()->subDays(self::REPEAT_COORDINATE_DAYS))
            ->exists();

        if ($repeated) {
            $suspectedFake = true;
            $flagReasons[] = 'Koordinat identik dengan absensi sebelumnya — perlu verifikasi';
        }

        // Layer 3: Radius kantor
        $distance = null;
        $location = null;

        if ($officeLocationId) {
            $location = MasterOfficeLocation::find($officeLocationId);
        }
        if (! $location) {
            $result = MasterOfficeLocation::getClosestLocation($lat, $lng, $employee->departments_id);
            $location = $result ? $result['location'] : null;
        }

        if (! $location || ! $location->latitude || ! $location->longitude) {
            return [
                'valid' => false,
                'reason' => 'Lokasi kantor belum dikonfigurasi. Hubungi HR sebelum melakukan absensi.',
                'distance' => null,
                'suspected_fake' => false,
                'location' => null,
            ];
        }

        if ($location->latitude && $location->longitude) {
            $distance = (int) round(MasterOfficeLocation::calculateDistance(
                (float) $location->latitude,
                (float) $location->longitude,
                $lat,
                $lng
            ));
            $maxRadius = $location->radius ?: 100;

            if ($distance > $maxRadius) {
                return [
                    'valid' => false,
                    'reason' => "Anda berada {$distance}m dari {$location->name} (batas: {$maxRadius}m).",
                    'distance' => $distance,
                    'suspected_fake' => $suspectedFake,
                    'location' => $location,
                ];
            }
        }

        return [
            'valid' => true,
            'reason' => ! empty($flagReasons) ? implode('; ', $flagReasons) : null,
            'distance' => $distance,
            'suspected_fake' => $suspectedFake,
            'location' => $location,
        ];
    }

    /**
     * Layer 4: Speed/teleport anomaly check.
     * Bandingkan posisi saat ini vs absensi online terakhir 24 jam.
     *
     * @return array{ok: bool, reject: bool, message: string|null}
     */
    public function checkSpeedAnomaly(Employee $employee, float $lat, float $lng): array
    {
        $last = EmployeeAttendanceRecord::where('pin', $employee->attendancePin())
            ->whereNotNull('check_latitude')
            ->whereNotNull('check_longitude')
            ->where('source', 'online')
            ->where('attendance_time', '>=', now()->subHours(24))
            ->latest('attendance_time')
            ->first();

        if (! $last) {
            return ['ok' => true, 'reject' => false, 'message' => null];
        }

        $distanceM = MasterOfficeLocation::calculateDistance(
            (float) $last->check_latitude,
            (float) $last->check_longitude,
            $lat,
            $lng
        );
        $timeDiffSeconds = max(1, (int) abs($last->attendance_time->diffInSeconds(now())));
        $speedKmh = ($distanceM / 1000) / ($timeDiffSeconds / 3600);

        if ($speedKmh > self::MAX_SPEED_KMH) {
            return [
                'ok' => false,
                'reject' => true,
                'message' => sprintf(
                    'Perpindahan tidak mungkin: %.0fkm dalam %s menit (%.0f km/jam).',
                    $distanceM / 1000,
                    round($timeDiffSeconds / 60),
                    $speedKmh
                ),
            ];
        }

        if ($speedKmh > self::SUSPICIOUS_SPEED) {
            return [
                'ok' => true,
                'reject' => false,
                'message' => sprintf(
                    'Lokasi mencurigakan: perpindahan %.0fkm dari absensi sebelumnya.',
                    $distanceM / 1000
                ),
            ];
        }

        return ['ok' => true, 'reject' => false, 'message' => null];
    }

    /**
     * Hitung attendance_status berdasarkan state + jadwal.
     */
    public function calculateAttendanceStatus(string $state, Carbon $attendanceTime): string
    {
        if (! in_array($state, ['check_in', 'check_out'])) {
            return 'on_time';
        }

        $dayEng = strtolower($attendanceTime->format('l'));
        $dayInd = self::DAY_MAP[$dayEng] ?? ucfirst($dayEng);

        $schedule = AttendanceSchedule::where('is_active', true)
            ->where(function ($q) use ($dayInd, $dayEng) {
                $q->whereRaw('LOWER(day) = ?', [strtolower($dayInd)])
                    ->orWhereRaw('LOWER(day) = ?', [strtolower($dayEng)]);
            })
            ->first();

        if (! $schedule) {
            return 'on_time';
        }

        $timeStr = $attendanceTime->format('H:i:s');

        if ($state === 'check_in') {
            $limit = $schedule->late_threshold ?: $schedule->check_in_end;

            return ($limit && $timeStr > $limit) ? 'late' : 'on_time';
        }

        return ($schedule->check_out_start && $timeStr < $schedule->check_out_start)
            ? 'early_out'
            : 'on_time';
    }

    public static function markDuplicates(Collection $records): Collection
    {
        // Process Records for Duplicates (ASC order for logical processing)
        $records = $records->sortBy('timestamp');
        $grouped = $records->groupBy(function ($item) {
            return $item->timestamp->toDateString().'_'.$item->pin.'_'.$item->type;
        });

        foreach ($grouped as $group) {
            if ($group->count() > 1) {
                $type = (string) $group->first()->type;
                // Logic:
                // For IN (0, 3, 4), take the EARLIEST (min timestamp)
                // For OUT (1, 5), take the LATEST (max timestamp)
                if (in_array($type, ['0', '3', '4'])) {
                    $primaryId = $group->sortBy('timestamp')->first()->id;
                } elseif (in_array($type, ['1', '5'])) {
                    $primaryId = $group->sortByDesc('timestamp')->first()->id;
                } else {
                    $primaryId = $group->sortBy('timestamp')->first()->id;
                }

                foreach ($group as $log) {
                    $log->is_record_duplicate = ($log->id !== $primaryId);
                }
            } elseif ($group->count() === 1) {
                $group->first()->is_record_duplicate = false;
            }
        }

        return $records;
    }

    /**
     * Get monthly attendance statistics for an employee from raw logs.
     */
    public static function getMonthlyStatsForEmployee(Employee $employee, int $month, int $year): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $today = now()->isSameMonth($startOfMonth) ? now() : $endOfMonth;

        // 1. Fetch raw logs
        $logs = AttendanceMachineLog::where('pin', $employee->pin)
            ->whereBetween('timestamp', [$startOfMonth, $endOfMonth])
            ->orderBy('timestamp', 'asc')
            ->get();

        // Mark duplicates to identifies "valid" entries
        $processedLogs = self::markDuplicates($logs);

        // 2. Presence & Late (merge machine logs with online check-in records)
        $validCheckIns = $processedLogs->where('is_record_duplicate', false)->where('type', '0');
        $presenceDateMap = [];
        $lateDateMap = [];

        $schedules = AttendanceSchedule::where('is_active', true)->get();

        foreach ($validCheckIns as $log) {
            $dateKey = $log->timestamp->format('Y-m-d');
            $presenceDateMap[$dateKey] = true;

            $dayName = $log->timestamp->format('l');
            $dayInd = self::DAY_MAP[strtolower($dayName)] ?? $dayName;
            $sched = $schedules->first(fn ($schedule) => strcasecmp(trim((string) $schedule->day), $dayName) === 0
                || strcasecmp(trim((string) $schedule->day), $dayInd) === 0);
            $threshold = $sched ? $sched->late_threshold : '07:30:59';
            if ($log->timestamp->format('H:i:s') > $threshold) {
                $lateDateMap[$dateKey] = true;
            }
        }

        $onlineCheckIns = EmployeeAttendanceRecord::query()
            ->select(['attendance_time', 'attendance_status'])
            ->where('pin', $employee->attendancePin())
            ->where('source', 'online')
            ->whereIn('state', ['check_in', 'in', 'dl_in'])
            ->whereBetween('attendance_time', [$startOfMonth, $endOfMonth])
            ->get();

        foreach ($onlineCheckIns as $record) {
            $dateKey = Carbon::parse($record->attendance_time)->format('Y-m-d');
            $presenceDateMap[$dateKey] = true;

            if ($record->attendance_status === 'late') {
                $lateDateMap[$dateKey] = true;
            }
        }

        $presenceDays = collect(array_keys($presenceDateMap));
        $lateCount = count($lateDateMap);

        // 3. Permits/Leave (catch multi-month overlaps and clamp to [$startOfMonth, $today])
        $startStr = $startOfMonth->toDateString();
        $todayStr = $today->toDateString();
        $permits = $employee->employeePermissions()
            ->where('approval_status', 'approved')
            ->where('start_permission_date', '<=', $todayStr)
            ->where('end_permission_date', '>=', $startStr)
            ->get();

        $permitDateMap = [];
        foreach ($permits as $permit) {
            if (! $permit->start_permission_date || ! $permit->end_permission_date) {
                continue;
            }

            $cursor = Carbon::parse(max($startStr, $permit->start_permission_date->toDateString()));
            $permEnd = Carbon::parse(min($todayStr, $permit->end_permission_date->toDateString()));

            while ($cursor <= $permEnd) {
                $permitDateMap[$cursor->toDateString()] = true;
                $cursor->addDay();
            }
        }

        $permitDays = count($permitDateMap);

        // 4. Overtime
        $otIn = $processedLogs->where('is_record_duplicate', false)->where('type', '4');
        $otOut = $processedLogs->where('is_record_duplicate', false)->where('type', '5');

        $totalMinutes = 0;
        foreach ($otIn as $in) {
            $out = $otOut->where('timestamp', '>', $in->timestamp)
                ->where('timestamp', '<', $in->timestamp->copy()->endOfDay())
                ->first();
            if ($out) {
                $totalMinutes += $in->timestamp->diffInMinutes($out->timestamp);
            }
        }

        $hours = floor($totalMinutes / 60);
        $mins = $totalMinutes % 60;

        // 5. Workdays & Absence using active schedules + special schedule overrides
        $specialSchedules = AttendanceSpecialSchedule::where('employee_id', $employee->id)
            ->whereBetween('date', [$startStr, $todayStr])
            ->get();

        $specialOverrideMap = [];
        $specialScheduleDays = 0;
        foreach ($specialSchedules as $special) {
            $dateStr = $special->date->toDateString();
            $specialOverrideMap[$dateStr] = (bool) $special->is_working;
            if (! $special->is_working && in_array($special->type, ['libur_nasional', 'cuti_bersama'], true)) {
                $specialScheduleDays++;
            }
        }

        $activeDaySet = [];
        foreach ($schedules as $sched) {
            $activeDaySet[strtolower(trim((string) $sched->day))] = true;
        }
        $hasSchedules = $activeDaySet !== [];

        $effectiveWorkDays = 0;
        $current = $startOfMonth->copy()->startOfDay();
        $todayEnd = $today->copy()->startOfDay();
        while ($current <= $todayEnd) {
            $dateStr = $current->toDateString();

            if (array_key_exists($dateStr, $specialOverrideMap)) {
                if ($specialOverrideMap[$dateStr]) {
                    $effectiveWorkDays++;
                }
            } elseif ($hasSchedules) {
                $dayEng = strtolower($current->format('l'));
                $dayInd = strtolower(self::DAY_MAP[$dayEng] ?? $dayEng);
                if (isset($activeDaySet[$dayInd]) || isset($activeDaySet[$dayEng])) {
                    $effectiveWorkDays++;
                }
            } elseif (! $current->isSunday()) {
                $effectiveWorkDays++;
            }

            $current->addDay();
        }

        $absenceDays = max(0, $effectiveWorkDays - $presenceDays->count() - $permitDays);

        return [
            'presence' => $presenceDays->count(),
            'late' => $lateCount,
            'permit' => $permitDays,
            'holiday' => $specialScheduleDays,
            'absence' => $absenceDays,
            'overtime_count' => $otIn->count(),
            'overtime_hours' => "{$hours}j {$mins}m",
            'work_days' => $effectiveWorkDays,
        ];
    }
}
