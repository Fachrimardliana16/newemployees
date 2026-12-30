<?php

namespace App\Livewire\Panel;

use App\Models\EmployeeAttendanceRecord;
use App\Models\EmployeeDocument;
use App\Models\EmployeePermission;
use App\Models\EmployeePermission as PermissionRequest;
use App\Support\EmployeeResolver;
use App\Support\PanelFiles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
#[Title('Profil Saya')]
class Profile extends Component
{
    use WithFileUploads;
    #[Url(as: 'tab', except: 'profil')]
    public string $tab = 'profil';

    public bool $showPasswordForm = false;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showContactForm = false;

    public string $contact_phone = '';

    public string $contact_address = '';

    public string $contact_blood_type = '';

    public string $contact_religion = '';

    public $contact_photo;

    public function mount(): void
    {
        if (! in_array($this->tab, ['profil', 'keluarga', 'pelatihan', 'dokumen', 'kehadiran', 'izin', 'kontrak', 'karir'], true)) {
            $this->tab = 'profil';
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['profil', 'keluarga', 'pelatihan', 'dokumen', 'kehadiran', 'izin', 'kontrak', 'karir'], true)) {
            $this->tab = $tab;
        }
    }

    public function openPasswordForm(): void
    {
        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->resetValidation();
        $this->showPasswordForm = true;
    }

    public function closePasswordForm(): void
    {
        $this->reset(['showPasswordForm', 'current_password', 'password', 'password_confirmation']);
        $this->resetValidation();
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($this->current_password, (string) Auth::user()->password)) {
            $this->addError('current_password', 'Kata sandi saat ini tidak sesuai.');

            return;
        }

        Auth::user()->forceFill(['password' => Hash::make($this->password)])->saveQuietly();
        $this->closePasswordForm();
        session()->flash('success', 'Kata sandi berhasil diperbarui.');
    }

    public function openContactForm(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        $this->contact_phone = (string) ($employee->phone_number ?? '');
        $this->contact_address = (string) ($employee->address ?? '');
        $this->contact_blood_type = (string) ($employee->blood_type ?? '');
        $this->contact_religion = (string) ($employee->religion ?? '');
        $this->contact_photo = null;
        $this->resetValidation();
        $this->showContactForm = true;
    }

    public function closeContactForm(): void
    {
        $this->reset(['showContactForm', 'contact_phone', 'contact_address', 'contact_blood_type', 'contact_religion', 'contact_photo']);
        $this->resetValidation();
    }

    public function updateContact(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        $this->validate([
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_address' => ['nullable', 'string', 'max:1000'],
            'contact_blood_type' => ['nullable', 'string', 'in:A,B,AB,O'],
            'contact_religion' => ['nullable', 'string', 'max:50'],
            'contact_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'contact_photo.image' => 'Foto profil harus berupa gambar.',
            'contact_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $updates = [
            'phone_number' => $this->contact_phone ?: null,
            'address' => $this->contact_address ?: null,
            'blood_type' => $this->contact_blood_type ?: null,
            'religion' => $this->contact_religion ?: null,
        ];

        $oldPhoto = $employee->image;
        $newPhoto = null;
        if ($this->contact_photo) {
            $newPhoto = PanelFiles::storeOptimized($this->contact_photo, 'employee-photos', 'local', 960, 82);
            $updates['image'] = $newPhoto;
        }

        $employee->update($updates);

        if ($newPhoto && $oldPhoto && $oldPhoto !== $newPhoto) {
            PanelFiles::delete($oldPhoto);
        }

        $this->closeContactForm();
        session()->flash('success', 'Data kontak & profil berhasil diperbarui.');
    }

    public function render()
    {
        $user = Auth::user();
        $employee = EmployeeResolver::for($user);

        if ($employee) {
            $employee->load([
                'department:id,name',
                'position:id,name',
                'employmentStatus:id,name',
                'grade:id,name',
                'serviceGrade:id,service_grade',
                'education:id,name',
                'agreement:id,name',
            ]);
        }

        $families = $employee && $this->tab === 'keluarga'
            ? $employee->families()->with('masterFamily:id,name')->orderBy('family_name')->paginate(10, ['*'], 'family_page')
            : collect();

        $trainings = $employee && $this->tab === 'pelatihan'
            ? $employee->trainings()->latest('training_date')->paginate(10, ['*'], 'training_page')
            : collect();

        $documents = $employee && $this->tab === 'dokumen'
            ? EmployeeDocument::query()->where('employee_id', $employee->id)->latest()->paginate(10, ['*'], 'document_page')
            : collect();

        $monthly = $employee
            ? EmployeeAttendanceRecord::query()
                ->selectRaw("SUM(CASE WHEN state IN ('check_in', 'ot_in', 'dl_in') THEN 1 ELSE 0 END) as total_in")
                ->selectRaw("SUM(CASE WHEN attendance_status = 'late' THEN 1 ELSE 0 END) as total_late")
                ->where('pin', $employee->attendancePin())
                ->where('attendance_time', '>=', now()->startOfMonth())
                ->where('attendance_time', '<', now()->startOfMonth()->addMonth())
                ->first()
            : null;

        $pendingPermissions = $employee
            ? EmployeePermission::where('employee_id', $employee->id)->where('approval_status', 'pending')->count()
            : 0;

        $attendanceHistory = $employee && $this->tab === 'kehadiran'
            ? EmployeeAttendanceRecord::query()->where('pin', $employee->attendancePin())->latest('attendance_time')->limit(15)->get()
            : collect();

        $permissionHistory = $employee && $this->tab === 'izin'
            ? PermissionRequest::query()->with('permission:id,name')->where('employee_id', $employee->id)->latest('start_permission_date')->limit(15)->get()
            : collect();

        $agreements = $employee && $this->tab === 'kontrak'
            ? $employee->employeeAgreements()->latest('agreement_date_start')->limit(25)->get()
            : collect();

        $mutations = $employee && $this->tab === 'karir'
            ? $employee->mutations()->latest('mutation_date')->limit(25)->get()
            : collect();

        $careerMovements = $employee && $this->tab === 'karir'
            ? $employee->careerMovements()->latest('movement_date')->limit(25)->get()
            : collect();

        $promotions = $employee && $this->tab === 'karir'
            ? $employee->promotions()->latest('promotion_date')->limit(25)->get()
            : collect();

        $periodicIncreases = $employee && $this->tab === 'karir'
            ? $employee->periodicSalaryIncreases()->latest('date_periodic_salary_increase')->limit(25)->get()
            : collect();

        $appointments = $employee && $this->tab === 'karir'
            ? $employee->appointments()->latest('appointment_date')->limit(25)->get()
            : collect();

        return view('livewire.panel.profile', compact(
            'user',
            'employee',
            'families',
            'trainings',
            'documents',
            'monthly',
            'pendingPermissions',
            'attendanceHistory',
            'permissionHistory',
            'agreements',
            'mutations',
            'careerMovements',
            'promotions',
            'periodicIncreases',
            'appointments',
        ));
    }
}
