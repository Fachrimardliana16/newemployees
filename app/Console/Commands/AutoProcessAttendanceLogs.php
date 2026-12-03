<?php

namespace App\Console\Commands;

use App\Models\AttendanceMachineLog;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use Illuminate\Console\Command;

class AutoProcessAttendanceLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:auto-process {--date= : Process logs for specific date (Y-m-d format)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically process attendance machine logs to attendance records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $date = $this->option('date') ? \Carbon\Carbon::parse($this->option('date')) : today();

        $this->info("Processing attendance logs for: {$date->format('Y-m-d')}");

        $count = 0;

        AttendanceMachineLog::query()
            ->with('machine:id,name,master_office_location_id')
            ->whereDate('timestamp', $date)
            ->chunkById(500, function ($logs) use (&$count): void {
                $pins = $logs->pluck('pin')->unique()->values()->all();
                $employees = Employee::query()->whereIn('pin', $pins)->pluck('name', 'pin')->all();
                $timestamps = $logs->pluck('timestamp')->map(fn ($timestamp) => $timestamp->format('Y-m-d H:i:s'))->all();

                if ($timestamps === []) {
                    return;
                }

                $minTimestamp = min($timestamps);
                $maxTimestamp = max($timestamps);

                $existing = EmployeeAttendanceRecord::query()
                    ->whereIn('pin', $pins)
                    ->whereBetween('attendance_time', [$minTimestamp, $maxTimestamp])
                    ->get(['pin', 'attendance_time', 'state'])
                    ->mapWithKeys(fn ($row) => [$row->pin.'|'.$row->attendance_time->format('Y-m-d H:i:s').'|'.$row->state => true])
                    ->all();

                $rows = [];
                $now = now();

                foreach ($logs as $log) {
                    $state = match ((string) $log->type) {
                        '0' => 'check_in',
                        '1' => 'check_out',
                        '2' => 'break_out',
                        '3' => 'break_in',
                        '4' => 'ot_in',
                        '5' => 'ot_out',
                        default => 'check_in',
                    };

                    $key = $log->pin.'|'.$log->timestamp->format('Y-m-d H:i:s').'|'.$state;

                    if (isset($existing[$key])) {
                        continue;
                    }

                    $rows[] = [
                        'pin' => $log->pin,
                        'employee_name' => $employees[$log->pin] ?? 'Unknown (PIN: '.$log->pin.')',
                        'attendance_time' => $log->timestamp->format('Y-m-d H:i:s'),
                        'state' => $state,
                        'attendance_status' => 'on_time',
                        'device' => $log->machine?->name,
                        'office_location_id' => $log->machine?->master_office_location_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    EmployeeAttendanceRecord::insert($rows);
                    $count += count($rows);
                }
            });

        if ($count === 0) {
            $this->warn('No new attendance logs to process for this date.');

            return 0;
        }

        $this->info("✅ Processed {$count} attendance logs.");

        return 0;
    }
}
