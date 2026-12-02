<?php

namespace App\Support;

use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;

/**
 * Konfigurasi daftar surat resmi milik pegawai (surat tugas dan
 * perjalanan dinas) untuk App\Livewire\Panel\Letters\Index.
 */
class LetterRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'tugas' => [
                'label' => 'Surat Tugas',
                'title' => 'Surat Tugas',
                'description' => 'Surat tugas yang sudah ditandatangani dan perlu Anda selesaikan.',
                'model' => EmployeeAssignmentLetter::class,
                'owner_column' => 'assigning_employee_id',
                'json_column' => 'additional_employee_ids',
                'search' => ['registration_number', 'task'],
                'upload_directory' => 'assignment_letters_complete',
                'columns' => [
                    ['field' => 'registration_number', 'label' => 'Nomor Surat', 'primary' => true],
                    ['field' => 'task', 'label' => 'Tugas', 'muted' => true],
                    ['field' => 'start_date', 'label' => 'Mulai', 'type' => 'date'],
                    ['field' => 'end_date', 'label' => 'Selesai', 'type' => 'date'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => self::statuses()],
                ],
            ],

            'dinas' => [
                'label' => 'Perjalanan Dinas',
                'title' => 'Perjalanan Dinas',
                'description' => 'Surat perjalanan dinas yang sudah ditandatangani.',
                'model' => EmployeeBusinessTravelLetter::class,
                'owner_column' => 'employee_id',
                'json_column' => 'additional_employee_ids',
                'search' => ['registration_number', 'destination'],
                'upload_directory' => 'business_travel_letters_complete',
                'columns' => [
                    ['field' => 'registration_number', 'label' => 'Nomor Surat', 'primary' => true],
                    ['field' => 'destination', 'label' => 'Tujuan'],
                    ['field' => 'start_date', 'label' => 'Berangkat', 'type' => 'date'],
                    ['field' => 'end_date', 'label' => 'Kembali', 'type' => 'date'],
                    ['field' => 'total_cost', 'label' => 'Biaya', 'type' => 'money'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => self::statuses()],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            'on progress' => 'Berlangsung',
            'selesai' => 'Selesai',
            'draft' => 'Draft',
            'cancelled' => 'Dibatalkan',
        ];
    }
}
