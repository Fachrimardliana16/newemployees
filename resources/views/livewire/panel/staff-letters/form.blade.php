<div class="space-y-6">
    <div class="flex items-start gap-3">
        <a href="{{ \App\Support\PanelContext::route('staff-letters.index', ['type' => $type]) }}" class="mt-0.5 rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
            <x-panel.icon name="arrow-left" class="h-5 w-5" />
        </a>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $editingId ? 'Ubah' : 'Buat' }} {{ $meta['label'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
    </div>

    <div class="panel-card p-5 sm:p-6">
        @include('livewire.panel.staff-letters._form')
    </div>
</div>
