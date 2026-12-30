<?php

namespace App\Livewire\Panel;

use App\Models\AttendanceSchedule;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDailyReport;
use App\Services\AttendanceService;
use App\Support\EmployeeResolver;
use App\Support\PanelFiles;
use App\Support\UploadLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Rekam kehadiran mandiri dengan validasi GPS dan foto, memakai
 * AttendanceService yang sama dengan layar Filament dan mobile.
 */
#[Layout('layouts.panel')]
#[Title('Rekam Kehadiran')]
class RecordAttendance extends Component
{
    use WithFileUploads;

    public string $state = '';

    #[Locked]
    public $latitude;

    #[Locked]
    public $longitude;

    #[Locked]
    public $gps_accuracy;

    #[Locked]
    public $gps_jitter = 0;

    #[Locked]
    public $gps_timestamp;

    public $photo;

    public bool $showCheckoutReportModal = false;

    public string $daily_report_description = '';

    public string $daily_report_status = 'completed';

    public function mount(): void
    {
        abort_unless(EmployeeResolver::for(Auth::user()), 403);
    }

    public function setLocation(float $latitude, float $longitude, float $accuracy, float $jitter = 0, ?int $timestamp = null): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->gps_accuracy = $accuracy;
        $this->gps_jitter = $jitter;
        $this->gps_timestamp = $timestamp;
    }

    public function prepareSave(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        if (in_array($this->state, ['check_out', 'ot_out'], true)) {
            $hasReportToday = EmployeeDailyReport::query()
                ->where('employee_id', $employee->id)
                ->where('daily_report_date', now()->timezone('Asia/Jakarta')->toDateString())
                ->exists();

            if (! $hasReportToday) {
                $this->showCheckoutReportModal = true;

                return;
            }
        }

        $this->save();
    }

    public function confirmCheckoutWithReport(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        $this->validate([
            'daily_report_description' => ['required', 'string', 'min:5', 'max:5000'],
            'daily_report_status' => ['required', 'in:completed,in_progress,pending'],
        ], [
            'daily_report_description.required' => 'Ringkasan pekerjaan harian wajib diisi.',
            'daily_report_description.min' => 'Tuliskan minimal 5 karakter untuk ringkasan pekerjaan.',
        ]);

        $description = trim($this->daily_report_description);
        $status = $this->daily_report_status;
        $this->showCheckoutReportModal = false;

        $this->save();

        if (! session()->has('error')) {
            EmployeeDailyReport::query()->create([
                'employee_id' => $employee->id,
                'daily_report_date' => now()->timezone('Asia/Jakarta')->toDateString(),
                'work_status' => $status,
                'work_description' => $description,
                'users_id' => Auth::id(),
            ]);

            $this->reset(['daily_report_description', 'daily_report_status']);
            $this->daily_report_status = 'completed';
        }
    }

    public function skipCheckoutReportAndSave(): void
    {
        $this->showCheckoutReportModal = false;
        $this->save();
    }

    public function save(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        if (! UploadLimiter::allow('attendance-photo', 20)) {
            session()->flash('error', 'Terlalu banyak percobaan absensi. Coba lagi nanti.');

            return;
        }

        $allowed = collect($this->allowedStates($employee))->pluck('value')->all();

        if ($allowed === []) {
            session()->flash('error', 'Belum ada jadwal kehadiran yang bisa direkam saat ini.');

            return;
        }

        $this->validate([
            'state' => ['required', 'in:'.implode(',', $allowed)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy' => ['required', 'numeric', 'min:0.51', 'max:150'],
            'gps_jitter' => ['required', 'numeric', 'min:0', 'max:500'],
            'gps_timestamp' => ['required', 'integer'],
            'photo' => ['required', 'image', 'max:8192'],
        ], [
            'state.required' => 'Pilih status kehadiran.',
            'state.in' => 'Status kehadiran tidak tersedia pada jam ini.',
            'latitude.required' => 'Lokasi belum terdeteksi. Tunggu GPS lalu coba lagi.',
            'photo.required' => 'Foto kehadiran wajib diambil.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 8 MB.',
        ]);

        $requiredInState = match ($this->state) {
            'check_out' => 'check_in',
            'ot_out' => 'ot_in',
            'dl_out' => 'dl_in',
            default => null,
        };

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        if ($requiredInState !== null) {
            $hasInState = EmployeeAttendanceRecord::query()
                ->where('pin', $employee->attendancePin())
                ->where('state', $requiredInState)
                ->whereBetween('attendance_time', [$todayStart, $todayEnd])
                ->exists();

            if (! $hasInState) {
                session()->flash('error', 'Lakukan absen masuk terlebih dahulu sebelum absen keluar.');

                return;
            }
        }

        $exists = EmployeeAttendanceRecord::query()
            ->where('pin', $employee->attendancePin())
            ->where('state', $this->state)
            ->whereBetween('attendance_time', [$todayStart, $todayEnd])
            ->exists();

        if ($exists) {
            session()->flash('error', 'Anda sudah melakukan status kehadiran ini hari ini.');

            return;
        }

        $lat = (float) $this->latitude;
        $lng = (float) $this->longitude;
        $accuracy = (float) ($this->gps_accuracy ?? 999);
        $jitter = (float) ($this->gps_jitter ?? 1);

        $service = new AttendanceService;

        $speed = $service->checkSpeedAnomaly($employee, $lat, $lng);

        if ($speed['reject']) {
            session()->flash('error', $speed['message']);

            return;
        }

        $gps = $service->validateGps($employee, $lat, $lng, $accuracy, $jitter, gpsTimestamp: $this->gps_timestamp ? (int) $this->gps_timestamp : null);

        if (! $gps['valid']) {
            session()->flash('error', $gps['reason']);

            return;
        }

        if ($gps['suspected_fake']) {
            session()->flash('error', 'Lokasi terindikasi tidak wajar ('.$gps['reason'].'). Matikan aplikasi lokasi palsu, aktifkan GPS asli, lalu coba lagi.');

            return;
        }

        $isFake = $gps['suspected_fake'] || ! empty($speed['message']);
        $flagReason = trim(collect([$gps['reason'] ?: null, $speed['message'] ?: null])->filter()->implode('; '));
        $now = now()->timezone('Asia/Jakarta');
        $attendanceStatus = $service->calculateAttendanceStatus($this->state, $now);
        $picturePath = PanelFiles::storeOptimized($this->photo, 'attendance-photos', 'local', 1080, 80);
        $user = Auth::user();

        try {
            DB::transaction(function () use (
                $employee,
                $picturePath,
                $user,
                $lat,
                $lng,
                $accuracy,
                $jitter,
                $isFake,
                $flagReason,
                $gps,
                $attendanceStatus,
                $now,
            ): void {
                EmployeeAttendanceRecord::create([
                    'pin' => $employee->attendancePin(),
                    'employee_name' => $employee->name,
                    'attendance_time' => $now,
                    'state' => $this->state,
                    'source' => 'online',
                    'device' => 'Online (Web)',
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'location_address' => $gps['location']?->name,
                    'check_latitude' => $lat,
                    'check_longitude' => $lng,
                    'gps_accuracy' => $accuracy,
                    'gps_jitter' => $jitter,
                    'is_fake_gps_suspected' => $isFake,
                    'gps_flag_reason' => $flagReason ?: null,
                    'office_location_id' => $gps['location']?->id,
                    'distance_from_office' => $gps['distance'] ? (int) round($gps['distance']) : null,
                    'is_within_radius' => true,
                    'photo_checkin' => in_array($this->state, ['check_in', 'ot_in', 'dl_in'], true) ? $picturePath : null,
                    'photo_checkout' => in_array($this->state, ['check_out', 'ot_out', 'dl_out'], true) ? $picturePath : null,
                    'attendance_status' => $attendanceStatus,
                    'users_id' => $user->id,
                ]);
            });
        } catch (\Throwable $exception) {
            PanelFiles::delete($picturePath);

            throw $exception;
        }

        $label = match ($attendanceStatus) {
            'late' => ' (Terlambat)',
            'early_out' => ' (Pulang Cepat)',
            default => ' (Tepat Waktu)',
        };

        $this->reset(['photo', 'state']);
        $this->latitude = null;
        $this->longitude = null;
        $this->gps_accuracy = null;
        $this->gps_jitter = 0;
        $this->gps_timestamp = null;

        session()->flash('success', 'Kehadiran berhasil direkam'.$label.($isFake ? ' — GPS terdeteksi mencurigakan.' : ''));

        $this->dispatch('attendance-saved');
    }

    public function render(): View
    {
        $employee = EmployeeResolver::for(Auth::user());
        $now = now()->timezone('Asia/Jakarta');

        $todayRecords = $employee
            ? EmployeeAttendanceRecord::query()
                ->where('pin', $employee->attendancePin())
                ->whereBetween('attendance_time', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
                ->orderBy('attendance_time')
                ->get()
            : collect();

        $dayMap = [
            'monday' => 'senin',
            'tuesday' => 'selasa',
            'wednesday' => 'rabu',
            'thursday' => 'kamis',
            'friday' => 'jumat',
            'saturday' => 'sabtu',
            'sunday' => 'minggu',
        ];
        $dayEng = strtolower($now->format('l'));
        $dayInd = $dayMap[$dayEng] ?? $dayEng;

        $todaySchedule = AttendanceSchedule::query()
            ->where('is_active', true)
            ->where(function ($query) use ($dayInd, $dayEng): void {
                $query->whereRaw('LOWER(day) = ?', [$dayInd])
                    ->orWhereRaw('LOWER(day) = ?', [$dayEng]);
            })
            ->first();

        return view('livewire.panel.record-attendance', [
            'employee' => $employee,
            'allowedStates' => $employee ? $this->allowedStates($employee) : [],
            'todayRecords' => $todayRecords,
            'todaySchedule' => $todaySchedule,
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function allowedStates(Employee $employee): array
    {
        return (new AttendanceService)->getAllowedStates($employee, now()->timezone('Asia/Jakarta'));
    }
}
