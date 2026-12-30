@php
    $tabs = [
        'personal' => 'Data Personal',
        'contact' => 'Kontak & Identitas',
        'finance' => 'Keuangan & Asuransi',
        'employment' => 'Kepegawaian',
        'dates' => 'Tanggal & Lainnya',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a
                href="{{ $isEdit && $employee ? \App\Support\PanelContext::route('employees.show', $employee->id) : \App\Support\PanelContext::route('employees.index') }}"
                class="panel-btn-icon"
                title="Kembali"
                aria-label="Kembali"
            >
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $isEdit ? 'Edit Pegawai' : 'Tambah Pegawai' }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $isEdit && $employee ? $employee->name.' · NIPPAM '.($employee->nippam ?: '—') : 'Lengkapi data pegawai di lima tab di bawah. NIPPAM dan PIN dibuat otomatis bila dikosongkan.' }}
                </p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Validasi gagal — periksa kembali kolom bertanda merah.</p>
        </div>
    @endif

    <form wire:submit="save" class="panel-card overflow-hidden">
        <div class="panel-tabs no-scrollbar" role="tablist" aria-label="Tab formulir pegawai">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $key }}')"
                    @class([
                        'panel-tab flex items-center gap-2',
                        'border-b-2 border-brand-600 bg-brand-50/50 text-brand-700' => $tab === $key,
                        'text-slate-500 hover:text-slate-800' => $tab !== $key,
                    ])
                >
                    <span>{{ $label }}</span>
                    @if (! empty($tabErrors[$key]))
                        <span class="h-2 w-2 rounded-full bg-rose-500" title="Ada kesalahan input"></span>
                    @endif
                </button>
            @endforeach
        </div>

        <div class="p-5 sm:p-6">
            {{-- Tab 1: Data Personal --}}
            <div @class(['space-y-5', 'hidden' => $tab !== 'personal'])>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:flex-row sm:items-center">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-brand-200 bg-white text-xl font-bold text-brand-700">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" alt="Preview foto" class="h-full w-full object-cover">
                            @elseif ($existingPhoto && $employee)
                                <img src="{{ \App\Support\PanelContext::route('employees.photo', $employee->id) }}" alt="{{ $employee->name }}" class="h-full w-full object-cover">
                            @else
                                <x-panel.icon name="user" class="h-8 w-8 text-slate-400" />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <label class="panel-label" for="emp-photo">Foto Pas</label>
                            <input
                                id="emp-photo"
                                type="file"
                                wire:model="photo"
                                accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full rounded-xl border border-dashed border-brand-200 bg-white px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700"
                            >
                            <p class="mt-1 text-xs text-slate-500">JPG/PNG/WebP, maks. 15 MB.</p>
                            @error('photo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="panel-label" for="emp-name">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="emp-name" type="text" wire:model="form.name" class="panel-input" placeholder="Nama sesuai KTP">
                            @error('form.name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="panel-label" for="emp-nippam">NIPPAM</label>
                                <input id="emp-nippam" type="text" wire:model="form.nippam" class="panel-input" placeholder="Otomatis bila kosong">
                                @error('form.nippam') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="panel-label" for="emp-pin">PIN Absensi</label>
                                <input id="emp-pin" type="text" wire:model="form.pin" class="panel-input" placeholder="Otomatis bila kosong">
                                @error('form.pin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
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
                        <label class="panel-label">Status Perkawinan <span class="text-rose-500">*</span></label>
                        <x-panel.search-select
                            model="form.marital_status"
                            :options="['single' => 'Belum Menikah', 'married' => 'Menikah', 'divorced' => 'Cerai', 'widowed' => 'Janda/Duda']"
                            :selected="$form['marital_status'] ?? ''"
                            placeholder="Pilih status perkawinan"
                            :searchable="false"
                        />
                        @error('form.marital_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="emp-place-birth">Tempat Lahir <span class="text-rose-500">*</span></label>
                        <input id="emp-place-birth" type="text" wire:model="form.place_birth" class="panel-input" placeholder="Contoh: Purbalingga">
                        @error('form.place_birth') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="emp-date-birth">Tanggal Lahir <span class="text-rose-500">*</span></label>
                        <input id="emp-date-birth" type="date" wire:model="form.date_birth" class="panel-input">
                        @error('form.date_birth') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="emp-religion">Agama</label>
                        <input id="emp-religion" type="text" wire:model="form.religion" class="panel-input" placeholder="Islam / Kristen / Katolik / dll">
                        @error('form.religion') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Golongan Darah</label>
                        <x-panel.search-select
                            model="form.blood_type"
                            :options="['A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O']"
                            :selected="$form['blood_type'] ?? ''"
                            placeholder="Pilih golongan darah"
                            empty-label="Tidak diisi"
                            :searchable="false"
                            allow-empty
                        />
                        @error('form.blood_type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Tab 2: Kontak & Identitas --}}
            <div @class(['grid gap-4 md:grid-cols-2', 'hidden' => $tab !== 'contact'])>
                <div class="md:col-span-2">
                    <label class="panel-label" for="emp-address">Alamat Lengkap</label>
                    <textarea id="emp-address" rows="3" wire:model="form.address" class="panel-input" placeholder="Alamat sesuai KTP"></textarea>
                    @error('form.address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-phone">Nomor Telepon</label>
                    <input id="emp-phone" type="text" wire:model="form.phone_number" class="panel-input" placeholder="081234567890">
                    @error('form.phone_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-nik">NIK (KTP)</label>
                    <input id="emp-nik" type="text" maxlength="16" wire:model="form.id_number" class="panel-input" placeholder="16 digit nomor KTP">
                    @error('form.id_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-kk">Nomor Kartu Keluarga</label>
                    <input id="emp-kk" type="text" maxlength="16" wire:model="form.familycard_number" class="panel-input" placeholder="16 digit nomor KK">
                    @error('form.familycard_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-email">Email Pribadi</label>
                    <input id="emp-email" type="email" wire:model="form.email" class="panel-input" placeholder="nama@email.com">
                    @error('form.email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-office-email">Email Kantor</label>
                    <input id="emp-office-email" type="email" wire:model="form.office_email" class="panel-input" placeholder="nama@pdampurbalingga.co.id">
                    @error('form.office_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Tab 3: Keuangan & Asuransi --}}
            <div @class(['grid gap-4 md:grid-cols-2', 'hidden' => $tab !== 'finance'])>
                <div>
                    <label class="panel-label" for="emp-bank">Nomor Rekening Bank</label>
                    <input id="emp-bank" type="text" wire:model="form.bank_account_number" class="panel-input" placeholder="Angka dan tanda strip">
                    @error('form.bank_account_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-npwp">Nomor NPWP</label>
                    <input id="emp-npwp" type="text" wire:model="form.npwp_number" class="panel-input" placeholder="XX.XXX.XXX.X-XXX.XXX">
                    @error('form.npwp_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-bpjs-tk">Nomor BPJS Ketenagakerjaan</label>
                    <input id="emp-bpjs-tk" type="text" wire:model="form.bpjs_tk_number" class="panel-input" maxlength="15">
                    @error('form.bpjs_tk_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label">Status BPJS Ketenagakerjaan</label>
                    <x-panel.search-select
                        model="form.bpjs_tk_status"
                        :options="['Aktif' => 'Aktif', 'Non-Aktif' => 'Non-Aktif']"
                        :selected="$form['bpjs_tk_status'] ?? ''"
                        placeholder="Pilih status"
                        empty-label="Tidak diisi"
                        :searchable="false"
                        allow-empty
                    />
                    @error('form.bpjs_tk_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-bpjs-kes">Nomor BPJS Kesehatan</label>
                    <input id="emp-bpjs-kes" type="text" wire:model="form.bpjs_kes_number" class="panel-input" maxlength="13">
                    @error('form.bpjs_kes_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label">Status BPJS Kesehatan</label>
                    <x-panel.search-select
                        model="form.bpjs_kes_status"
                        :options="['Aktif' => 'Aktif', 'Non-Aktif' => 'Non-Aktif']"
                        :selected="$form['bpjs_kes_status'] ?? ''"
                        placeholder="Pilih status"
                        empty-label="Tidak diisi"
                        :searchable="false"
                        allow-empty
                    />
                    @error('form.bpjs_kes_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label">Kelas Layanan BPJS</label>
                    <x-panel.search-select
                        model="form.bpjs_kes_class"
                        :options="['Kelas 1' => 'Kelas 1', 'Kelas 2' => 'Kelas 2', 'Kelas 3' => 'Kelas 3']"
                        :selected="$form['bpjs_kes_class'] ?? ''"
                        placeholder="Pilih kelas"
                        empty-label="Tidak diisi"
                        :searchable="false"
                        allow-empty
                    />
                    @error('form.bpjs_kes_class') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-dplk-pribadi">Rekening DPLK Pribadi</label>
                    <input id="emp-dplk-pribadi" type="text" wire:model="form.rek_dplk_pribadi" class="panel-input">
                    @error('form.rek_dplk_pribadi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-dplk-bersama">Rekening DPLK Bersama</label>
                    <input id="emp-dplk-bersama" type="text" wire:model="form.rek_dplk_bersama" class="panel-input">
                    @error('form.rek_dplk_bersama') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-dapenma">Nomor Dapenma</label>
                    <input id="emp-dapenma" type="text" wire:model="form.dapenma_number" class="panel-input">
                    @error('form.dapenma_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-dapenma-phdp">PHDP Dapenma (Rp)</label>
                    <input id="emp-dapenma-phdp" type="number" step="any" min="0" wire:model="form.dapenma_phdp" class="panel-input" placeholder="0">
                    @error('form.dapenma_phdp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label">Status Dapenma</label>
                    <x-panel.search-select
                        model="form.dapenma_status"
                        :options="['Aktif' => 'Aktif', 'Non-Aktif' => 'Non-Aktif']"
                        :selected="$form['dapenma_status'] ?? ''"
                        placeholder="Pilih status"
                        empty-label="Tidak diisi"
                        :searchable="false"
                        allow-empty
                    />
                    @error('form.dapenma_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Tab 4: Kepegawaian --}}
            <div @class(['space-y-5', 'hidden' => $tab !== 'employment'])>
                <div>
                    <label class="panel-label">Tipe Unit Kerja <span class="text-rose-500">*</span></label>
                    <div class="grid gap-2.5 sm:grid-cols-3">
                        @foreach (['bagian' => 'Bagian (Pusat)', 'cabang' => 'Cabang (Wilayah)', 'unit' => 'Unit (Wilayah)'] as $val => $label)
                            <label class="panel-check-tile">
                                <input type="radio" wire:model.live="work_unit_type" value="{{ $val }}" class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('work_unit_type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @if ($work_unit_type === 'bagian')
                        <div>
                            <label class="panel-label">Pilih Bagian <span class="text-rose-500">*</span></label>
                            <x-panel.search-select
                                model="form.bagian_id"
                                :options="$bagianOptions"
                                :selected="$form['bagian_id'] ?? ''"
                                placeholder="Pilih bagian"
                                search-placeholder="Cari bagian…"
                                live
                            />
                            @error('form.bagian_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @elseif ($work_unit_type === 'cabang')
                        <div>
                            <label class="panel-label">Pilih Cabang <span class="text-rose-500">*</span></label>
                            <x-panel.search-select
                                model="form.cabang_id"
                                :options="$cabangOptions"
                                :selected="$form['cabang_id'] ?? ''"
                                placeholder="Pilih cabang"
                                search-placeholder="Cari cabang…"
                                live
                            />
                            @error('form.cabang_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @elseif ($work_unit_type === 'unit')
                        <div>
                            <label class="panel-label">Pilih Unit <span class="text-rose-500">*</span></label>
                            <x-panel.search-select
                                model="form.unit_id"
                                :options="$unitOptions"
                                :selected="$form['unit_id'] ?? ''"
                                placeholder="Pilih unit"
                                search-placeholder="Cari unit…"
                                live
                            />
                            @error('form.unit_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @if (! empty($form['departments_id']))
                        <div>
                            <label class="panel-label">Sub Bagian</label>
                            <x-panel.search-select
                                model="form.sub_department_id"
                                :options="$subDepartmentOptions"
                                :selected="$form['sub_department_id'] ?? ''"
                                placeholder="Pilih sub bagian"
                                empty-label="Tanpa sub bagian"
                                search-placeholder="Cari sub bagian…"
                                allow-empty
                            />
                            @error('form.sub_department_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="panel-label">Posisi / Jabatan <span class="text-rose-500">*</span></label>
                        <x-panel.search-select
                            model="form.employee_position_id"
                            :options="$positionOptions"
                            :selected="$form['employee_position_id'] ?? ''"
                            placeholder="Pilih jabatan"
                            search-placeholder="Cari jabatan…"
                            live
                        />
                        @error('form.employee_position_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Status Kepegawaian <span class="text-rose-500">*</span></label>
                        <x-panel.search-select
                            model="form.employment_status_id"
                            :options="$statusOptions"
                            :selected="$form['employment_status_id'] ?? ''"
                            placeholder="Pilih status kepegawaian"
                            search-placeholder="Cari status…"
                        />
                        @error('form.employment_status_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Golongan</label>
                        <x-panel.search-select
                            model="form.basic_salary_id"
                            :options="$gradeOptions"
                            :selected="$form['basic_salary_id'] ?? ''"
                            placeholder="Pilih golongan"
                            empty-label="Tidak ada golongan"
                            search-placeholder="Cari golongan…"
                            allow-empty
                            live
                        />
                        @error('form.basic_salary_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Masa Kerja Golongan (MKG)</label>
                        <x-panel.search-select
                            model="form.employee_service_grade_id"
                            :options="$mkgOptions"
                            :selected="$form['employee_service_grade_id'] ?? ''"
                            placeholder="Pilih MKG"
                            empty-label="Tidak ada MKG"
                            search-placeholder="Cari MKG…"
                            allow-empty
                            live
                        />
                        @error('form.employee_service_grade_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Standar UMK / Gaji Non-Tetap</label>
                        <x-panel.search-select
                            model="form.non_permanent_salary_id"
                            :options="$nonPermanentSalaryOptions"
                            :selected="$form['non_permanent_salary_id'] ?? ''"
                            placeholder="Pilih standar UMK (opsional)"
                            empty-label="Tidak diisi"
                            search-placeholder="Cari standar UMK…"
                            allow-empty
                            live
                        />
                        @error('form.non_permanent_salary_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Tingkat Pendidikan</label>
                        <x-panel.search-select
                            model="form.employee_education_id"
                            :options="$educationOptions"
                            :selected="$form['employee_education_id'] ?? ''"
                            placeholder="Pilih pendidikan"
                            empty-label="Tidak diisi"
                            search-placeholder="Cari pendidikan…"
                            allow-empty
                        />
                        @error('form.employee_education_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Jenis Kontrak</label>
                        <x-panel.search-select
                            model="form.master_employee_agreement_id"
                            :options="$agreementOptions"
                            :selected="$form['master_employee_agreement_id'] ?? ''"
                            placeholder="Pilih jenis kontrak"
                            empty-label="Tidak diisi"
                            search-placeholder="Cari kontrak…"
                            allow-empty
                        />
                        @error('form.master_employee_agreement_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($estimation)
                    <div class="rounded-2xl border border-brand-200 bg-brand-50/60 p-4">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Estimasi Pendapatan &amp; Potongan (Simulasi)</h3>
                                <p class="text-xs text-slate-500">Berdasarkan jabatan, golongan, dan aturan global.</p>
                            </div>
                            <p class="text-base font-bold text-brand-700 tabular-nums">
                                Bruto ± Rp {{ number_format($estimation['gross_estimate'], 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div class="space-y-2 text-xs">
                                <p class="font-semibold text-slate-700">Gaji Pokok: <span class="text-slate-900">{{ $estimation['base_label'] }}</span></p>
                                <div>
                                    <p class="font-semibold text-slate-700">Tunjangan Jabatan:</p>
                                    @forelse ($estimation['position_benefits'] as $item)
                                        <p class="text-slate-600">• {{ $item['name'] }}: Rp {{ number_format($item['amount'], 0, ',', '.') }}</p>
                                    @empty
                                        <p class="text-slate-400">Tidak ada tunjangan jabatan khusus.</p>
                                    @endforelse
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-700">Tunjangan Golongan:</p>
                                    @forelse ($estimation['grade_benefits'] as $item)
                                        <p class="text-slate-600">• {{ $item['name'] }}: Rp {{ number_format($item['amount'], 0, ',', '.') }}</p>
                                    @empty
                                        <p class="text-slate-400">Tidak ada tunjangan golongan khusus.</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="space-y-2 text-xs">
                                <p class="text-slate-600"><strong>Tunjangan Global (otomatis):</strong> Keluarga (10%), BPJS Kes (4%), JHT (3,7%), Beras, Air.</p>
                                <div>
                                    <p class="font-semibold text-slate-700">Potongan Jabatan (Mandatori):</p>
                                    @forelse ($estimation['position_cuts'] as $item)
                                        <p class="text-slate-600">• {{ $item['name'] }}: Rp {{ number_format($item['amount'], 0, ',', '.') }}</p>
                                    @empty
                                        <p class="text-slate-400">Tidak ada potongan jabatan khusus.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Tab 5: Tanggal & Lainnya --}}
            <div @class(['grid gap-4 md:grid-cols-2', 'hidden' => $tab !== 'dates'])>
                <div>
                    <label class="panel-label" for="emp-entry-date">Tanggal Masuk <span class="text-rose-500">*</span></label>
                    <input id="emp-entry-date" type="date" wire:model="form.entry_date" class="panel-input">
                    @error('form.entry_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-leave-balance">Saldo Cuti (Hari/Tahun)</label>
                    <input id="emp-leave-balance" type="number" min="0" max="60" wire:model="form.leave_balance" class="panel-input">
                    @error('form.leave_balance') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-probation">Tanggal Calon Pegawai (CP)</label>
                    <input id="emp-probation" type="date" wire:model="form.probation_appointment_date" class="panel-input">
                    @error('form.probation_appointment_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-permanent">Tanggal Pengangkatan Tetap</label>
                    <input id="emp-permanent" type="date" wire:model="form.permanent_appointment_date" class="panel-input">
                    @error('form.permanent_appointment_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-agr-start">Mulai Kontrak</label>
                    <input id="emp-agr-start" type="date" wire:model="form.agreement_date_start" class="panel-input">
                    @error('form.agreement_date_start') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-agr-end">Akhir Kontrak</label>
                    <input id="emp-agr-end" type="date" wire:model="form.agreement_date_end" class="panel-input">
                    @error('form.agreement_date_end') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-grade-start">Mulai Golongan</label>
                    <input id="emp-grade-start" type="date" wire:model="form.grade_date_start" class="panel-input">
                    @error('form.grade_date_start') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-grade-end">Akhir Golongan</label>
                    <input id="emp-grade-end" type="date" wire:model="form.grade_date_end" class="panel-input">
                    @error('form.grade_date_end') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-kgb-start">Mulai Gaji Berkala (KGB)</label>
                    <input id="emp-kgb-start" type="date" wire:model="form.periodic_salary_date_start" class="panel-input">
                    @error('form.periodic_salary_date_start') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="panel-label" for="emp-kgb-end">Akhir Gaji Berkala (KGB)</label>
                    <input id="emp-kgb-end" type="date" wire:model="form.periodic_salary_date_end" class="panel-input">
                    @error('form.periodic_salary_date_end') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <a
                href="{{ $isEdit && $employee ? \App\Support\PanelContext::route('employees.show', $employee->id) : \App\Support\PanelContext::route('employees.index') }}"
                class="panel-btn-secondary"
            >
                Batal
            </a>
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pegawai' }}
            </button>
        </div>
    </form>
</div>
