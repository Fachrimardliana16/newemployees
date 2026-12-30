<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivityTrait;

class PayrollFormula extends Model
{
    use SoftDeletes, LogsActivityTrait;

    protected $fillable = [
        'formula_name',
        'formula_code',
        'applies_to',
        'applies_to_value',
        'formula_components',
        'calculation_rules',
        'percentage_multiplier',
        'is_active',
        'description',
        'users_id',
    ];

    protected $casts = [
        'formula_components' => 'array',
        'percentage_multiplier' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public static function getAppliesToOptions(): array
    {
        return [
            'status' => 'Status Pegawai',
            'grade' => 'Golongan/Pangkat',
            'position' => 'Jabatan',
            'all' => 'Semua Pegawai',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForEmployee($query, Employee $employee)
    {
        $statusName = $employee->employmentStatus?->name;

        $gradeValues = array_values(array_filter([
            $employee->grade?->name,
            $employee->basic_salary_id ? (string) $employee->basic_salary_id : null,
        ], fn ($value) => $value !== null && $value !== ''));

        $positionValues = array_values(array_filter([
            $employee->position?->name,
            $employee->employee_position_id ? (string) $employee->employee_position_id : null,
        ], fn ($value) => $value !== null && $value !== ''));

        return $query->where(function ($q) use ($statusName, $gradeValues, $positionValues) {
            $q->where('applies_to', 'all');

            if ($statusName) {
                $q->orWhere(function ($q2) use ($statusName) {
                    $q2->where('applies_to', 'status')
                        ->where('applies_to_value', $statusName);
                });
            }

            if ($gradeValues !== []) {
                $q->orWhere(function ($q3) use ($gradeValues) {
                    $q3->where('applies_to', 'grade')
                        ->whereIn('applies_to_value', $gradeValues);
                });
            }

            if ($positionValues !== []) {
                $q->orWhere(function ($q4) use ($positionValues) {
                    $q4->where('applies_to', 'position')
                        ->whereIn('applies_to_value', $positionValues);
                });
            }
        });
    }
}
