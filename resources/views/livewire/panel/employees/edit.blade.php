<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
                <x-panel.icon name="arrow-left" class="h-5 w-5" />
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ubah Pegawai</h1>
                <p class="text-sm text-slate-500">{{ $employee->name }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" class="panel-btn-secondary">Batal</a>
            <button type="button" wire:click="save" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Perubahan</span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </button>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="panel-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Data Personal</h2>
            <p class="mt-1 text-xs text-slate-500">Data dasar pribadi pegawai.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="panel-label">Foto Pegawai</label>
                    <div class="flex items-center gap-3">
                        @if ($photo && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200">
                        @elseif ($employee->image)
                            <img src="{{ \App\Support\PanelContext::route('employees.photo', $employee->id) }}" alt="{{ $employee->name }}" class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200">
                        @else
                            <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100 text-lg font-bold text-slate-400">
                                {{ \App\Support\PanelFormat::initial($employee->name) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="panel-input">
                            <p class="mt-1 text-xs text-slate-400">JPG/PNG/WebP, maks. 15 MB.</p>
                            @error('photo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <label class="panel-label">Nama Lengkap</label>
                    <input type="text" wire:model="form.name" class="panel-input">
                    @error('form.name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">NIPPAM</label>
                    <input type="text" wire:model="form.nippam" class="panel-input">
                    @error('form.nippam') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">PIN Absensi</label>
                    <input type="text" wire:model="form.pin" class="panel-input">
                    @error('form.pin') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Jenis Kelamin</label>
                    <select wire:model="form.gender" class="panel-input">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="male">Laki-laki</option>
                        <option value="female">Perempuan</option>
                    </select>
                    @error('form.gender') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Tanggal Lahir</label>
                    <input type="date" wire:model="form.date_birth" class="panel-input">
                    @error('form.date_birth') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Tempat Lahir</label>
                    <input type="text" wire:model="form.place_birth" class="panel-input">
                    @error('form.place_birth') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Status Perkawinan</label>
                    <select wire:model="form.marital_status" class="panel-input">
                        <option value="">Pilih status</option>
                        <option value="single">Belum Menikah</option>
                        <option value="married">Menikah</option>
                        <option value="divorced">Cerai</option>
                        <option value="widowed">Janda/Duda</option>
                    </select>
                    @error('form.marital_status') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Agama</label>
                    <input type="text" wire:model="form.religion" class="panel-input">
                </div>
            </div>
        </div>

        <div class="panel-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Kontak & Identitas</h2>
            <p class="mt-1 text-xs text-slate-500">Alamat, kontak, dan dokumen identitas.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="panel-label">Alamat Lengkap</label>
                    <textarea wire:model="form.address" rows="2" class="panel-input"></textarea>
                </div>
                <div>
                    <label class="panel-label">No. Telepon</label>
                    <input type="text" wire:model="form.phone_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Email Pribadi</label>
                    <input type="email" wire:model="form.email" class="panel-input">
                    @error('form.email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Email Kantor</label>
                    <input type="email" wire:model="form.office_email" class="panel-input">
                    @error('form.office_email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">NIK (KTP)</label>
                    <input type="text" wire:model="form.id_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Nomor Kartu Keluarga</label>
                    <input type="text" wire:model="form.familycard_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Username</label>
                    <input type="text" wire:model="form.username" class="panel-input">
                    @error('form.username') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="panel-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Keuangan & Asuransi</h2>
            <p class="mt-1 text-xs text-slate-500">Rekening bank, BPJS, DPLK, dan Dapenma.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label class="panel-label">Nomor Rekening Bank</label>
                    <input type="text" wire:model="form.bank_account_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Nomor BPJS Ketenagakerjaan</label>
                    <input type="text" wire:model="form.bpjs_tk_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Status BPJS Ketenagakerjaan</label>
                    <select wire:model="form.bpjs_tk_status" class="panel-input">
                        <option value="">Pilih status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Non-Aktif">Non-Aktif</option>
                    </select>
                </div>
                <div>
                    <label class="panel-label">Nomor BPJS Kesehatan</label>
                    <input type="text" wire:model="form.bpjs_kes_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Status BPJS Kesehatan</label>
                    <select wire:model="form.bpjs_kes_status" class="panel-input">
                        <option value="">Pilih status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Non-Aktif">Non-Aktif</option>
                    </select>
                </div>
                <div>
                    <label class="panel-label">Kelas BPJS Kesehatan</label>
                    <select wire:model="form.bpjs_kes_class" class="panel-input">
                        <option value="">Pilih kelas</option>
                        <option value="Kelas 1">Kelas 1</option>
                        <option value="Kelas 2">Kelas 2</option>
                        <option value="Kelas 3">Kelas 3</option>
                    </select>
                </div>
                <div>
                    <label class="panel-label">Rekening DPLK Pribadi</label>
                    <input type="text" wire:model="form.rek_dplk_pribadi" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Rekening DPLK Bersama</label>
                    <input type="text" wire:model="form.rek_dplk_bersama" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Nomor Dapenma</label>
                    <input type="text" wire:model="form.dapenma_number" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">PHDP Dapenma</label>
                    <input type="number" min="0" step="1000" wire:model="form.dapenma_phdp" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Status Dapenma</label>
                    <select wire:model="form.dapenma_status" class="panel-input">
                        <option value="">Pilih status</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Non-Aktif">Non-Aktif</option>
                    </select>
                </div>
                <div>
                    <label class="panel-label">Nomor NPWP</label>
                    <input type="text" wire:model="form.npwp_number" class="panel-input">
                </div>
            </div>
        </div>

        <div class="panel-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Kepegawaian</h2>
            <p class="mt-1 text-xs text-slate-500">Unit kerja, jabatan, golongan, dan status kepegawaian.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="panel-label">Tipe Unit Kerja</label>
                    <div class="flex flex-wrap gap-4">
                        @foreach (['bagian' => 'Bagian (Pusat)', 'cabang' => 'Cabang (Wilayah)', 'unit' => 'Unit (Wilayah)'] as $value => $label)
                            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                <input type="radio" wire:model.live="form.work_unit_type" value="{{ $value }}" class="h-4 w-4 border-slate-300 text-brand-700">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('form.work_unit_type') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                @if ($form['work_unit_type'] === 'bagian')
                    <div>
                        <label class="panel-label">Bagian</label>
                        <select wire:model.live="form.bagian_id" class="panel-input">
                            <option value="">Pilih bagian</option>
                            @foreach ($departments->where('type', 'Bagian') as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                        @error('form.bagian_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @elseif ($form['work_unit_type'] === 'cabang')
                    <div>
                        <label class="panel-label">Cabang</label>
                        <select wire:model.live="form.cabang_id" class="panel-input">
                            <option value="">Pilih cabang</option>
                            @foreach ($departments->where('type', 'Cabang') as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                        @error('form.cabang_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div>
                        <label class="panel-label">Unit</label>
                        <select wire:model.live="form.unit_id" class="panel-input">
                            <option value="">Pilih unit</option>
                            @foreach ($departments->where('type', 'Unit') as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                        @error('form.unit_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="panel-label">Sub Bagian</label>
                    <select wire:model="form.sub_department_id" class="panel-input">
                        <option value="">Pilih sub bagian</option>
                        @foreach ($subDepartments->where('departments_id', (int) $form['departments_id']) as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="panel-label">Jabatan</label>
                    <select wire:model="form.employee_position_id" class="panel-input">
                        <option value="">Pilih jabatan</option>
                        @foreach ($positions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('form.employee_position_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Golongan</label>
                    <select wire:model="form.basic_salary_id" class="panel-input">
                        <option value="">Pilih golongan</option>
                        @foreach ($grades as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('form.basic_salary_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Masa Kerja Golongan (MKG)</label>
                    <select wire:model="form.employee_service_grade_id" class="panel-input">
                        <option value="">Pilih MKG</option>
                        @foreach ($serviceGrades as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('form.employee_service_grade_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Tingkat Pendidikan</label>
                    <select wire:model="form.employee_education_id" class="panel-input">
                        <option value="">Pilih pendidikan</option>
                        @foreach ($educations as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="panel-label">Status Kepegawaian</label>
                    <select wire:model="form.employment_status_id" class="panel-input">
                        <option value="">Pilih status</option>
                        @foreach ($statuses as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('form.employment_status_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Jenis Kontrak</label>
                    <select wire:model="form.master_employee_agreement_id" class="panel-input">
                        <option value="">Pilih kontrak</option>
                        @foreach ($agreements as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="panel-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Tanggal & Lainnya</h2>
            <p class="mt-1 text-xs text-slate-500">Tanggal penting dan saldo cuti.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label class="panel-label">Tanggal Masuk</label>
                    <input type="date" wire:model="form.entry_date" class="panel-input">
                    @error('form.entry_date') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Tanggal Calon Pegawai</label>
                    <input type="date" wire:model="form.probation_appointment_date" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Tanggal Pengangkatan Tetap</label>
                    <input type="date" wire:model="form.permanent_appointment_date" class="panel-input">
                </div>
                <div>
                    <label class="panel-label">Saldo Cuti (hari)</label>
                    <input type="number" min="0" wire:model="form.leave_balance" class="panel-input">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ \App\Support\PanelContext::route('employees.show', $employee->id) }}" class="panel-btn-secondary">Batal</a>
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Perubahan</span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
