<?php

namespace App\Support;

class PanelFormat
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function permissionStatus(?string $status): array
    {
        return match ($status) {
            'approved' => ['Disetujui', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'],
            'rejected' => ['Ditolak', 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'],
            'cancelled' => ['Dibatalkan', 'bg-slate-100 text-slate-600 ring-1 ring-slate-200'],
            default => ['Menunggu', 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'],
        };
    }

    public static function attendanceState(?string $state): string
    {
        return match ($state) {
            'in', 'check_in' => 'Masuk',
            'out', 'check_out' => 'Keluar',
            'ot_in' => 'Lembur Masuk',
            'ot_out' => 'Lembur Keluar',
            'dl_in' => 'Dinas Luar (Berangkat)',
            'dl_out' => 'Dinas Luar (Kembali)',
            default => $state ? ucfirst(str_replace('_', ' ', $state)) : '—',
        };
    }

    public static function gender(?string $gender): string
    {
        return match ($gender) {
            'male' => 'Laki-laki',
            'female' => 'Perempuan',
            default => $gender ? ucfirst($gender) : '—',
        };
    }

    public static function maritalStatus(?string $status): string
    {
        return match ($status) {
            'single' => 'Belum menikah',
            'married' => 'Menikah',
            'divorced' => 'Cerai',
            'widowed' => 'Duda/Janda',
            default => $status ? ucfirst($status) : '—',
        };
    }

    public static function attendanceStatus(?string $status): string
    {
        return match ($status) {
            'late' => 'Terlambat',
            'early', 'early_out' => 'Pulang cepat',
            'on_time' => 'Tepat waktu',
            default => $status ? ucfirst($status) : '—',
        };
    }

    public static function attendanceStatusClass(?string $status): string
    {
        return match ($status) {
            'late' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
            'early', 'early_out' => 'bg-orange-50 text-orange-700 ring-1 ring-orange-200',
            default => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        };
    }

    public static function initial(?string $name): string
    {
        return mb_strtoupper(mb_substr(trim((string) $name) ?: 'U', 0, 1));
    }
}
