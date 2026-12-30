<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a
                href="{{ $isEdit && $application ? \App\Support\PanelContext::route('recruitment.applications.show', $application->id) : \App\Support\PanelContext::route('recruitment.applications.index') }}"
                class="panel-btn-icon"
                title="Kembali"
                aria-label="Kembali"
            >
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $isEdit ? 'Edit Lamaran Kerja' : 'Tambah Lamaran Kerja' }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $isEdit && $application ? $application->name.' · '.$application->application_number : 'Isi data pelamar secara lengkap. Nomor lamaran dibuat otomatis.' }}
                </p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Validasi gagal — periksa kembali kolom bertanda merah.</p>
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        <section class="panel-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Informasi Pribadi</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="panel-label" for="ja-name">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input id="ja-name" type="text" wire:model="form.name" class="panel-input">
                    @error('form.name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-nik">NIK (KTP) <span class="text-rose-500">*</span></label>
                    <input id="ja-nik" type="text" maxlength="16" wire:model.live="form.id_number" class="panel-input" placeholder="16 digit NIK">
                    <p class="mt-1 text-xs text-slate-500">{{ strlen((string) ($form['id_number'] ?? '')) }} / 16 digit</p>
                    @error('form.id_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-place">Tempat Lahir <span class="text-rose-500">*</span></label>
                    <input id="ja-place" type="text" wire:model="form.place_birth" class="panel-input">
                    @error('form.place_birth') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-dob">Tanggal Lahir <span class="text-rose-500">*</span></label>
                    <input id="ja-dob" type="date" wire:model="form.date_birth" class="panel-input">
                    @error('form.date_birth') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Jenis Kelamin <span class="text-rose-500">*</span></label>
                    <x-panel.search-select
                        model="form.gender"
                        :options="['male' => 'Laki-laki', 'female' => 'Perempuan']"
                        :selected="$form['gender'] ?? ''"
                        placeholder="Pilih jenis kelamin"
                        :searchable="false"
                    />
                    @error('form.gender') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Status Pernikahan <span class="text-rose-500">*</span></label>
                    <x-panel.search-select
                        model="form.marital_status"
                        :options="['single' => 'Belum Menikah', 'married' => 'Menikah', 'divorced' => 'Cerai', 'widowed' => 'Janda/Duda']"
                        :selected="$form['marital_status'] ?? ''"
                        placeholder="Pilih status pernikahan"
                        :searchable="false"
                    />
                    @error('form.marital_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="panel-label" for="ja-address">Alamat Lengkap <span class="text-rose-500">*</span></label>
                    <textarea id="ja-address" rows="3" wire:model="form.address" class="panel-input"></textarea>
                    @error('form.address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-phone">No. Telepon <span class="text-rose-500">*</span></label>
                    <input id="ja-phone" type="text" wire:model="form.phone_number" class="panel-input" placeholder="081234567890">
                    @error('form.phone_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-email">Email <span class="text-rose-500">*</span></label>
                    <input id="ja-email" type="email" wire:model="form.email" class="panel-input" placeholder="pelamar@email.com">
                    @error('form.email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="panel-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Dokumen Lamaran</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="panel-label" for="ja-photo">Foto Pas (4×6) @if (! $isEdit)<span class="text-rose-500">*</span>@endif</label>
                    <div class="flex items-center gap-3">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-brand-200 bg-slate-50">
                            @if ($photoUpload)
                                <img src="{{ $photoUpload->temporaryUrl() }}" alt="Preview foto" class="h-full w-full object-cover">
                            @elseif ($existingPhoto)
                                <img src="{{ \App\Support\PanelFiles::url($existingPhoto) }}" alt="Foto pelamar" class="h-full w-full object-cover">
                            @else
                                <x-panel.icon name="user" class="h-7 w-7 text-slate-400" />
                            @endif
                        </div>
                        <input
                            id="ja-photo"
                            type="file"
                            wire:model="photoUpload"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                        >
                    </div>
                    <p class="mt-1 text-xs text-slate-500">JPG/PNG/WebP, maks. 15 MB.</p>
                    @error('photoUpload') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="ja-docs">Dokumen Pendukung (PDF)</label>
                    <input
                        id="ja-docs"
                        type="file"
                        multiple
                        wire:model="documentUploads"
                        accept=".pdf"
                        class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    >
                    <p class="mt-1 text-xs text-slate-500">CV, Ijazah, KTP (PDF, maks. 10 MB per file).</p>
                    @error('documentUploads.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                    @if ($existingDocuments !== [])
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($existingDocuments as $idx => $docPath)
                                <li class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                                    <a href="{{ \App\Support\PanelFiles::url($docPath) }}" target="_blank" rel="noopener" class="truncate font-semibold text-brand-700 hover:underline">{{ basename($docPath) }}</a>
                                    <button type="button" wire:click="removeExistingDocument({{ $idx }})" class="panel-action panel-action-danger px-2 py-0.5 text-[11px]">Hapus</button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>

        <section class="panel-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Posisi yang Dilamar</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <label class="panel-label">Bagian <span class="text-rose-500">*</span></label>
                    <x-panel.search-select
                        model="form.applied_department_id"
                        :options="$departments"
                        :selected="$form['applied_department_id'] ?? ''"
                        placeholder="Pilih bagian"
                        search-placeholder="Cari bagian…"
                        live
                    />
                    @error('form.applied_department_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Sub Bagian</label>
                    <x-panel.search-select
                        model="form.applied_sub_department_id"
                        :options="$subDepartments"
                        :selected="$form['applied_sub_department_id'] ?? ''"
                        placeholder="Pilih sub bagian"
                        empty-label="Tanpa sub bagian"
                        search-placeholder="Cari sub bagian…"
                        allow-empty
                    />
                    @error('form.applied_sub_department_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Posisi <span class="text-rose-500">*</span></label>
                    <x-panel.search-select
                        model="form.applied_position_id"
                        :options="$positions"
                        :selected="$form['applied_position_id'] ?? ''"
                        placeholder="Pilih posisi"
                        search-placeholder="Cari posisi…"
                    />
                    @error('form.applied_position_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="panel-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Pendidikan</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="panel-label">Tingkat Pendidikan <span class="text-rose-500">*</span></label>
                    <x-panel.search-select
                        model="form.education_level_id"
                        :options="$educations"
                        :selected="$form['education_level_id'] ?? ''"
                        placeholder="Pilih tingkat pendidikan"
                        search-placeholder="Cari pendidikan…"
                    />
                    @error('form.education_level_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-inst">Nama Institusi <span class="text-rose-500">*</span></label>
                    <input id="ja-inst" type="text" wire:model="form.education_institution" class="panel-input">
                    @error('form.education_institution') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label" for="ja-major">Jurusan</label>
                    <input id="ja-major" type="text" wire:model="form.education_major" class="panel-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="panel-label" for="ja-grad">Tahun Lulus <span class="text-rose-500">*</span></label>
                        <input id="ja-grad" type="number" min="1980" max="{{ now()->year }}" wire:model="form.education_graduation_year" class="panel-input">
                        @error('form.education_graduation_year') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ja-gpa">IPK / Nilai</label>
                        <input id="ja-gpa" type="number" step="0.01" min="0" max="5" wire:model="form.education_gpa" class="panel-input">
                    </div>
                </div>
            </div>
        </section>

        <section class="panel-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Pengalaman Kerja, Ekspektasi &amp; Referensi</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="panel-label" for="ja-company">Perusahaan Terakhir</label>
                    <input id="ja-company" type="text" wire:model="form.last_company_name" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-last-pos">Posisi Terakhir</label>
                    <input id="ja-last-pos" type="text" wire:model="form.last_position" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-work-start">Mulai Kerja</label>
                    <input id="ja-work-start" type="date" wire:model="form.last_work_start_date" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-work-end">Berakhir</label>
                    <input id="ja-work-end" type="date" wire:model="form.last_work_end_date" class="panel-input">
                    @error('form.last_work_end_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="panel-label" for="ja-work-desc">Deskripsi Pekerjaan</label>
                    <textarea id="ja-work-desc" rows="2" wire:model="form.last_work_description" class="panel-input"></textarea>
                </div>
                <div>
                    <label class="panel-label" for="ja-last-sal">Gaji Terakhir (Rp)</label>
                    <input id="ja-last-sal" type="number" step="any" min="0" wire:model="form.last_salary" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-exp-sal">Ekspektasi Gaji (Rp)</label>
                    <input id="ja-exp-sal" type="number" step="any" min="0" wire:model="form.expected_salary" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-avail">Bisa Mulai Kerja</label>
                    <input id="ja-avail" type="date" wire:model="form.available_start_date" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Status</label>
                    <x-panel.search-select
                        model="form.status"
                        :options="$statuses"
                        :selected="$form['status'] ?? 'submitted'"
                        :searchable="false"
                    />
                </div>
                <div>
                    <label class="panel-label" for="ja-ref-name">Nama Referensi</label>
                    <input id="ja-ref-name" type="text" wire:model="form.reference_name" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-ref-phone">Telepon Referensi</label>
                    <input id="ja-ref-phone" type="text" wire:model="form.reference_phone" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-ref-rel">Hubungan Referensi</label>
                    <input id="ja-ref-rel" type="text" wire:model="form.reference_relation" class="panel-input">
                </div>
                <div>
                    <label class="panel-label" for="ja-notes">Catatan HR</label>
                    <textarea id="ja-notes" rows="2" wire:model="form.notes" class="panel-input"></textarea>
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a
                href="{{ $isEdit && $application ? \App\Support\PanelContext::route('recruitment.applications.show', $application->id) : \App\Support\PanelContext::route('recruitment.applications.index') }}"
                class="panel-btn-secondary"
            >
                Batal
            </a>
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lamaran' }}
            </button>
        </div>
    </form>
</div>
