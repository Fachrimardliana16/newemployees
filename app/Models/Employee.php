<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use App\Traits\LogsActivityTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Employee extends Model
{
    use LogsActivityTrait, SoftDeletes;

    // users_id is the employee's login link, not an audit/creator column.
    // HasUserTracking would otherwise reassign every new employee to the
    // currently authenticated HR user.
    protected $fillable = [
        'pin',
        'nippam',
        'name',
        'place_birth',
        'date_birth',
        'gender',
        'religion',
        'age',
        'address',
        'blood_type',
        'marital_status',
        'phone_number',
        'id_number',
        'familycard_number',
        'npwp_number',
        'bank_account_number',
        'bpjs_tk_number',
        'bpjs_tk_status',
        'bpjs_kes_number',
        'bpjs_kes_status',
        'bpjs_kes_class',
        'rek_dplk_pribadi',
        'rek_dplk_bersama',
        'dapenma_number',
        'dapenma_phdp',
        'dapenma_status',
        'username',
        'email',
        'office_email',
        'password',
        'image',
        'leave_balance',
        'entry_date',
        'probation_appointment_date',
        'permanent_appointment_date',
        'length_service',
        'retirement',
        'employment_status_id',
        'master_employee_agreement_id',
        'agreement_date_start',
        'agreement_date_end',
        'employee_education_id',
        'grade_date_start',
        'grade_date_end',
        'basic_salary_id',
        'periodic_salary_date_start',
        'periodic_salary_date_end',
        'employee_position_id',
        'departments_id',
        'sub_department_id',
        'bagian_id',
        'cabang_id',
        'unit_id',
        'employee_service_grade_id',
        'non_permanent_salary_id',
        'users_id',
        'account_user_id',
        'next_kgb_date',
        'next_promotion_date',
    ];

    protected $casts = [
        'date_birth' => 'date',
        'entry_date' => 'date',
        'probation_appointment_date' => 'date',
        'permanent_appointment_date' => 'date',
        'agreement_date_start' => 'date',
        'agreement_date_end' => 'date',
        'grade_date_start' => 'date',
        'grade_date_end' => 'date',
        'periodic_salary_date_start' => 'date',
        'periodic_salary_date_end' => 'date',
        'retirement' => 'date',
        'next_kgb_date' => 'date',
        'next_promotion_date' => 'date',
        'id_number' => SafeEncrypted::class,
        'familycard_number' => SafeEncrypted::class,
        'npwp_number' => SafeEncrypted::class,
        'bank_account_number' => SafeEncrypted::class,
        'bpjs_tk_number' => SafeEncrypted::class,
        'bpjs_kes_number' => SafeEncrypted::class,
        'rek_dplk_pribadi' => SafeEncrypted::class,
        'rek_dplk_bersama' => SafeEncrypted::class,
        'dapenma_number' => SafeEncrypted::class,
        'dapenma_phdp' => 'float',
        'password' => 'hashed',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Runtime cache untuk menghindari dekripsi ulang field encrypted per baris.
     * Di-reset otomatis karena hanya ada di memori PHP (tidak di-persist).
     */
    private array $_computedCache = [];

    // Mutator untuk kolom decimal agar string kosong dikonversi ke null
    public function setDapenmaPhdpAttribute($value): void
    {
        $this->attributes['dapenma_phdp'] = ($value === '' || $value === null) ? null : $value;
    }

    // Boot method untuk auto-generate fields
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($employee) {
            $employee->generateAutomaticFields();
        });

        static::updating(function ($employee) {
            $employee->generateAutomaticFields();
        });

        static::saved(function (): void {
            \App\Support\AppCache::forgetEmployeeStats();
            \App\Support\EmployeeResolver::forgetCache();
        });

        static::deleted(function (): void {
            \App\Support\AppCache::forgetEmployeeStats();
            \App\Support\EmployeeResolver::forgetCache();
        });

        static::restored(function (): void {
            \App\Support\AppCache::forgetEmployeeStats();
            \App\Support\EmployeeResolver::forgetCache();
        });
    }

    /**
     * Generate automatic fields
     */
    protected function generateAutomaticFields()
    {
        // Auto-generate age and retirement date (56 years from birth date)
        if ($this->date_birth) {
            $this->retirement = $this->date_birth->copy()->addYears(56);
            $this->age = $this->date_birth->age;
        }

        // Auto-generate username from first name
        if ($this->name && ! $this->username) {
            $firstName = Str::slug(Str::before($this->name, ' '), '');
            $username = $firstName;
            $counter = 1;

            // Check for duplicates (including soft-deleted rows) and add number if needed
            while (static::withTrashed()->where('username', $username)->where('id', '!=', $this->id ?? 0)->exists()) {
                $username = $firstName.$counter;
                $counter++;
            }

            $this->username = $username;
        }

        // Auto-generate NIPPAM if empty
        if (! $this->nippam) {
            $this->nippam = static::generateNippam($this->date_birth);
        }

        // Auto-generate PIN if empty
        if (! $this->pin) {
            $this->pin = static::generatePin();
        }

        // Auto-generate next due dates for markers only when start date changes or target is empty
        if ($this->periodic_salary_date_start && ($this->isDirty('periodic_salary_date_start') || empty($this->next_kgb_date))) {
            $this->next_kgb_date = $this->periodic_salary_date_start->copy()->addYears(2);
        }

        if ($this->grade_date_start && ($this->isDirty('grade_date_start') || empty($this->next_promotion_date))) {
            $this->next_promotion_date = $this->grade_date_start->copy()->addYears(4);
        }
    }

    /**
     * Generate unique NIPPAM
     */
    public static function generateNippam($dateBirth = null): string
    {
        $birthDate = $dateBirth ? Carbon::parse($dateBirth) : now();
        $prefix = $birthDate->format('ym');

        return Cache::lock('employee:nippam:'.$prefix, 5)->block(5, function () use ($prefix) {
            $isSqlite = static::query()->getConnection()->getDriverName() === 'sqlite';

            $lastEmployee = static::withTrashed()
                ->where('nippam', 'like', $prefix.'%')
                ->whereRaw('LENGTH(nippam) = 9')
                ->whereRaw($isSqlite
                    ? "SUBSTR(nippam, 5, 5) GLOB '[0-9][0-9][0-9][0-9][0-9]'"
                    : 'SUBSTR(nippam, 5, 5) REGEXP "^[0-9]{5}$"')
                ->orderByDesc('nippam')
                ->first();

            $nextNumber = $lastEmployee
                ? ((int) substr((string) $lastEmployee->nippam, 4, 5)) + 1
                : 1;

            do {
                $candidate = $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
                $nextNumber++;
            } while (static::withTrashed()->where('nippam', $candidate)->exists());

            return $candidate;
        });
    }

    /**
     * Generate unique PIN for attendance machine.
     */
    public static function generatePin(): string
    {
        return Cache::lock('employee:pin', 5)->block(5, function () {
            $isSqlite = static::query()->getConnection()->getDriverName() === 'sqlite';

            $lastPin = (int) static::withTrashed()
                ->whereNotNull('pin')
                ->whereRaw($isSqlite ? "pin NOT GLOB '*[^0-9]*'" : "pin REGEXP '^[0-9]+$'")
                ->selectRaw($isSqlite
                    ? 'COALESCE(MAX(CAST(pin AS INTEGER)), 0) as max_pin'
                    : 'COALESCE(MAX(CAST(pin AS UNSIGNED)), 0) as max_pin')
                ->value('max_pin');

            $nextPin = $lastPin > 0 ? $lastPin + 1 : 1001;

            while (static::withTrashed()->where('pin', (string) $nextPin)->exists()) {
                $nextPin++;
            }

            return (string) $nextPin;
        });
    }

    /**
     * Attendance records use the machine PIN when available. Older records
     * and employees without a machine PIN fall back to the employee ID.
     */
    public function attendancePin(): string
    {
        return (string) ($this->pin ?: $this->id);
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function accountUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_user_id');
    }

    public function employmentStatus(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeStatusEmployment::class, 'employment_status_id');
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeAgreement::class, 'master_employee_agreement_id');
    }

    public function education(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeEducation::class, 'employee_education_id');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeGrade::class, 'basic_salary_id');
    }

    public function serviceGrade(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeServiceGrade::class, 'employee_service_grade_id');
    }

    public function nonPermanentSalary(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeeNonPermanentSalary::class, 'non_permanent_salary_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(MasterEmployeePosition::class, 'employee_position_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(MasterDepartment::class, 'departments_id');
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(MasterSubDepartment::class, 'sub_department_id');
    }

    public function bagian(): BelongsTo
    {
        return $this->belongsTo(MasterDepartment::class, 'bagian_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(MasterDepartment::class, 'cabang_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(MasterDepartment::class, 'unit_id');
    }

    // One-to-Many Relationships
    public function promotions(): HasMany
    {
        return $this->hasMany(EmployeePromotion::class);
    }

    public function periodicSalaryIncreases(): HasMany
    {
        return $this->hasMany(EmployeePeriodicSalaryIncrease::class, 'employee_id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(EmployeeMutation::class);
    }

    public function careerMovements(): HasMany
    {
        return $this->hasMany(EmployeeCareerMovement::class, 'employee_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(EmployeeAppointment::class, 'employee_id');
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class);
    }

    public function families(): HasMany
    {
        return $this->hasMany(EmployeeFamily::class, 'employees_id');
    }

    public function employeeAgreements(): HasMany
    {
        return $this->hasMany(EmployeeAgreement::class, 'email', 'email');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(EmployeeAttendanceRecord::class, 'pin', 'pin');
    }

    public function attendanceMachineLogs(): HasMany
    {
        return $this->hasMany(AttendanceMachineLog::class, 'pin', 'pin');
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class, 'employee_id');
    }

    public function assignmentLetters(): HasMany
    {
        return $this->hasMany(EmployeeAssignmentLetter::class, 'assigning_employee_id');
    }

    public function businessTravelLetters(): HasMany
    {
        return $this->hasMany(EmployeeBusinessTravelLetter::class, 'employee_id');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(EmployeeDailyReport::class, 'employee_id');
    }

    public function employeePermissions(): HasMany
    {
        return $this->hasMany(EmployeePermission::class, 'employee_id');
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(EmployeeBenefit::class, 'employee_id');
    }

    public function salaryCuts(): HasMany
    {
        return $this->hasMany(EmployeeSalaryCut::class, 'employee_id');
    }

    /**
     * Get the job application associated with this employee's email.
     */
    public function jobApplication(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'email', 'email');
    }

    /**
     * Get the interview processes associated with this employee's applications.
     */
    public function interviewProcesses(): HasManyThrough
    {
        return $this->hasManyThrough(
            InterviewProcess::class,
            JobApplication::class,
            'email',
            'job_application_id',
            'email',
            'id'
        );
    }

    // Helper Methods
    public function getLatestPromotionAttribute()
    {
        return $this->promotions()->latest('promotion_date')->first();
    }

    public function getCurrentSalaryAttribute()
    {
        return $this->salaries()->latest()->first();
    }

    public function getRemainingLeaveBalanceAttribute(): int
    {
        $usedLeave = $this->employeePermissions()
            ->with('permission:id,name')
            ->whereHas('permission', function ($query) {
                $query->where('name', 'LIKE', '%cuti%')
                    ->orWhere('name', 'LIKE', '%leave%');
            })
            ->where('approval_status', 'approved')
            ->whereBetween('start_permission_date', [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()])
            ->get()
            ->sum(function ($permission): int {
                if (! $permission->start_permission_date || ! $permission->end_permission_date) {
                    return 0;
                }

                return (int) $permission->start_permission_date->diffInDays($permission->end_permission_date) + 1;
            });

        return max(0, ($this->leave_balance ?? 12) - $usedLeave);
    }

    /**
     * Get length of service in months (auto-calculated from probation appointment date)
     */
    public function getLengthServiceAttribute(): ?int
    {
        if (! $this->permanent_appointment_date) {
            return null;
        }

        return $this->permanent_appointment_date->diffInMonths(now());
    }

    /**
     * Get formatted length of service
     */
    public function getFormattedLengthServiceAttribute(): string
    {
        $months = $this->length_service;

        if (is_null($months)) {
            return 'Belum ada data';
        }

        if ($months === 0) {
            return '0 bulan';
        }

        $years = intval($months / 12);
        $remainingMonths = $months % 12;

        if ($years > 0 && $remainingMonths > 0) {
            return "{$years} tahun {$remainingMonths} bulan";
        } elseif ($years > 0) {
            return "{$years} tahun";
        } else {
            return "{$remainingMonths} bulan";
        }
    }

    /**
     * Ekspresi SQL untuk mengecek apakah pegawai memiliki data penting yang belum lengkap.
     * Menjaga kompatibilitas MySQL strict mode (DATE/INT/DECIMAL hanya dicek IS NULL).
     * Menghindari dekripsi massal pada kolom encrypted saat menampilkan tabel list.
     */
    public static function incompleteDataSqlExpression(): string
    {
        return '(CASE WHEN '
            ."(id_number IS NULL OR id_number = '') "
            ."OR (familycard_number IS NULL OR familycard_number = '') "
            ."OR (bank_account_number IS NULL OR bank_account_number = '') "
            ."OR (bpjs_kes_number IS NULL OR bpjs_kes_number = '') "
            ."OR (bpjs_kes_status IS NULL OR bpjs_kes_status = '') "
            ."OR (bpjs_kes_class IS NULL OR bpjs_kes_class = '') "
            ."OR (bpjs_tk_number IS NULL OR bpjs_tk_number = '') "
            ."OR (bpjs_tk_status IS NULL OR bpjs_tk_status = '') "
            ."OR (rek_dplk_pribadi IS NULL OR rek_dplk_pribadi = '') "
            ."OR (rek_dplk_bersama IS NULL OR rek_dplk_bersama = '') "
            ."OR (dapenma_number IS NULL OR dapenma_number = '') "
            .'OR dapenma_phdp IS NULL '
            ."OR (dapenma_status IS NULL OR dapenma_status = '') "
            .'OR employee_education_id IS NULL '
            .'OR probation_appointment_date IS NULL '
            ."OR (pin IS NULL OR pin = '') "
            .'THEN 1 ELSE 0 END)';
    }

    /**
     * Hitung kelengkapan data sekali per instance dan cache hasilnya.
     * Aman dari DecryptException ketika terdapat data lama/berbeda APP_KEY.
     */
    private function resolveDataCompleteness(): void
    {
        if (isset($this->_computedCache['done'])) {
            return;
        }

        // Sumber tunggal definisi field penting — retirement/username/length_service
        // dihilangkan karena digenerate otomatis
        $importantFields = [
            'id_number' => 'ID Number (KTP)',
            'familycard_number' => 'Family Card Number',
            'bank_account_number' => 'Bank Account Number',
            'bpjs_kes_number' => 'BPJS Kesehatan',
            'bpjs_kes_status' => 'Status BPJS Kesehatan',
            'bpjs_kes_class' => 'Kelas BPJS Kesehatan',
            'bpjs_tk_number' => 'BPJS Ketenagakerjaan',
            'bpjs_tk_status' => 'Status BPJS Ketenagakerjaan',
            'rek_dplk_pribadi' => 'DPLK Pribadi',
            'rek_dplk_bersama' => 'DPLK Bersama',
            'dapenma_number' => 'Nomor Dapenma',
            'dapenma_phdp' => 'PHDP Dapenma',
            'dapenma_status' => 'Status Dapenma',
            'employee_education_id' => 'Education Level',
            'probation_appointment_date' => 'Probation Appointment Date',
            'pin' => 'PIN Absensi',
        ];

        $missing = [];
        $completed = 0;
        foreach ($importantFields as $field => $label) {
            try {
                $value = $this->$field;
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                $value = $this->getRawOriginal($field);
            }

            if (empty($value)) {
                $missing[] = $label;
            } else {
                $completed++;
            }
        }

        $this->_computedCache['missing_fields'] = $missing;
        $this->_computedCache['has_incomplete'] = ! empty($missing);
        $this->_computedCache['completeness_pct'] = round(($completed / count($importantFields)) * 100);
        $this->_computedCache['done'] = true;
    }

    /**
     * Check if employee has incomplete personal data.
     */
    public function hasIncompleteData(): bool
    {
        if (array_key_exists('has_incomplete_data', $this->attributes)) {
            return (bool) $this->attributes['has_incomplete_data'];
        }

        $this->resolveDataCompleteness();

        return $this->_computedCache['has_incomplete'];
    }

    /**
     * Get list of missing data fields.
     */
    public function getMissingDataFields(): array
    {
        $this->resolveDataCompleteness();

        return $this->_computedCache['missing_fields'];
    }

    /**
     * Get percentage of data completeness.
     */
    public function getDataCompletenessPercentage(): int
    {
        $this->resolveDataCompleteness();

        return $this->_computedCache['completeness_pct'];
    }

    /**
     * Get employees who can be signatories (Directors, Department Heads, etc.)
     */
    public static function getSignatoryEmployees()
    {
        return static::with('position')
            ->whereHas('position', function ($query) {
                $query->whereNotIn('name', [
                    'Kepala Sub Bagian',
                    'Kordinator Lapangan',
                    'Staff',
                    'Staf',
                    'Kepala SubBagian',
                ])
                    ->where('name', 'NOT LIKE', '%Staff%')
                    ->where('name', 'NOT LIKE', '%Staf%');
            })
            ->orderBy('name')
            ->get()
            ->map(function ($employee) {
                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'position' => $employee->position->name ?? '',
                    'label' => $employee->name.' ('.($employee->position->name ?? 'Tidak ada jabatan').')',
                ];
            })
            ->pluck('label', 'id')
            ->toArray();
    }

    /**
     * Get signatory employee by ID with position
     */
    public static function getSignatoryById($id)
    {
        return static::with('position')->find($id);
    }

    public function getActiveOrganizationalUnitAttribute()
    {
        return $this->unit ?? $this->cabang ?? $this->bagian ?? $this->department;
    }

    /**
     * Get basic salary amount based on grade and service grade
     */
    public function getBasicSalaryAmountAttribute()
    {
        if ($this->basic_salary_id && $this->employee_service_grade_id) {
            $lookup = Cache::remember(\App\Support\AppCache::MASTER_BASIC_SALARY_LOOKUP, now()->addHour(), function () {
                return MasterEmployeeBasicSalary::all()
                    ->mapWithKeys(fn ($s) => [$s->employee_grade_id.'_'.$s->employee_service_grade_id => $s->amount]);
            });

            return $lookup[$this->basic_salary_id.'_'.$this->employee_service_grade_id] ?? 0;
        }

        return $this->nonPermanentSalary?->amount ?? 0;
    }

    /**
     * SCOPES FOR SCHEDULING
     */
    public function scopeDueForKgbInYear($query, $year)
    {
        $start = sprintf('%04d-01-01', (int) $year);
        $end = sprintf('%04d-12-31', (int) $year);

        return $query->whereBetween('next_kgb_date', [$start, $end])
            ->whereNotNull('periodic_salary_date_start');
    }

    public function scopeDueForPromotionInYear($query, $year)
    {
        $start = sprintf('%04d-01-01', (int) $year);
        $end = sprintf('%04d-12-31', (int) $year);

        return $query->whereBetween('next_promotion_date', [$start, $end])
            ->whereNotNull('grade_date_start');
    }

    public function scopeDueForCareerActionInYear($query, $year)
    {
        $start = sprintf('%04d-01-01', (int) $year);
        $end = sprintf('%04d-12-31', (int) $year);

        return $query->where(function ($q) use ($start, $end) {
            $q->whereBetween('next_kgb_date', [$start, $end])
                ->orWhereBetween('next_promotion_date', [$start, $end]);
        });
    }
}
