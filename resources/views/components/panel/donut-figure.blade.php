@props(['chart'])

@if (($chart['total'] ?? 0) > 0)
    <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center sm:gap-6">
        <div class="relative h-36 w-36 shrink-0 rounded-full shadow-inner" style="background: {{ $chart['gradient'] }}" role="img" aria-label="{{ $chart['title'] }}">
            <div class="absolute inset-[18%] rounded-full bg-white"></div>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xl font-bold tracking-tight text-slate-900">{{ number_format($chart['total'], 0, ',', '.') }}</span>
                <span class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">Total</span>
            </div>
        </div>

        <div class="w-full min-w-0 flex-1 space-y-2.5">
            @foreach ($chart['segments'] as $segment)
                <div class="flex items-center gap-2 text-sm">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $segment['color'] }}"></span>
                    <span class="min-w-0 flex-1 truncate text-slate-600">{{ $segment['label'] }}</span>
                    <span class="font-semibold text-slate-900">{{ number_format($segment['value'], 0, ',', '.') }}</span>
                    <span class="w-11 shrink-0 text-right text-[11px] tabular-nums text-slate-400">{{ $segment['percent'] }}%</span>
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="flex h-40 items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">
        Belum ada data.
    </div>
@endif
