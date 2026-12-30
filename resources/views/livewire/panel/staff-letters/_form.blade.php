<form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
    @foreach ($meta['fields'] as $field)
        @php $fname = $field['name']; @endphp
        @continue(in_array($fname, ['is_manual_signatory', 'signatory_employee_id', 'signatory_name', 'signatory_position', 'status'], true))

        <div class="{{ $field['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
            <label class="panel-label">{{ $field['label'] }}</label>

            @if ($fname === 'registration_number')
                <div class="flex gap-2">
                    <input
                        type="text"
                        wire:model="form.registration_number"
                        @readonly(! $registrationNumberEditable)
                        @class([
                            'panel-input',
                            'opacity-80 bg-[var(--color-surface-subtle)]' => ! $registrationNumberEditable,
                        ])
                    >
                    <button type="button" wire:click="toggleRegistrationNumberEdit" class="panel-btn-secondary shrink-0 px-3 py-2 text-xs">
                        <x-panel.icon :name="$registrationNumberEditable ? 'check' : 'pencil'" class="h-4 w-4" />
                        {{ $registrationNumberEditable ? 'Selesai' : 'Ubah Nomor' }}
                    </button>
                </div>
                <p class="mt-1 text-xs text-[var(--color-text-muted)]">Nomor dibuat otomatis dan dikunci. Klik “Ubah Nomor” bila ingin menyesuaikan.</p>
            @elseif ($fname === 'shs_category' && $type === 'dinas')
                <x-panel.search-select
                    model="form.shs_category"
                    :options="$shsCategories"
                    :selected="$form['shs_category'] ?? ''"
                    placeholder="Pilih kategori SHS…"
                    empty-label="Tanpa SHS"
                    allow-empty
                    live
                />
            @elseif ($fname === 'shs_location' && $type === 'dinas')
                <x-panel.search-select
                    model="form.shs_location"
                    :options="$shsLocationOptions"
                    :selected="$form['shs_location'] ?? ''"
                    placeholder="Pilih zona/wilayah SHS…"
                    empty-label="Tanpa lokasi SHS"
                    allow-empty
                    live
                />
            @elseif ($field['type'] === 'textarea')
                <textarea wire:model="form.{{ $fname }}" rows="3" class="panel-input"></textarea>
            @elseif ($field['type'] === 'employee')
                <x-panel.search-select
                    :model="'form.'.$fname"
                    :options="$employees"
                    :selected="$form[$fname] ?? ''"
                    placeholder="Pilih pegawai…"
                    empty-label="Pilih pegawai…"
                    search-placeholder="Cari nama pegawai…"
                    allow-empty
                    live
                />
            @elseif ($field['type'] === 'position')
                @php
                    $positionId = $form[$fname] ?? null;
                    if (blank($positionId) && $fname === 'employee_position_id') {
                        $positionId = $employeePositionMap[$form['assigning_employee_id'] ?? ''] ?? null;
                    }
                @endphp
                <input
                    type="text"
                    value="{{ $positions[$positionId] ?? '' }}"
                    class="panel-input bg-[var(--color-surface-subtle)] text-[var(--color-text-primary)]"
                    readonly
                    placeholder="Otomatis mengikuti pegawai"
                >
                <p class="mt-1 text-xs text-[var(--color-text-muted)]">Jabatan otomatis mengikuti pegawai yang dipilih.</p>
            @elseif ($field['type'] === 'date')
                <input
                    type="date"
                    wire:model.live="form.{{ $fname }}"
                    class="panel-input"
                    @if ($fname === 'end_date' && filled($form['start_date'] ?? null)) min="{{ $form['start_date'] }}" @endif
                >
            @else
                <input type="text" wire:model="form.{{ $fname }}" class="panel-input">
            @endif

            @error('form.'.$fname) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    @endforeach

    @if ($type === 'dinas')
        <div>
            <label class="panel-label" for="letter-acc-cost">Biaya Akomodasi &amp; Cadangan (Rp)</label>
            <input id="letter-acc-cost" type="number" min="0" step="1000" wire:model.live.debounce.400ms="form.accommodation_reserve_cost" class="panel-input tabular-nums">
            <p class="mt-1 text-xs text-[var(--color-text-muted)]">Gabungan hotel dan uang cadangan (input manual).</p>
            @error('form.accommodation_reserve_cost') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    @endif

    {{-- Pegawai Tambahan --}}
    <div class="rounded-2xl border border-[var(--color-border-default)] bg-[var(--color-surface-subtle)]/50 p-4 sm:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-bold text-[var(--color-text-primary)]">Pegawai Tambahan / Pengikut</h4>
                <p class="text-xs text-[var(--color-text-muted)]">Tambahkan pegawai lain yang ikut dalam {{ $type === 'tugas' ? 'penugasan' : 'perjalanan' }}.</p>
            </div>
            <button type="button" wire:click="addAdditional" class="panel-btn-soft panel-btn-sm">+ Tambah Pengikut</button>
        </div>

        <div class="mt-3 space-y-2.5">
            @forelse ($additionalEmployees as $index => $row)
                <div wire:key="additional-{{ $index }}" class="grid gap-3 rounded-xl border border-[var(--color-border-default)] bg-[var(--color-surface-card)] p-3 sm:grid-cols-12 sm:items-end">
                    <div class="{{ $type === 'dinas' ? 'sm:col-span-5' : 'sm:col-span-7' }}">
                        <label class="panel-label text-xs">Pegawai</label>
                        <x-panel.search-select
                            :model="'additionalEmployees.'.$index.'.employee_id'"
                            :options="$employees"
                            :selected="$row['employee_id'] ?? ''"
                            placeholder="Pilih pegawai…"
                            empty-label="Pilih pegawai…"
                            search-placeholder="Cari nama pegawai…"
                            allow-empty
                            live
                        />
                    </div>
                    <div class="{{ $type === 'dinas' ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                        <label class="panel-label text-xs">Jabatan</label>
                        <input type="text" wire:model="additionalEmployees.{{ $index }}.position" class="panel-input bg-[var(--color-surface-subtle)]" readonly placeholder="Otomatis">
                    </div>
                    @if ($type === 'dinas')
                        <div class="sm:col-span-3">
                            <label class="panel-label text-xs">Uang Saku/Hari</label>
                            <input type="number" wire:model="additionalEmployees.{{ $index }}.pocket_money_cost" class="panel-input bg-[var(--color-surface-subtle)] tabular-nums" readonly>
                        </div>
                    @endif
                    <div class="sm:col-span-1 sm:text-right">
                        <button type="button" wire:click="removeAdditional({{ $index }})" class="panel-action panel-action-danger">Hapus</button>
                    </div>
                </div>
            @empty
                <p class="rounded-xl border border-dashed border-[var(--color-border-default)] px-3 py-4 text-center text-xs text-[var(--color-text-muted)]">Belum ada pegawai tambahan.</p>
            @endforelse
        </div>
    </div>

    @if ($type === 'dinas')
        @php
            $travelDays = max(0, (int) ($form['trip_duration_days'] ?? 0));
            $participants = collect();

            if (! empty($form['employee_id'])) {
                $participants->push([
                    'name' => $employees[$form['employee_id']] ?? 'Pegawai Utama',
                    'position' => $positions[$employeePositionMap[$form['employee_id']] ?? ''] ?? '—',
                    'pocket' => (float) ($form['pocket_money_cost'] ?? 0),
                    'main' => true,
                ]);
            }

            foreach ($additionalEmployees as $row) {
                if (empty($row['employee_id'])) {
                    continue;
                }
                $participants->push([
                    'name' => $employees[$row['employee_id']] ?? 'Pegawai',
                    'position' => $row['position'] ?? '—',
                    'pocket' => (float) ($row['pocket_money_cost'] ?? 0),
                    'main' => false,
                ]);
            }

            $totalPocket = $participants->sum(fn ($p) => $p['pocket'] * $travelDays);
            $accommodation = (float) ($form['accommodation_reserve_cost'] ?? 0);
            $calculatedTotal = $totalPocket + $accommodation;
            $hasMissingPocket = $participants->contains(fn ($p) => $p['pocket'] <= 0);
        @endphp

        <div class="rounded-2xl border border-[var(--color-border-brand)] bg-[var(--color-brand-soft-bg)]/60 p-4 sm:col-span-2">
            <h4 class="text-sm font-bold text-[var(--color-text-primary)]">Ringkasan Biaya Perjalanan</h4>

            <div class="mt-3 space-y-2">
                @forelse ($participants as $participant)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-card)] px-3 py-2 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-[var(--color-text-primary)]">
                                {{ $participant['name'] }}
                                <span class="ml-1 rounded-full bg-[var(--color-brand-soft-bg)] px-2 py-0.5 text-[10px] font-bold uppercase text-[var(--color-brand-soft-text)]">{{ $participant['main'] ? 'Utama' : 'Pengikut' }}</span>
                            </p>
                            <p class="text-xs text-[var(--color-text-muted)]">{{ $participant['position'] }} · Rp {{ number_format($participant['pocket'], 0, ',', '.') }}/hari × {{ $travelDays }} hari</p>
                        </div>
                        <span class="font-semibold text-[var(--color-text-primary)] tabular-nums">Rp {{ number_format($participant['pocket'] * $travelDays, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-[var(--color-border-brand)] px-3 py-3 text-center text-xs text-[var(--color-brand-soft-text)]">Pilih pegawai utama terlebih dahulu.</p>
                @endforelse
            </div>

            @if ($hasMissingPocket)
                <p class="mt-3 rounded-xl border border-amber-300/60 bg-amber-50/90 px-3 py-2 text-xs font-semibold text-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                    Sebagian peserta belum memiliki uang saku. Pastikan kategori/zona SHS dan jabatan pegawai sudah sesuai.
                </p>
            @endif

            <div class="mt-3 grid gap-2 border-t border-[var(--color-border-brand)] pt-3 text-sm sm:grid-cols-2">
                <div class="flex justify-between gap-3"><span class="text-[var(--color-text-secondary)]">Lama perjalanan</span><span class="font-semibold text-[var(--color-text-primary)] tabular-nums">{{ $travelDays }} hari</span></div>
                <div class="flex justify-between gap-3"><span class="text-[var(--color-text-secondary)]">Total peserta</span><span class="font-semibold text-[var(--color-text-primary)] tabular-nums">{{ $participants->count() }} orang</span></div>
                <div class="flex justify-between gap-3"><span class="text-[var(--color-text-secondary)]">Subtotal uang saku</span><span class="font-semibold text-[var(--color-text-primary)] tabular-nums">Rp {{ number_format($totalPocket, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-3"><span class="text-[var(--color-text-secondary)]">Akomodasi &amp; cadangan</span><span class="font-semibold text-[var(--color-text-primary)] tabular-nums">Rp {{ number_format($accommodation, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-3 border-t border-[var(--color-border-brand)] pt-3 sm:col-span-2">
                    <span class="font-bold text-[var(--color-text-primary)]">Estimasi Total Biaya</span>
                    <span class="text-lg font-bold text-[var(--color-brand-soft-text)] tabular-nums">Rp {{ number_format($calculatedTotal, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.panel.staff-letters._signatory')

    <div class="flex justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4 sm:col-span-2">
        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
            {{ $editingId ? 'Simpan perubahan' : 'Simpan' }}
        </button>
    </div>
</form>
