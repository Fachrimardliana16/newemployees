<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Data kepegawaian dan riwayat pribadi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="openPasswordForm" class="panel-btn-secondary text-xs">Ubah Kata Sandi</button>
            @if ($employee)
                <button type="button" wire:click="openContactForm" class="panel-btn-secondary text-xs">Ubah Kontak</button>
            @endif
        </div>
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center">
            <p class="text-sm text-slate-500">Data pegawai belum terhubung ke akun ini. Hubungi administrator HRD.</p>
        </div>
    @else
        <div class="panel-card overflow-hidden">
            <div class="bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 px-6 py-6 text-white">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/15 text-2xl font-bold ring-1 ring-white/20">
                        @if ($employee->image)
                            <img src="{{ \App\Support\PanelContext::route('employees.photo', $employee->id) }}" alt="{{ $employee->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                        @else
                            {{ \App\Support\PanelFormat::initial($employee->name) }}
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-xl font-bold">{{ $employee->name }}</h2>
                        <p class="mt-1 text-sm text-blue-100">{{ $employee->position?->name ?? '—' }} · {{ $employee->department?->name ?? '—' }}</p>
                        <p class="mt-2 text-xs text-blue-200">NIPPAM {{ $employee->nippam ?: '—' }} · {{ $employee->employmentStatus?->name ?? '—' }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/10">
                            <p class="text-lg font-bold tabular-nums">{{ (int) ($monthly->total_in ?? 0) }}</p>
                            <p class="text-[10px] text-blue-200">Masuk</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/10">
                            <p class="text-lg font-bold tabular-nums">{{ (int) ($monthly->total_late ?? 0) }}</p>
                            <p class="text-[10px] text-blue-200">Terlambat</p>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/10">
                            <p class="text-lg font-bold tabular-nums">{{ $pendingPermissions }}</p>
                            <p class="text-[10px] text-blue-200">Izin pending</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel-tabs no-scrollbar" role="tablist" aria-label="Tab profil saya">
                @foreach (['profil' => 'Profil', 'keluarga' => 'Keluarga', 'pelatihan' => 'Pelatihan', 'kehadiran' => 'Kehadiran', 'izin' => 'Izin', 'kontrak' => 'Kontrak', 'karir' => 'Karier', 'dokumen' => 'Dokumen'] as $key => $label)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        wire:click="setTab('{{ $key }}')"
                        @class([
                            'panel-tab',
                            'border-b-2 border-brand-600 bg-brand-50/50 text-brand-700' => $tab === $key,
                            'text-slate-500 hover:text-slate-800' => $tab !== $key,
                        ])
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="p-5 sm:p-6">
                @if ($tab === 'profil')
                    <div class="grid gap-x-8 gap-y-6 md:grid-cols-2 xl:grid-cols-3">
                        @php
                            $fields = [
                                'Nama lengkap' => $employee->name,
                                'NIPPAM' => $employee->nippam,
                                'PIN absensi' => $employee->pin,
                                'Jenis kelamin' => \App\Support\PanelFormat::gender($employee->gender),
                                'Tempat lahir' => $employee->place_birth,
                                'Tanggal lahir' => $employee->date_birth?->translatedFormat('d M Y'),
                                'Agama' => $employee->religion,
                                'Status pernikahan' => \App\Support\PanelFormat::maritalStatus($employee->marital_status),
                                'Golongan darah' => $employee->blood_type,
                                'Telepon' => $employee->phone_number,
                                'Email' => $employee->email,
                                'Email kantor' => $employee->office_email,
                                'Alamat' => $employee->address,
                                'Departemen' => $employee->department?->name,
                                'Jabatan' => $employee->position?->name,
                                'Status kerja' => $employee->employmentStatus?->name,
                                'Grade' => $employee->grade?->name,
                                'Service grade' => $employee->serviceGrade?->service_grade ? $employee->serviceGrade->service_grade.' tahun' : null,
                                'Pendidikan' => $employee->education?->name,
                                'Perjanjian kerja' => $employee->agreement?->name,
                                'Tanggal masuk' => $employee->entry_date?->translatedFormat('d M Y'),
                                'Akhir perjanjian' => $employee->agreement_date_end?->translatedFormat('d M Y'),
                                'Tanggal pensiun' => $employee->retirement?->translatedFormat('d M Y'),
                                'Sisa cuti' => $employee->remaining_leave_balance.' hari',
                            ];
                        @endphp
                        @foreach ($fields as $label => $value)
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                                <p class="mt-1 text-sm font-medium text-slate-900">{{ filled($value) ? $value : '—' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($tab === 'keluarga')
                    <div class="grid gap-3 sm:grid-cols-2">
                        @forelse ($families as $family)
                            <div class="rounded-xl border border-slate-200 p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-slate-900">{{ $family->family_name }}</p>
                                    @if ($family->is_emergency_contact)
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Darurat</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-slate-500">{{ $family->masterFamily?->name ?? '—' }} · {{ \App\Support\PanelFormat::gender($family->family_gender) }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $family->family_date_birth?->translatedFormat('d M Y') ?? '—' }} · {{ $family->family_phone ?? '—' }}</p>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400 sm:col-span-2">Belum ada data keluarga.</p>
                        @endforelse
                    </div>
                    @if ($families instanceof \Illuminate\Pagination\LengthAwarePaginator && $families->hasPages())
                        <div class="mt-4">{{ $families->links() }}</div>
                    @endif
                @endif

                @if ($tab === 'pelatihan')
                    <div class="space-y-3">
                        @forelse ($trainings as $training)
                            <div class="rounded-xl border border-slate-200 p-4">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="font-semibold text-slate-900">{{ $training->training_title }}</p>
                                    <p class="text-xs text-slate-500">{{ $training->training_date?->translatedFormat('d M Y') }}</p>
                                </div>
                                <p class="mt-1 text-sm text-slate-500">{{ $training->organizer ?? '—' }} · {{ $training->training_location ?? '—' }}</p>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">Belum ada riwayat pelatihan.</p>
                        @endforelse
                    </div>
                    @if ($trainings instanceof \Illuminate\Pagination\LengthAwarePaginator && $trainings->hasPages())
                        <div class="mt-4">{{ $trainings->links() }}</div>
                    @endif
                @endif

                @if ($tab === 'dokumen')
                    <div class="space-y-3">
                        @forelse ($documents as $document)
                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                    <x-panel.icon name="document" class="h-5 w-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $document->document_name ?: 'Dokumen' }}</p>
                                    <p class="text-xs text-slate-500">{{ $document->document_type ?: '—' }} · {{ $document->issue_date?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}</p>
                                </div>
                                <a href="{{ \App\Support\PanelContext::route('documents.download', $document->id) }}" class="panel-btn-secondary px-3 py-2 text-xs">Unduh</a>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">Belum ada dokumen.</p>
                        @endforelse
                    </div>
                    @if ($documents instanceof \Illuminate\Pagination\LengthAwarePaginator && $documents->hasPages())
                        <div class="mt-4">{{ $documents->links() }}</div>
                    @endif
                @endif

                @if ($tab === 'kehadiran')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm text-slate-500">15 catatan absensi terbaru.</p>
                            <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="text-xs font-semibold text-brand-700">Lihat semua</a>
                        </div>
                        @forelse ($attendanceHistory as $record)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 px-4 py-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $record->attendance_time?->translatedFormat('d M Y H:i') }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ \App\Support\PanelFormat::attendanceState($record->state) }} · {{ $record->location_address ?: $record->officeLocation?->name ?: '—' }}</p>
                                </div>
                                <x-panel.status-badge type="attendance" :status="$record->attendance_status" />
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">Belum ada riwayat absensi.</p>
                        @endforelse
                    </div>
                @endif

                @if ($tab === 'izin')
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm text-slate-500">15 pengajuan izin/cuti terbaru.</p>
                            <a href="{{ \App\Support\PanelContext::route('permissions.index') }}" class="text-xs font-semibold text-brand-700">Lihat semua</a>
                        </div>
                        @forelse ($permissionHistory as $permission)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 px-4 py-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $permission->permission?->name ?? 'Izin' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $permission->start_permission_date?->translatedFormat('d M Y') }} – {{ $permission->end_permission_date?->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-panel.status-badge :status="$permission->approval_status" />
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">Belum ada pengajuan izin.</p>
                        @endforelse
                    </div>
                @endif

                @if ($tab === 'kontrak')
                    <div class="space-y-3">
                        @forelse ($agreements as $agreement)
                            <div class="rounded-xl border border-slate-200 px-4 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $agreement->agreement_number ?: 'Perjanjian Kerja' }}</p>
                                    <span class="panel-badge {{ $agreement->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-200' }}">{{ $agreement->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $agreement->agreement_date_start?->translatedFormat('d M Y') }} – {{ $agreement->agreement_date_end?->translatedFormat('d M Y') }}</p>
                            </div>
                        @empty
                            <p class="py-10 text-center text-sm text-slate-400">Belum ada riwayat kontrak.</p>
                        @endforelse
                    </div>
                @endif

                @if ($tab === 'karir')
                    <div class="space-y-6">
                        <section>
                            <h3 class="text-sm font-bold text-slate-900">Riwayat Mutasi</h3>
                            <div class="mt-2 space-y-2">
                                @forelse ($mutations as $mutation)
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><span class="font-semibold text-slate-800">{{ $mutation->decision_letter_number ?: 'Mutasi' }}</span><span class="ml-2 text-xs text-slate-500">{{ $mutation->mutation_date?->translatedFormat('d M Y') }}</span></div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada mutasi.</p>
                                @endforelse
                            </div>
                        </section>
                        <section>
                            <h3 class="text-sm font-bold text-slate-900">Riwayat Karier</h3>
                            <div class="mt-2 space-y-2">
                                @forelse ($careerMovements as $movement)
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><span class="font-semibold text-slate-800">{{ $movement->decision_letter_number ?: ucfirst((string) $movement->type) }}</span><span class="ml-2 text-xs text-slate-500">{{ $movement->movement_date?->translatedFormat('d M Y') }}</span></div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada perpindahan karier.</p>
                                @endforelse
                            </div>
                        </section>
                        <section>
                            <h3 class="text-sm font-bold text-slate-900">Riwayat Promosi</h3>
                            <div class="mt-2 space-y-2">
                                @forelse ($promotions as $promotion)
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><span class="font-semibold text-slate-800">{{ $promotion->decision_letter_number ?: 'Promosi' }}</span><span class="ml-2 text-xs text-slate-500">{{ $promotion->promotion_date?->translatedFormat('d M Y') }}</span></div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada promosi.</p>
                                @endforelse
                            </div>
                        </section>
                        <section>
                            <h3 class="text-sm font-bold text-slate-900">Kenaikan Gaji Berkala</h3>
                            <div class="mt-2 space-y-2">
                                @forelse ($periodicIncreases as $increase)
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><span class="font-semibold text-slate-800">{{ $increase->number_psi ?: 'KGB' }}</span><span class="ml-2 text-xs text-slate-500">{{ $increase->date_periodic_salary_increase?->translatedFormat('d M Y') }}</span></div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada KGB.</p>
                                @endforelse
                            </div>
                        </section>
                        <section>
                            <h3 class="text-sm font-bold text-slate-900">Riwayat SK</h3>
                            <div class="mt-2 space-y-2">
                                @forelse ($appointments as $appointment)
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><span class="font-semibold text-slate-800">{{ $appointment->decision_letter_number ?: 'SK' }}</span><span class="ml-2 text-xs text-slate-500">{{ $appointment->appointment_date?->translatedFormat('d M Y') }}</span></div>
                                @empty
                                    <p class="text-sm text-slate-400">Belum ada SK.</p>
                                @endforelse
                            </div>
                        </section>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($showPasswordForm)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <h3 class="text-lg font-bold text-slate-900">Ubah Kata Sandi</h3>
                <form wire:submit="updatePassword" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="current-password">Kata sandi saat ini</label>
                        <input id="current-password" type="password" wire:model="current_password" class="panel-input" autocomplete="current-password">
                        @error('current_password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="new-password">Kata sandi baru</label>
                        <input id="new-password" type="password" wire:model="password" class="panel-input" autocomplete="new-password">
                        @error('password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="new-password-confirmation">Konfirmasi kata sandi baru</label>
                        <input id="new-password-confirmation" type="password" wire:model="password_confirmation" class="panel-input" autocomplete="new-password">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closePasswordForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showContactForm)
        <div class="panel-modal-backdrop" wire:click.self="closeContactForm">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Ubah Kontak & Profil</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Perubahan akan tercatat di activity log.</p>
                    </div>
                    <button type="button" wire:click="closeContactForm" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="updateContact" class="mt-4 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="panel-label" for="contact-phone">Nomor telepon</label>
                            <input id="contact-phone" type="text" wire:model="contact_phone" class="panel-input">
                            @error('contact_phone') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="panel-label" for="contact-blood">Golongan darah</label>
                            <select id="contact-blood" wire:model="contact_blood_type" class="panel-input">
                                <option value="">— Pilih —</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                            </select>
                            @error('contact_blood_type') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="panel-label" for="contact-religion">Agama</label>
                        <input id="contact-religion" type="text" wire:model="contact_religion" class="panel-input" placeholder="Contoh: Islam, Kristen, Katolik…">
                        @error('contact_religion') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="contact-address">Alamat</label>
                        <textarea id="contact-address" wire:model="contact_address" rows="3" class="panel-input"></textarea>
                        @error('contact_address') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="contact-photo">Foto profil (opsional)</label>
                        <input id="contact-photo" type="file" wire:model="contact_photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="mt-1 text-xs text-slate-400">JPG/PNG/WEBP, maks. 2 MB.</p>
                        @error('contact_photo') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeContactForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
