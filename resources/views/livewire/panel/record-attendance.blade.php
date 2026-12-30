<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Rekam Kehadiran</h1>
            <p class="mt-1 text-sm text-slate-500">Catat masuk, pulang, dinas luar, atau lembur dengan validasi GPS dan foto selfie.</p>
        </div>
        <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="panel-btn-secondary">
            <x-panel.icon name="clock" class="h-4 w-4" />
            Riwayat Absensi Saya
        </a>
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-500">
            Akun Anda belum terhubung ke data pegawai. Hubungi bagian kepegawaian.
        </div>
    @elseif ($allowedStates === [])
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-500">
            <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                <x-panel.icon name="clock" class="h-6 w-6" />
            </span>
            <p class="font-semibold text-slate-800">Di luar jendela presensi</p>
            <p class="mt-1">Belum ada jadwal kehadiran yang bisa direkam saat ini. Coba lagi pada jam kerja atau hubungi HR.</p>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Left Column: Camera + GPS + State Form --}}
            <div class="lg:col-span-7">
                <div
                    class="panel-card p-5 sm:p-6"
                    x-data="{
                        status: 'Mengunci lokasi (0/3)…',
                        accuracy: null,
                        ok: false,
                        error: false,
                        locked: false,
                        samples: [],
                        watchId: null,
                        start() {
                            if (! navigator.geolocation) {
                                this.error = true;
                                this.status = 'Perangkat/browser tidak mendukung GPS.';
                                return;
                            }

                            this.watchId = navigator.geolocation.watchPosition(
                                (position) => {
                                    const lat = position.coords.latitude;
                                    const lng = position.coords.longitude;
                                    const acc = position.coords.accuracy;

                                    this.samples.push([lat, lng]);
                                    if (this.samples.length > 12) { this.samples.shift(); }

                                    let jitter = 1;
                                    if (this.samples.length >= 3) {
                                        let max = 0;
                                        const first = this.samples[0];
                                        for (const point of this.samples) {
                                            const d = this.distance(first, point);
                                            if (d > max) { max = d; }
                                        }
                                        jitter = Math.round(max * 100) / 100;
                                    }

                                    this.error = false;
                                    this.ok = true;
                                    this.accuracy = Math.round(acc);
                                    const count = Math.min(this.samples.length, 3);
                                    this.locked = count >= 3 && acc <= 150;
                                    this.status = this.locked
                                        ? 'Lokasi stabil (±' + this.accuracy + ' m)'
                                        : 'Mengunci lokasi (' + count + '/3) · ±' + this.accuracy + ' m';

                                    this.$wire.setLocation(lat, lng, acc, jitter, Math.floor(position.timestamp / 1000));
                                },
                                (error) => {
                                    this.ok = false;
                                    this.error = true;
                                    this.status = 'Gagal mengambil lokasi: ' + error.message;
                                },
                                { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 }
                            );
                        },
                        distance(a, b) {
                            const R = 6371000;
                            const dLat = (b[0] - a[0]) * Math.PI / 180;
                            const dLng = (b[1] - a[1]) * Math.PI / 180;
                            const lat1 = a[0] * Math.PI / 180;
                            const lat2 = b[0] * Math.PI / 180;
                            const h = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                                + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
                            return 2 * R * Math.asin(Math.sqrt(h));
                        },
                        destroy() {
                            if (this.watchId !== null && navigator.geolocation) {
                                navigator.geolocation.clearWatch(this.watchId);
                            }
                        }
                    }"
                    x-init="start()"
                >
                    {{-- GPS Status Pill --}}
                    <div
                        class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm transition"
                        x-bind:class="error
                            ? 'border-rose-200 bg-rose-50 text-rose-800'
                            : (locked
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : 'border-brand-200 bg-brand-50 text-brand-800')"
                    >
                        <x-panel.icon name="map-pin" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold tabular-nums" x-text="status">Mengunci lokasi (0/3)…</p>
                            <p class="mt-0.5 text-xs opacity-80">Tunggu 3 sampel GPS agar akurasi stabil sebelum menyimpan presensi.</p>
                        </div>
                    </div>

                    <form wire:submit="prepareSave" class="mt-5 space-y-5">
                        {{-- State Selector Pills --}}
                        <fieldset>
                            <legend class="panel-label">Status Kehadiran</legend>
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                @foreach ($allowedStates as $item)
                                    @php($isSelected = $state === $item['value'])
                                    <label
                                        @class([
                                            'flex cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-3 text-sm font-semibold transition',
                                            'border-[var(--color-brand-accent)] bg-[var(--color-brand-soft-bg)] text-[var(--color-brand-soft-text)] ring-2 ring-[var(--color-focus-ring)]' => $isSelected,
                                            'border-[var(--color-border-default)] bg-[var(--color-surface-card)] text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:bg-[var(--color-brand-soft-bg)]' => ! $isSelected,
                                        ])
                                    >
                                        <input
                                            type="radio"
                                            wire:model.live="state"
                                            value="{{ $item['value'] }}"
                                            class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500"
                                        >
                                        <span class="min-w-0 flex-1 leading-snug">{{ $item['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('state') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </fieldset>

                        {{-- Camera Viewfinder --}}
                        <div>
                            <label class="panel-label">Foto Selfie Kehadiran</label>

                            <div
                                class="rounded-2xl border border-slate-200 bg-slate-50 p-3"
                                x-data="{
                                    stream: null,
                                    ready: false,
                                    captured: false,
                                    snapshot: '',
                                    status: 'Menyiapkan kamera…',
                                    error: false,
                                    init() { this.start(); },
                                    async start() {
                                        this.error = false;
                                        this.status = 'Meminta izin kamera…';
                                        if (! navigator.mediaDevices || ! navigator.mediaDevices.getUserMedia) {
                                            this.error = true;
                                            this.status = 'Browser tidak mendukung kamera.';
                                            return;
                                        }
                                        try {
                                            this.stream = await navigator.mediaDevices.getUserMedia({
                                                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                                                audio: false
                                            });
                                            this.$refs.video.srcObject = this.stream;
                                            await this.$refs.video.play();
                                            this.ready = true;
                                            this.status = 'Posisikan wajah di dalam bingkai oval lalu ambil foto.';
                                        } catch (e) {
                                            this.error = true;
                                            this.status = 'Gagal membuka kamera: ' + e.message;
                                        }
                                    },
                                    stop() {
                                        if (this.stream) {
                                            this.stream.getTracks().forEach(t => t.stop());
                                            this.stream = null;
                                        }
                                        this.ready = false;
                                    },
                                    capture() {
                                        const video = this.$refs.video;
                                        const canvas = this.$refs.canvas;
                                        if (! video.videoWidth) {
                                            this.status = 'Kamera belum siap.';
                                            return;
                                        }
                                        const maxDim = 1080;
                                        const scale = Math.min(1, maxDim / Math.max(video.videoWidth, video.videoHeight));
                                        canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
                                        canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
                                        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

                                        const uploadBlob = (blob, isWebp) => {
                                            if (! blob) {
                                                this.status = 'Gagal mengambil foto.';
                                                return;
                                            }
                                            const ext = isWebp ? 'webp' : 'jpg';
                                            const mime = isWebp ? 'image/webp' : 'image/jpeg';
                                            const file = new File([blob], 'attendance-' + Date.now() + '.' + ext, { type: mime });
                                            this.snapshot = URL.createObjectURL(blob);
                                            this.captured = true;
                                            this.status = 'Mengunggah foto…';
                                            this.stop();
                                            this.$wire.upload('photo', file,
                                                () => { this.status = 'Foto siap disimpan.'; },
                                                () => { this.status = 'Gagal mengunggah foto.'; this.captured = false; this.start(); }
                                            );
                                        };

                                        canvas.toBlob((blob) => {
                                            if (blob && blob.type === 'image/webp') {
                                                uploadBlob(blob, true);
                                                return;
                                            }
                                            canvas.toBlob((fallback) => uploadBlob(fallback, false), 'image/jpeg', 0.82);
                                        }, 'image/webp', 0.80);
                                    },
                                    retake() {
                                        this.captured = false;
                                        this.snapshot = '';
                                        this.status = 'Menyiapkan kamera…';
                                        this.start();
                                    },
                                    reset() { this.retake(); },
                                    destroy() { this.stop(); }
                                }"
                                x-on:attendance-saved.window="reset()"
                            >
                                <div class="relative aspect-[3/4] overflow-hidden rounded-xl bg-slate-900 sm:aspect-[4/3]">
                                    <video x-ref="video" autoplay playsinline muted class="h-full w-full -scale-x-100 object-cover" x-show="! captured"></video>
                                    <img x-show="captured" x-cloak :src="snapshot" alt="Pratinjau foto kehadiran" class="h-full w-full object-cover">
                                    <canvas x-ref="canvas" class="hidden"></canvas>

                                    {{-- Oval Face Guide Overlay --}}
                                    <div x-show="ready && ! captured" x-cloak aria-hidden="true" class="pointer-events-none absolute inset-0 flex items-center justify-center p-6">
                                        <div class="h-[70%] w-[52%] rounded-full border-2 border-dashed border-white/75 shadow-[0_0_0_9999px_rgba(15,23,42,0.22)]"></div>
                                    </div>

                                    <div class="pointer-events-none absolute inset-x-3 bottom-3 rounded-xl bg-slate-900/75 px-3 py-2 text-xs font-semibold text-white backdrop-blur">
                                        <span x-text="status">Menyiapkan kamera…</span>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <button type="button" x-show="! captured && ! error" @click="capture()" :disabled="! ready" class="panel-btn-primary">
                                        <x-panel.icon name="camera" class="h-4 w-4" />
                                        Ambil Foto
                                    </button>
                                    <button type="button" x-show="captured" x-cloak @click="retake()" class="panel-btn-secondary">
                                        <x-panel.icon name="photo" class="h-4 w-4" />
                                        Ulangi Foto
                                    </button>
                                    <button type="button" x-show="error" x-cloak @click="start()" class="panel-btn-soft">
                                        <x-panel.icon name="camera" class="h-4 w-4" />
                                        Coba Lagi
                                    </button>
                                </div>

                                <div x-show="error" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                                    <p class="font-semibold">Akses kamera diperlukan</p>
                                    <p class="mt-1">Izinkan akses kamera pada ikon gembok di bilah alamat browser (Chrome/Safari), lalu ketuk <strong>Coba Lagi</strong>.</p>
                                </div>
                            </div>

                            @error('photo') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        @error('latitude') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <button type="submit" class="panel-btn-primary w-full sm:w-auto" wire:loading.attr="disabled">
                                <x-panel.icon name="check" class="h-4 w-4" />
                                <span wire:loading.remove wire:target="prepareSave,save">Simpan Kehadiran</span>
                                <span wire:loading wire:target="prepareSave,save">Menyimpan…</span>
                            </button>
                            <span class="text-xs text-slate-400" wire:loading wire:target="photo">Mengunggah foto…</span>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Right Column: Schedule & Today's Timeline --}}
            <div class="space-y-5 lg:col-span-5">
                <section class="panel-card p-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-panel.icon name="calendar" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Jadwal Hari Ini</h2>
                            <p class="text-xs text-slate-500">{{ now()->timezone('Asia/Jakarta')->translatedFormat('l, d F Y') }}</p>
                        </div>
                    </div>

                    @if ($todaySchedule)
                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Masuk</p>
                                <p class="mt-1 font-bold text-slate-900 tabular-nums">
                                    {{ substr((string) $todaySchedule->check_in_start, 0, 5) }} – {{ substr((string) $todaySchedule->check_in_end, 0, 5) }}
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jam Pulang</p>
                                <p class="mt-1 font-bold text-slate-900 tabular-nums">
                                    {{ substr((string) $todaySchedule->check_out_start, 0, 5) }} – {{ substr((string) $todaySchedule->check_out_end, 0, 5) }}
                                </p>
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-xs text-slate-500">Mengikuti jadwal aktif kantor.</p>
                    @endif
                </section>

                <section class="panel-card p-5">
                    <h2 class="text-sm font-bold text-slate-900">Timeline Presensi Hari Ini</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($todayRecords as $rec)
                            <div class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-3">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                                    <x-panel.icon name="check" class="h-3.5 w-3.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-900">{{ \App\Support\PanelFormat::attendanceState($rec->state) }}</p>
                                    <p class="text-xs text-slate-500 tabular-nums">
                                        {{ $rec->attendance_time?->format('H:i:s') }} WIB
                                        @if ($rec->officeLocation)
                                            · {{ $rec->officeLocation->name }}
                                        @endif
                                    </p>
                                </div>
                                <x-panel.status-badge type="attendance" :status="$rec->attendance_status" />
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-400">
                                Belum ada presensi tercatat hari ini.
                            </p>
                        @endforelse
                    </div>
                </section>

                <section class="panel-card p-5 text-xs text-slate-600">
                    <p class="text-sm font-bold text-slate-800">Informasi yang dicatat</p>
                    <ul class="mt-2.5 space-y-1.5">
                        <li>• Waktu server dan status kehadiran</li>
                        <li>• Koordinat, jitter, dan akurasi GPS</li>
                        <li>• Foto selfie terenkripsi di penyimpanan privat</li>
                        <li>• Jarak dari lokasi kantor terdekat</li>
                    </ul>
                </section>
            </div>
        </div>
    @endif

    {{-- Checkout Daily Report Bottom-Sheet Modal --}}
    @if ($showCheckoutReportModal)
        <div class="panel-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="checkout-report-title">
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h2 id="checkout-report-title" class="text-lg font-bold text-slate-900">Laporan Harian Sebelum Pulang</h2>
                <p class="mt-1 text-sm text-slate-500">Isi ringkasan singkat pekerjaan hari ini sebelum menyimpan absen pulang.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="checkout-report-status" class="panel-label">Status Pekerjaan</label>
                        <select id="checkout-report-status" wire:model="daily_report_status" class="panel-input">
                            <option value="completed">Selesai</option>
                            <option value="in_progress">Sedang Berjalan</option>
                            <option value="pending">Tertunda</option>
                        </select>
                        @error('daily_report_status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="checkout-report-desc" class="panel-label">Ringkasan Pekerjaan</label>
                        <textarea
                            id="checkout-report-desc"
                            wire:model="daily_report_description"
                            rows="4"
                            class="panel-input"
                            placeholder="Contoh: Verifikasi data pegawai baru dan rekap presensi mingguan…"
                        ></textarea>
                        @error('daily_report_description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="skipCheckoutReportAndSave" class="panel-btn-secondary">
                        Lewati &amp; Simpan Absen
                    </button>
                    <button type="button" wire:click="confirmCheckoutWithReport" class="panel-btn-primary" wire:loading.attr="disabled">
                        Simpan Laporan &amp; Absen
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
