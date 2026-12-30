<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>REKAPITULASI LAPORAN HARIAN PEGAWAI</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { size: A4; margin: 15mm; }
            .no-print { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: white; padding: 0; }
            .report-container { box-shadow: none !important; border: none !important; padding: 0 !important; max-width: none !important; }
            table { border-collapse: collapse; width: 100%; border: 1px solid black; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
            th, td { border: 1px solid black !important; padding: 6px !important; font-size: 10px !important; }
            th { background-color: #f3f4f6 !important; color: black !important; font-weight: bold; text-transform: uppercase; }
        }
        .signature-space { height: 80px; }
    </style>
</head>
<body class="bg-slate-100 p-4 md:p-10 antialiased font-sans">
    <div class="report-container max-w-5xl mx-auto bg-white p-8 md:p-12 shadow-sm border border-slate-200 relative overflow-hidden text-black">

        <div class="flex items-center justify-center gap-8 mb-2">
            <div class="flex-shrink-0">
                <img src="{{ asset('assets/images/logo-pdam.png') }}" class="h-28 w-auto object-contain" alt="Logo PDAM">
            </div>
            <div class="text-center">
                <h1 class="text-xl font-bold uppercase leading-tight">PERUSAHAAN UMUM DAERAH AIR MINUM</h1>
                <h1 class="text-3xl font-black uppercase leading-none tracking-tighter">TIRTA PERWIRA</h1>
                <h2 class="text-xl font-bold uppercase leading-tight tracking-wide">KABUPATEN PURBALINGGA</h2>
                <p class="text-sm mt-2 italic">Jl. Let. Jend. S.Parman No. 62 Kedung Menjangan. Purbalingga (53316).</p>
            </div>
        </div>

        <div class="border-b-4 border-brand-700 mb-1"></div>
        <div class="border-b border-brand-700 mb-8"></div>

        <div class="text-center mb-8">
            <h3 class="text-lg font-bold uppercase decoration-1 underline underline-offset-4">LAPORAN REKAPITULASI KERJA HARIAN PEGAWAI</h3>
            <p class="text-sm mt-1">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 text-xs">
            <div class="flex gap-2">
                <span class="font-bold w-24">Pegawai</span>
                <span>: {{ $employeeName ?? 'Semua Pegawai' }}</span>
            </div>
        </div>

        <div class="overflow-x-auto mb-10">
            <table class="w-full text-left border-collapse border border-black">
                <thead>
                    <tr class="bg-gray-100 text-[10px] font-bold">
                        <th class="py-2 px-2 border border-black text-center w-10">NO</th>
                        <th class="py-2 px-2 border border-black w-24">TANGGAL</th>
                        <th class="py-2 px-2 border border-black">PEGAWAI</th>
                        <th class="py-2 px-2 border border-black w-1/3">DESKRIPSI PEKERJAAN</th>
                        <th class="py-2 px-2 border border-black text-center">STATUS</th>
                        <th class="py-2 px-2 border border-black">KETERANGAN</th>
                    </tr>
                </thead>
                <tbody class="text-[10px]">
                    @forelse($records as $index => $record)
                    <tr class="border-b border-black">
                        <td class="py-2 px-2 border-x border-black text-center">{{ $index + 1 }}</td>
                        <td class="py-2 px-2 border-x border-black font-semibold whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($record->daily_report_date)->translatedFormat('d M Y') }}
                        </td>
                        <td class="py-2 px-2 border-x border-black">
                            <span class="font-bold border-b border-dotted border-gray-300">{{ $record->employee->name ?? '-' }}</span>
                            <span class="block text-gray-500">PIN: {{ $record->employee->pin ?? '-' }}</span>
                        </td>
                        <td class="py-2 px-2 border-x border-black">
                            {{ $record->work_description }}
                        </td>
                        <td class="py-2 px-2 border-x border-black text-center font-bold uppercase text-[9px]">
                            @if($record->work_status === 'Selesai' || strtolower((string) $record->work_status) === 'completed')
                                <span class="text-emerald-700">SELESAI</span>
                            @elseif($record->work_status === 'Proses' || strtolower((string) $record->work_status) === 'in_progress')
                                <span class="text-amber-600">PROSES</span>
                            @else
                                <span class="text-red-700">TERTUNDA</span>
                            @endif
                        </td>
                        <td class="py-2 px-2 border-x border-black text-[9px]">{{ $record->desc ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center italic text-gray-400">Pencarian data tidak ditemukan untuk kriteria ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex justify-between items-start mt-12">
            <div class="text-[10px] italic text-gray-400">
                <p>Dokumen ini diterbitkan secara otomatis secara digital.</p>
                <p>Dicetak pada: {{ now()->translatedFormat('l, d F Y | H:i') }} WIB</p>
            </div>
            <div class="w-64 text-center">
                <p class="text-xs mb-1">Purbalingga, {{ now()->translatedFormat('d F Y') }}</p>
                <p class="text-xs font-bold uppercase mb-1">Mengetahui/Menyetujui,</p>
                <p class="text-xs font-bold uppercase italic border-b border-black inline-block px-4">Pejabat Berwenang</p>
                <div class="signature-space"></div>
                <div class="border-b border-black w-48 mx-auto mb-1"></div>
                <p class="text-[10px] text-gray-400 uppercase tracking-widest leading-none">NIP / Tanda Tangan</p>
            </div>
        </div>

        <div class="fixed bottom-8 right-8 flex gap-3 no-print">
            <button onclick="window.print()" class="bg-brand-700 text-white px-8 py-3 rounded shadow-2xl font-bold hover:bg-brand-800 transition">
                CETAK DOKUMEN
            </button>
            <button onclick="window.close()" class="bg-white text-slate-600 px-6 py-3 rounded shadow-xl font-bold border border-slate-200 hover:bg-slate-50 transition">
                TUTUP
            </button>
        </div>
    </div>
</body>
</html>
