<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSchedule extends Model
{
    use \Spatie\Activitylog\Traits\LogsActivity;

    protected $fillable = [
        'day',
        'check_in_start',
        'check_in_end',
        'check_out_start',
        'check_out_end',
        'late_threshold',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function forDay(string $dayName): ?self
    {
        $map = [
            'monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu',
            'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu',
            'sunday' => 'Minggu',
        ];
        $dayInd = $map[strtolower($dayName)] ?? $dayName;

        return static::query()
            ->where('is_active', true)
            ->where(function ($query) use ($dayName, $dayInd): void {
                $query->whereRaw('LOWER(day) = ?', [strtolower($dayName)])
                    ->orWhereRaw('LOWER(day) = ?', [strtolower($dayInd)]);
            })
            ->first();
    }

    public function getActivitylogOptions(): \Spatie\Activitylog\LogOptions
    {
        return \Spatie\Activitylog\LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
