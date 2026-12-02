<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan Notifikasi</h1>
        <p class="mt-1 text-sm text-slate-500">Pilih jenis pemberitahuan yang ingin Anda terima di lonceng notifikasi.</p>
    </div>

    <form wire:submit="save" class="panel-card p-5 sm:p-6">
        <div class="space-y-4">
            @foreach ($categories as $key => $category)
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <input
                        type="checkbox"
                        wire:model="settings.{{ $key }}"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                    >
                    <span>
                        <span class="block text-sm font-semibold text-slate-900">{{ $category['label'] }}</span>
                        <span class="mt-0.5 block text-sm text-slate-500">{{ $category['description'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan pengaturan</button>
        </div>
    </form>
</div>
