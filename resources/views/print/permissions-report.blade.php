<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>LAPORAN IZIN & CUTI</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .report-container { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: none !important; }
            table { border-collapse: collapse; width: 100%; border: 1px solid black; }
            th, td { border: 1px solid black !important; padding: 6px !important; font-size: 9px !important; }
            th { background-color: #f3f4f6 !important; color: black !important; font-weight: bold; text-transform: uppercase; }
        }
    </style>
</head>
<body class="bg-slate-100 p-4 md:p-10 antialiased font-sans">
    <div class="report-container max-w-[297mm] mx-auto bg-white p-6 md:p-10 shadow-sm border border-slate-200 text-black">
        @include('partials.kop-surat')

        <div class="text-center mb-6">
            <h3 class="text-base font-bold uppercase underline underline-offset-4">LAPORAN IZIN & CUTI PEGAWAI</h3>
            <p class="text-xs mt-1">
                Periode:
                {{ $startDate ? \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') : 'Semua' }}
                s/d
                {{ $endDate ? \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') : 'Semua' }}
            </p>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-2 text-[10px]">
            <div class="flex gap-1"><span class="font-bold w-28">Jenis Izin/Cuti</span><span>: {{ $permissionName ?: 'Semua Jenis' }}</span></div>
            <div class="flex gap-1"><span class="font-bold w-28">Pegawai</span><span>: {{ $employeeName ?: 'Semua Pegawai' }}</span></div>
            <div class="flex gap-1"><span class="font-bold w-28">Status</span><span>: {{ $statusLabel ?: 'Semua Status' }}</span></div>
            <div class="flex gap-1"><span class="font-bold w-28">Jumlah Data</span><span>: {{ number_format($records->count(), 0, ',', '.') }} pengajuan</span></div>
        </div>

        <table class="w-full text-left border-collapse border border-black">
            <thead>
                <tr class="bg-slate-100">
                    <th class="border border-black px-2 py-2 text-center" style="width: 34px;">No</th>
                    <th class="border border-black px-2 py-2">NIPPAM</th>
                    <th class="border border-black px-2 py-2">Nama Pegawai</th>
                    <th class="border border-black px-2 py-2">Jenis Izin/Cuti</th>
                    <th class="border border-black px-2 py-2 text-center">Mulai</th>
                    <th class="border border-black px-2 py-2 text-center">Selesai</th>
                    <th class="border border-black px-2 py-2 text-center">Lama</th>
                    <th class="border border-black px-2 py-2 text-center">Status</th>
                    <th class="border border-black px-2 py-2">Diproses Oleh</th>
                    <th class="border border-black px-2 py-2">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $index => $record)
                    @php
                        $days = $record->start_permission_date && $record->end_permission_date
                            ? (int) $record->start_permission_date->diffInDays($record->end_permission_date) + 1
                            : null;
                    @endphp
                    <tr>
                        <td class="border border-black px-2 py-2 text-center">{{ $index + 1 }}</td>
                        <td class="border border-black px-2 py-2">{{ $record->employee?->nippam ?: '—' }}</td>
                        <td class="border border-black px-2 py-2 font-semibold">{{ $record->employee?->name ?: '—' }}</td>
                        <td class="border border-black px-2 py-2">{{ $record->permission?->name ?: '—' }}</td>
                        <td class="border border-black px-2 py-2 text-center">{{ $record->start_permission_date?->format('d/m/Y') ?: '—' }}</td>
                        <td class="border border-black px-2 py-2 text-center">{{ $record->end_permission_date?->format('d/m/Y') ?: '—' }}</td>
                        <td class="border border-black px-2 py-2 text-center">{{ $days ? $days.' hari' : '—' }}</td>
                        <td class="border border-black px-2 py-2 text-center">{{ match ($record->approval_status) { 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', default => 'Menunggu' } }}</td>
                        <td class="border border-black px-2 py-2">{{ $record->approver?->name ?: '—' }}</td>
                        <td class="border border-black px-2 py-2">{{ $record->approval_notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="border border-black px-2 py-8 text-center text-slate-500">Tidak ada data izin/cuti untuk filter tersebut.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-6 flex justify-between text-[10px] text-slate-500">
            <span>Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }}</span>
            <span>SIP PERUMDA Air Minum Tirta Perwira</span>
        </div>
    </div>

    <div class="no-print fixed bottom-6 right-6 z-50">
        <button onclick="window.print()" class="flex items-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white shadow-xl transition hover:bg-slate-700">
            Cetak Laporan
        </button>
    </div>

    <script>
        window.onload = function () {
            window.print();
        };
    </script>
</body>
</html>
