<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 15px; margin: 0 0 4px; color: #1d4ed8; }
        p.meta { margin: 0 0 12px; color: #475569; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #eff6ff; color: #1e3a8a; font-size: 9px; text-transform: uppercase; }
        .num { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    @include('partials.kop-surat')
    <h1>{{ $title }}</h1>
    <p class="meta">
        Periode: {{ $from ?: 'Semua' }} s/d {{ $to ?: 'Semua' }}
        · Status: {{ $status ?: 'Semua' }}
        · Dicetak: {{ $generated_at }}
        · Total: {{ $records->count() }} surat
    </p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Surat</th>
                <th>Pegawai Utama</th>
                <th>{{ $type === 'tugas' ? 'Deskripsi Tugas' : 'Tujuan' }}</th>
                <th>Mulai</th>
                <th>Selesai</th>
                @if ($type === 'dinas')
                    <th class="num">Total Biaya</th>
                @endif
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $index => $record)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $record->registration_number }}</td>
                    <td>{{ $type === 'tugas' ? ($record->assigningEmployee?->name ?? '—') : ($record->employee?->name ?? '—') }}</td>
                    <td>{{ $type === 'tugas' ? $record->task : $record->destination }}</td>
                    <td>{{ $record->start_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $record->end_date?->format('d/m/Y') ?? '—' }}</td>
                    @if ($type === 'dinas')
                        <td class="num">Rp {{ number_format((float) ($record->total_cost ?? 0), 0, ',', '.') }}</td>
                    @endif
                    <td>{{ $record->status === 'selesai' ? 'Selesai' : 'Berlangsung' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $type === 'dinas' ? 8 : 7 }}" style="text-align: center; color: #64748b;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
