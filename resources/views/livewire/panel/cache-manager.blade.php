<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Cache</h1>
        <p class="mt-1 text-sm text-slate-500">Bersihkan cache aplikasi atau optimasi konfigurasi setelah perubahan kode.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Bersihkan cache sistem</p>
            <p class="mt-1 text-sm text-slate-500">Config, route, dan compiled view. Cache aplikasi dan preview import tidak ikut dihapus.</p>
            <button type="button" wire:click="clearAll" wire:confirm="Bersihkan cache konfigurasi, route, dan view?" class="panel-btn-primary mt-4" wire:loading.attr="disabled">Bersihkan cache sistem</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Application cache</p>
            <p class="mt-1 text-sm text-slate-500">Cache data dan query aplikasi. Ini juga menghapus preview import yang belum diproses.</p>
            <button type="button" wire:click="clearApp" wire:confirm="Bersihkan application cache? Preview import yang belum diproses akan hilang." class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Bersihkan</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Configuration cache</p>
            <p class="mt-1 text-sm text-slate-500">Cache file konfigurasi.</p>
            <button type="button" wire:click="clearConfig" wire:confirm="Bersihkan configuration cache?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Bersihkan</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Route cache</p>
            <p class="mt-1 text-sm text-slate-500">Cache daftar route.</p>
            <button type="button" wire:click="clearRoute" wire:confirm="Bersihkan route cache?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Bersihkan</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Compiled views</p>
            <p class="mt-1 text-sm text-slate-500">Template Blade yang sudah dikompilasi.</p>
            <button type="button" wire:click="clearView" wire:confirm="Bersihkan compiled view?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Bersihkan</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Cache config & view</p>
            <p class="mt-1 text-sm text-slate-500">Cache konfigurasi dan compiled view untuk produksi.</p>
            <button type="button" wire:click="optimize" wire:confirm="Cache konfigurasi dan view?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Optimasi</button>
        </div>
    </div>
</div>
