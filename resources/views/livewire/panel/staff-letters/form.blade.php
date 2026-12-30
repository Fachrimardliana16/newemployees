<div class="space-y-6">
    <div class="flex items-start gap-3">
        <a href="{{ \App\Support\PanelContext::route('staff-letters.index', ['type' => $type]) }}" class="panel-btn-icon mt-0.5 h-10 w-10 shrink-0" title="Kembali">
            <x-panel.icon name="arrow-left" class="h-5 w-5" />
        </a>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[var(--color-text-primary)]">{{ $editingId ? 'Ubah' : 'Buat' }} {{ $meta['label'] }}</h1>
            <p class="mt-1 text-sm text-[var(--color-text-secondary)]">{{ $meta['description'] }}</p>
        </div>
    </div>

    <div class="panel-card p-5 sm:p-6">
        @include('livewire.panel.staff-letters._form')
    </div>
</div>
