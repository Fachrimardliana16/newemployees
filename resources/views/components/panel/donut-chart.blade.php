@props(['title', 'chart', 'empty' => 'Belum ada data.'])

<section class="panel-card p-5 sm:p-6">
    <div>
        <h2 class="text-sm font-bold text-slate-900">{{ $title }}</h2>
        <p class="mt-1 text-xs text-slate-500">Ringkasan data kepegawaian</p>
    </div>

    @if (($chart['total'] ?? 0) > 0)
        <div class="mt-5 flex flex-col items-center gap-5 sm:flex-row sm:items-center">
            <div class="relative h-40 w-40 shrink-0 rounded-full" style="background: {{ $chart['gradient'] }}" role="img" aria-label="{{ $title }}">
                <div class="absolute inset-[18%] rounded-full bg-white"></div>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ number_format($chart['total'], 0, ',', '.') }}</span>
                    <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Total</span>
                </div>
            </div>

            <div class="w-full space-y-2">
                @foreach ($chart['segments'] as $segment)
                    <div class="flex items-center gap-2 text-sm">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $segment['color'] }}"></span>
                        <span class="min-w-0 flex-1 truncate text-slate-600">{{ $segment['label'] }}</span>
                        <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($segment['value'], 0, ',', '.') }}</span>
                        <span class="w-12 text-right text-xs text-slate-400 tabular-nums">{{ $segment['percent'] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="flex h-44 items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-sm text-slate-400">
            {{ $empty }}
        </div>
    @endif
</section>
