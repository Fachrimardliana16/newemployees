<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Rekam Kehadiran</h1>
            <p class="mt-1 text-sm text-slate-500">Catat masuk, pulang, dinas luar, atau lembur dengan validasi GPS dan foto.</p>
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
            Belum ada jadwal kehadiran yang bisa direkam saat ini. Coba lagi pada jam kerja atau hubungi HR.
        </div>
    @else
        <div class="panel-card p-5 sm:p-6"
            x-data="{
                status: 'Mendeteksi lokasi…',
                ok: false,
                samples: [],
                start() {
                    if (! navigator.geolocation) {
                        this.status = 'Perangkat/browser tidak mendukung GPS.';
                        return;
                    }

                    navigator.geolocation.watchPosition(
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

                            this.ok = true;
                            this.status = 'Lokasi terdeteksi (±' + Math.round(acc) + ' m)';
                            this.$wire.setLocation(lat, lng, acc, jitter, Math.floor(position.timestamp / 1000));
                        },
                        (error) => {
                            this.ok = false;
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
                }
            }"
            x-init="start()"
        >
            <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                <x-panel.icon name="clock" class="mt-0.5 h-5 w-5 shrink-0 text-brand-700" />
                <div>
                    <p class="font-semibold text-slate-800" x-text="status">Mendeteksi lokasi…</p>
                    <p class="mt-0.5 text-xs text-slate-500">Tunggu 3–5 detik sampai lokasi stabil sebelum menyimpan. Izin lokasi harus diizinkan di browser.</p>
                </div>
            </div>

            <form wire:submit="save" class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="panel-label">Status Kehadiran</label>
                    @php($stateOptions = collect($allowedStates)->pluck('label', 'value')->all())
                    <x-panel.search-select
                        model="state"
                        :options="$stateOptions"
                        :selected="$state"
                        placeholder="Pilih status…"
                        empty-label="Pilih status…"
                        search-placeholder="Cari status…"
                        allow-empty
                    />
                    @error('state') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="panel-label">Foto Kehadiran</label>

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
                                    this.status = 'Kamera aktif. Arahkan wajah lalu ambil foto.';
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
                                canvas.width = video.videoWidth;
                                canvas.height = video.videoHeight;
                                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                                canvas.toBlob((blob) => {
                                    if (! blob) {
                                        this.status = 'Gagal mengambil foto.';
                                        return;
                                    }
                                    const file = new File([blob], 'attendance-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                                    this.snapshot = URL.createObjectURL(blob);
                                    this.captured = true;
                                    this.status = 'Mengunggah foto…';
                                    this.stop();
                                    this.$wire.upload('photo', file,
                                        () => { this.status = 'Foto siap disimpan.'; },
                                        () => { this.status = 'Gagal mengunggah foto.'; this.captured = false; this.start(); }
                                    );
                                }, 'image/jpeg', 0.85);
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
                        <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-900">
                            <video x-ref="video" autoplay playsinline muted class="h-full w-full object-cover -scale-x-100" x-show="! captured"></video>
                            <img x-show="captured" :src="snapshot" alt="Foto kehadiran" class="h-full w-full object-cover">
                            <canvas x-ref="canvas" class="hidden"></canvas>

                            <div class="pointer-events-none absolute inset-x-3 bottom-3 rounded-xl bg-slate-900/70 px-3 py-2 text-xs font-semibold text-white backdrop-blur" x-show="! captured">
                                <span x-text="status">Menyiapkan kamera…</span>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" x-show="! captured" @click="capture()" :disabled="! ready" class="panel-btn-primary disabled:opacity-50">
                                <x-panel.icon name="camera" class="h-4 w-4" />
                                Ambil Foto
                            </button>
                            <button type="button" x-show="captured" @click="retake()" class="panel-btn-secondary">
                                <x-panel.icon name="photo" class="h-4 w-4" />
                                Ulangi
                            </button>

                            <p x-show="error" class="text-xs font-semibold text-rose-600">
                                Kamera wajib aktif. Perbaiki izin kamera lalu coba lagi.
                            </p>
                        </div>

                        <p class="mt-2 text-xs text-slate-400">Kamera aktif langsung dari browser. Izinkan akses kamera saat diminta.</p>
                    </div>

                    @error('photo') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                @error('latitude') <p class="text-sm text-rose-600 sm:col-span-2">{{ $message }}</p> @enderror

                <div class="sm:col-span-2">
                    <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">
                        Simpan Kehadiran
                    </button>
                    <span class="ml-3 text-xs text-slate-400" wire:loading>Mengunggah…</span>
                </div>
            </form>
        </div>

        <div class="panel-card p-5 text-sm text-slate-600">
            <p class="font-semibold text-slate-800">Informasi yang dicatat</p>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                <li>• Waktu dan status kehadiran</li>
                <li>• Koordinat dan akurasi GPS</li>
                <li>• Foto selfie</li>
                <li>• Jarak dari lokasi kantor terdekat</li>
            </ul>
        </div>
    @endif
</div>
