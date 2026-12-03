@props([
    'model',
    'accept' => '.pdf,.jpg,.jpeg,.png',
    'hint' => 'PDF/JPG/PNG, maks. 10 MB.',
    'camera' => true,
])

<div x-data="{ fileName: '' }" wire:key="file-camera-{{ md5($model) }}" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
    <input
        x-ref="fileInput"
        type="file"
        wire:model="{{ $model }}"
        accept="{{ $accept }}"
        class="hidden"
        x-on:change="fileName = $event.target.files[0]?.name || ''"
    >

    @if ($camera)
        <input
            x-ref="cameraInput"
            type="file"
            wire:model="{{ $model }}"
            accept="image/*"
            capture="environment"
            class="hidden"
            x-on:change="fileName = $event.target.files[0]?.name || ''"
        >
    @endif

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" x-on:click="$refs.fileInput.click()" class="panel-btn-secondary px-3 py-1.5 text-xs">
            <x-panel.icon name="upload" class="h-4 w-4" />
            Pilih File
        </button>

        @if ($camera)
            <button type="button" x-on:click="$refs.cameraInput.click()" class="panel-btn-secondary px-3 py-1.5 text-xs">
                <x-panel.icon name="camera" class="h-4 w-4" />
                Ambil Foto
            </button>
        @endif

        <span class="text-xs text-slate-500" x-show="fileName" x-text="fileName"></span>
        <span class="text-xs font-semibold text-brand-700" wire:loading wire:target="{{ $model }}">Mengunggah…</span>
    </div>

    <p class="mt-1.5 text-xs text-slate-400">{{ $hint }}</p>
    @error($model) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
</div>
