@props(['model' => 'perPage'])

<span class="flex items-center gap-2 text-xs font-semibold text-slate-500">
    Baris
    <select
        wire:model.live="{{ $model }}"
        aria-label="Jumlah data per halaman"
        class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200"
    >
        @foreach (['5', '10', '20', '50', '100', 'all'] as $option)
            <option value="{{ $option }}">{{ $option === 'all' ? 'Semua' : $option }}</option>
        @endforeach
    </select>
</span>
