<x-app-layout>
    @section('title', 'PSB Online')

    @php
        $publicUrl = route('publik.psb');
        $waText = rawurlencode("Assalamu'alaikum Wr. Wb.\n\nPendaftaran Calon Santri Baru (PSB Online) Pondok Pesantren Al Falah Putak dapat diisi melalui tautan resmi berikut:\n{$publicUrl}\n\nTerima kasih.");

        $initialTab = $tab;
        if ($errors->hasAny(['nama_periode', 'tanggal_buka', 'tanggal_tutup', 'kuota', 'keterangan'])) {
            $initialTab = 'periode';
        } elseif ($errors->hasAny(['aksi', 'catatan_verifikasi'])) {
            $initialTab = 'verifikasi';
        }

        $formatDokumen = function (\App\Models\PsbPendaftaran $pendaftar, string $jenis, string $label, ?string $path): array {
            $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
            $isPdf = $ext === 'pdf';
            $sizeLabel = '-';

            if ($path) {
                try {
                    if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                        $bytes = \Illuminate\Support\Facades\Storage::disk('local')->size($path);
                        $sizeLabel = $bytes >= 1048576
                            ? number_format($bytes / 1048576, 2) . ' MB'
                            : max(1, (int) round($bytes / 1024)) . ' KB';
                    }
                } catch (\Throwable $e) {
                    $sizeLabel = '-';
                }
            }

            return [
                'key' => $jenis,
                'label' => $label,
                'url' => route('admin.psb.pendaftar.dokumen', [$pendaftar, $jenis]),
                'download_url' => route('admin.psb.pendaftar.dokumen', [$pendaftar, $jenis, 'download' => 1]),
                'is_pdf' => $isPdf,
                'ext_label' => $ext ? strtoupper($ext) : 'BERKAS',
                'size_label' => $sizeLabel,
            ];
        };

        $buildPayload = function (\App\Models\PsbPendaftaran $pendaftar) use ($formatDokumen): array {
            $digits = preg_replace('/[^0-9]/', '', (string) $pendaftar->no_hp_ortu);
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }

            return [
                'id' => $pendaftar->id,
                'kode_pendaftaran' => $pendaftar->kode_pendaftaran,
                'periode_nama' => $pendaftar->periode?->nama_periode ?? '-',
                'waktu_daftar' => $pendaftar->created_at ? $pendaftar->created_at->format('d-m-Y H:i') : '-',
                'jenjang' => $pendaftar->jenjang,
                'jenis_kelamin' => $pendaftar->jenis_kelamin,
                'nama_lengkap' => $pendaftar->nama_lengkap,
                'nik' => $pendaftar->nik,
                'tempat_lahir' => $pendaftar->tempat_lahir,
                'tanggal_lahir_formatted' => $pendaftar->tanggal_lahir_formatted,
                'alamat' => $pendaftar->alamat,
                'nama_ayah' => $pendaftar->nama_ayah,
                'pekerjaan_ayah' => $pendaftar->pekerjaan_ayah,
                'nama_ibu' => $pendaftar->nama_ibu,
                'pekerjaan_ibu' => $pendaftar->pekerjaan_ibu,
                'no_hp_ortu' => $pendaftar->no_hp_ortu,
                'wa_url' => $digits !== '' ? 'https://wa.me/' . $digits : null,
                'alamat_orang_tua' => $pendaftar->alamat_orang_tua,
                'status' => $pendaftar->status,
                'status_label' => $pendaftar->statusLabel(),
                'status_badge_class' => $pendaftar->statusBadgeClass(),
                'catatan_verifikasi' => $pendaftar->catatan_verifikasi,
                'verifikator_nama' => $pendaftar->verifikator?->name ?? '-',
                'diverifikasi_at_formatted' => $pendaftar->diverifikasi_at ? $pendaftar->diverifikasi_at->format('d-m-Y H:i') : null,
                'verifikasi_url' => route('admin.psb.pendaftar.verifikasi', $pendaftar),
                'dokumen' => [
                    $formatDokumen($pendaftar, 'nik_kk', 'KK / KIA / KTP (NIK)', $pendaftar->file_nik_kk),
                    $formatDokumen($pendaftar, 'akta_kelahiran', 'Akta Kelahiran', $pendaftar->file_akta_kelahiran),
                    $formatDokumen($pendaftar, 'identitas_ortu', 'Kartu Identitas Ortu', $pendaftar->file_identitas_ortu),
                ],
            ];
        };
        $cetakCalonQuery = $tab === 'calon_santri'
            ? array_filter([
                'q' => request('q'),
                'status' => request('status'),
                'jenjang' => request('jenjang'),
                'jenis_kelamin' => request('jenis_kelamin'),
                'psb_periode_id' => request('psb_periode_id'),
            ], fn ($v) => $v !== null && $v !== '')
            : [];
    @endphp

    <div class="max-w-7xl mx-auto space-y-6"
         x-data="{
            tab: @js($initialTab),
            shareOpen: false,
            copied: false,
            publicUrl: @js($publicUrl),
            copyLink() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(this.publicUrl);
                } else {
                    const el = this.$refs.urlInput;
                    if (el) {
                        el.select();
                        document.execCommand('copy');
                    }
                }
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },

            // Modal Tambah/Edit Periode
            periodeModalOpen: false,
            periodeEditMode: false,
            periodeAction: @js(route('admin.psb.periode.store')),
            periodeForm: {
                nama_periode: '',
                tanggal_buka: '',
                tanggal_tutup: '',
                kuota: '',
                keterangan: '',
                is_aktif: true
            },
            openTambahPeriode() {
                this.periodeEditMode = false;
                this.periodeAction = @js(route('admin.psb.periode.store'));
                this.periodeForm = {
                    nama_periode: '',
                    tanggal_buka: '',
                    tanggal_tutup: '',
                    kuota: '',
                    keterangan: '',
                    is_aktif: true
                };
                this.periodeModalOpen = true;
            },
            openEditPeriode(p) {
                this.periodeEditMode = true;
                this.periodeAction = p.update_url;
                this.periodeForm = {
                    nama_periode: p.nama_periode || '',
                    tanggal_buka: p.tanggal_buka || '',
                    tanggal_tutup: p.tanggal_tutup || '',
                    kuota: p.kuota !== null && p.kuota !== undefined ? String(p.kuota) : '',
                    keterangan: p.keterangan || '',
                    is_aktif: Boolean(p.is_aktif)
                };
                this.periodeModalOpen = true;
            },

            // Modal Konfirmasi Hapus Periode
            deletePeriodeOpen: false,
            deletePeriodeName: '',
            deletePeriodeUrl: '',
            openHapusPeriode(nama, url) {
                this.deletePeriodeName = nama;
                this.deletePeriodeUrl = url;
                this.deletePeriodeOpen = true;
            },

            // Modal Tinjau & Verifikasi / Detail Read-Only Calon Santri
            detailModalOpen: false,
            detailReadOnly: false,
            activeItem: null,
            catatanVerifikasi: '',
            aksiVerifikasi: 'terima',
            catatanError: '',
            submittingVerifikasi: false,
            closeDetailModal() {
                if (this.lightboxOpen) return;
                this.detailModalOpen = false;
            },
            openVerifikasiModal(item, readOnly = false) {
                this.activeItem = item;
                this.detailReadOnly = readOnly;
                this.catatanVerifikasi = item.catatan_verifikasi || '';
                this.catatanError = '';
                this.submittingVerifikasi = false;
                this.detailModalOpen = true;
            },
            submitVerifikasi(aksi) {
                this.catatanError = '';
                if (aksi === 'tolak' && this.catatanVerifikasi.trim() === '') {
                    this.catatanError = 'Catatan alasan penolakan wajib diisi saat menolak pendaftaran.';
                    return;
                }
                this.aksiVerifikasi = aksi;
                this.submittingVerifikasi = true;
                this.$nextTick(() => {
                    this.$refs.verifikasiForm.submit();
                });
            },

            // Lightbox Pratinjau Penuh Dokumen Gambar & PDF
            lightboxOpen: false,
            lightboxDoc: null,
            lightboxZoom: 1,
            lightboxImgError: false,
            openLightbox(doc) {
                if (!doc || !doc.url) return;
                this.lightboxDoc = doc;
                this.lightboxZoom = 1;
                this.lightboxImgError = false;
                this.lightboxOpen = true;
            },
            closeLightbox() {
                this.lightboxOpen = false;
                this.lightboxDoc = null;
                this.lightboxZoom = 1;
                this.lightboxImgError = false;
            },
            handleEscape() {
                if (this.lightboxOpen) {
                    this.closeLightbox();
                } else if (this.detailModalOpen) {
                    this.closeDetailModal();
                } else if (this.periodeModalOpen) {
                    this.periodeModalOpen = false;
                } else if (this.deletePeriodeOpen) {
                    this.deletePeriodeOpen = false;
                }
            }
         }"
         @keydown.escape.window="handleEscape()">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
            <span>Kesantrian</span>
            <span>/</span>
            <span class="text-[#157347] font-semibold">PSB Online</span>
        </nav>

        <!-- Header & Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Penerimaan Calon Santri Baru (PSB Online)</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola periode pendaftaran, verifikasi berkas pendaftar masuk, dan arsip calon santri diterima.</p>
            </div>

            <!-- Tombol Bagikan Link Pendaftaran + Popover -->
            <div class="relative self-start sm:self-auto" @click.outside="shareOpen = false">
                <button type="button" @click="shareOpen = !shareOpen"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                    </svg>
                    <span>Bagikan Link Pendaftaran</span>
                </button>

                <div x-show="shareOpen" x-cloak
                     class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl border border-slate-200 p-4 z-30 space-y-3"
                     style="box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12); border-top: 3px solid #157347;">
                    <div>
                        <div class="text-xs font-bold text-slate-800">Tautan Formulir PSB Online</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bagikan link ini kepada wali atau calon santri baru untuk mengisi pendaftaran secara daring.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" x-ref="urlInput" readonly value="{{ $publicUrl }}"
                               class="flex-1 text-xs font-mono rounded-lg border-slate-200 bg-slate-50 text-slate-700 focus:border-[#157347] focus:ring-[#157347]">
                        <button type="button" @click="copyLink()"
                                class="px-3 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-lg transition shrink-0 cursor-pointer">
                            <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                        </button>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <a href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener noreferrer"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-[#157347] border border-emerald-200 font-semibold text-xs rounded-lg transition">
                            <span>Bagikan via WhatsApp</span>
                        </a>
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg transition">
                            <span>Buka Form</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                <div class="font-bold">Terdapat kesalahan pada data yang dikirim:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Navigasi 3 Tab Seragam Pengaturan -->
        <div class="bg-white rounded-xl border border-slate-100 p-1.5 flex flex-wrap gap-1.5" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <a href="{{ route('admin.psb.index', ['tab' => 'periode']) }}"
               class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition {{ $initialTab === 'periode' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>Periode</span>
            </a>

            <a href="{{ route('admin.psb.index', ['tab' => 'verifikasi']) }}"
               class="flex-1 min-w-[180px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition {{ $initialTab === 'verifikasi' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Verifikasi Pendaftaran</span>
                @if($totalMenunggu > 0)
                    <span class="{{ $initialTab === 'verifikasi' ? 'bg-amber-300 text-emerald-950' : 'bg-amber-100 text-amber-800' }} px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $totalMenunggu }}</span>
                @endif
            </a>

            <a href="{{ route('admin.psb.index', ['tab' => 'calon_santri']) }}"
               class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition {{ $initialTab === 'calon_santri' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Calon Santri</span>
            </a>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 1: PERIODE                                                 -->
        <!-- ============================================================== -->
        <div x-show="tab === 'periode'" x-cloak class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-100 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Daftar Periode Pendaftaran PSB</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Hanya satu periode yang dapat diaktifkan secara bersamaan. Formulir publik hanya terbuka saat ada periode aktif dan dalam rentang tanggal buka-tutup.</p>
                </div>
                <button type="button" @click="openTambahPeriode()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl shadow-sm transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Periode</span>
                </button>
            </div>

            <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                @if($periodes->isEmpty())
                    <div class="p-10 text-center space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Belum ada periode pendaftaran PSB</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">Tambahkan periode PSB pertama untuk mulai membuka pendaftaran calon santri baru secara daring.</p>
                        <button type="button" @click="openTambahPeriode()"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                            <span>Tambah Periode</span>
                        </button>
                    </div>
                @else
                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/80 text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Nama Periode</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Jadwal Buka &ndash; Tutup</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Kuota &amp; Pendaftar</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right font-bold uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($periodes as $p)
                                    @php
                                        $terpakai = $p->menunggu_count + $p->diterima_count;
                                        $totalSemuaPendaftar = $terpakai + $p->ditolak_count;
                                        $sedangBukaPeriode = $p->isSedangBuka();
                                        $periodePayload = [
                                            'id' => $p->id,
                                            'nama_periode' => $p->nama_periode,
                                            'tanggal_buka' => $p->tanggal_buka?->format('Y-m-d'),
                                            'tanggal_tutup' => $p->tanggal_tutup?->format('Y-m-d'),
                                            'kuota' => $p->kuota,
                                            'keterangan' => $p->keterangan,
                                            'is_aktif' => $p->is_aktif,
                                            'update_url' => route('admin.psb.periode.update', $p),
                                        ];
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-slate-800">{{ $p->nama_periode }}</div>
                                            @if($p->keterangan)
                                                <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $p->keterangan }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap tabular-nums">
                                            <div class="font-semibold text-slate-800">
                                                {{ $p->tanggal_buka?->format('d-m-Y') ?? '-' }} s.d. {{ $p->tanggal_tutup?->format('d-m-Y') ?? '-' }}
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                @if($sedangBukaPeriode)
                                                    <span class="text-[#157347] font-semibold">Sedang menerima pendaftaran</span>
                                                @elseif($p->is_aktif && $p->tanggal_buka && now()->startOfDay()->lt($p->tanggal_buka->copy()->startOfDay()))
                                                    Menunggu jadwal buka
                                                @elseif($p->is_aktif && $p->tanggal_tutup && now()->startOfDay()->gt($p->tanggal_tutup->copy()->startOfDay()))
                                                    Masa pendaftaran berakhir
                                                @elseif($p->is_aktif && $p->kuota !== null && $terpakai >= $p->kuota)
                                                    Kuota sudah penuh
                                                @else
                                                    Formulir ditutup
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap tabular-nums">
                                            <div class="font-semibold text-slate-800">
                                                @if($p->kuota !== null)
                                                    {{ $terpakai }} / {{ $p->kuota }} Kuota
                                                @else
                                                    {{ $terpakai }} Pendaftar (Tanpa Batas)
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                Menunggu: {{ $p->menunggu_count }} &bull; Diterima: {{ $p->diterima_count }} &bull; Ditolak: {{ $p->ditolak_count }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            @if($p->is_aktif)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <form action="{{ route('admin.psb.periode.toggle', $p) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="tab" value="periode">
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg font-semibold transition cursor-pointer {{ $p->is_aktif ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' : 'bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] border border-emerald-200' }}">
                                                        {{ $p->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <button type="button" @click='openEditPeriode(@json($periodePayload))'
                                                        class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg transition cursor-pointer">
                                                    Edit
                                                </button>

                                                <button type="button"
                                                        @click="openHapusPeriode(@js($p->nama_periode), @js(route('admin.psb.periode.destroy', $p)))"
                                                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg transition cursor-pointer">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="md:hidden divide-y divide-slate-100">
                        @foreach($periodes as $p)
                            @php
                                $terpakai = $p->menunggu_count + $p->diterima_count;
                                $periodePayload = [
                                    'id' => $p->id,
                                    'nama_periode' => $p->nama_periode,
                                    'tanggal_buka' => $p->tanggal_buka?->format('Y-m-d'),
                                    'tanggal_tutup' => $p->tanggal_tutup?->format('Y-m-d'),
                                    'kuota' => $p->kuota,
                                    'keterangan' => $p->keterangan,
                                    'is_aktif' => $p->is_aktif,
                                    'update_url' => route('admin.psb.periode.update', $p),
                                ];
                            @endphp
                            <div class="p-4 space-y-3" data-item-card>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">{{ $p->nama_periode }}</div>
                                        <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
                                            {{ $p->tanggal_buka?->format('d-m-Y') ?? '-' }} s.d. {{ $p->tanggal_tutup?->format('d-m-Y') ?? '-' }}
                                        </div>
                                    </div>
                                    @if($p->is_aktif)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200 shrink-0">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 p-2.5 rounded-lg tabular-nums">
                                    <div><span class="text-slate-400">Kuota:</span> <span class="font-semibold text-slate-700">{{ $p->kuota !== null ? "{$terpakai}/{$p->kuota}" : 'Tanpa Batas' }}</span></div>
                                    <div><span class="text-slate-400">Menunggu:</span> <span class="font-semibold text-amber-700">{{ $p->menunggu_count }}</span></div>
                                    <div><span class="text-slate-400">Diterima:</span> <span class="font-semibold text-emerald-700">{{ $p->diterima_count }}</span></div>
                                    <div><span class="text-slate-400">Ditolak:</span> <span class="font-semibold text-rose-700">{{ $p->ditolak_count }}</span></div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('admin.psb.periode.toggle', $p) }}" method="POST" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="tab" value="periode">
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-lg font-semibold text-xs transition cursor-pointer {{ $p->is_aktif ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' : 'bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] border border-emerald-200' }}">
                                            {{ $p->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button type="button" @click='openEditPeriode(@json($periodePayload))'
                                            class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button"
                                            @click="openHapusPeriode(@js($p->nama_periode), @js(route('admin.psb.periode.destroy', $p)))"
                                            class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs rounded-lg transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 2: VERIFIKASI PENDAFTARAN                                  -->
        <!-- ============================================================== -->
        <div x-show="tab === 'verifikasi'" x-cloak class="space-y-4">
            <!-- 3 Kartu KPI Tipis -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-100 p-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="text-xs font-semibold text-slate-500">Periode Aktif</div>
                    <div class="text-lg sm:text-xl font-extrabold text-slate-900 mt-1 truncate">
                        {{ $periodeAktif ? $periodeAktif->nama_periode : 'Tidak Ada Periode Aktif' }}
                    </div>
                    <div class="text-[11px] font-semibold text-[#157347] mt-1 tabular-nums">
                        @if($periodeAktif)
                            Buka hingga {{ $periodeAktif->tanggal_tutup?->format('d-m-Y') }}
                        @else
                            Aktifkan periode di tab Periode
                        @endif
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-100 p-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="text-xs font-semibold text-slate-500">Menunggu Verifikasi</div>
                    <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">{{ $totalMenunggu }}</div>
                    <div class="text-[11px] font-semibold text-[#157347] mt-1">Perlu pemeriksaan berkas</div>
                </div>

                <div class="bg-white rounded-xl border border-slate-100 p-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="text-xs font-semibold text-slate-500">Calon Santri Diterima</div>
                    <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">{{ $totalDiterima }}</div>
                    <div class="text-[11px] font-semibold text-[#157347] mt-1">Terpisah dari Data Santri</div>
                </div>
            </div>

            <!-- Bar Pencarian & Filter Verifikasi + Tabel Antrean -->
            <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="p-4 border-b border-slate-100">
                    <form action="{{ route('admin.psb.index') }}" method="GET" class="flex flex-col lg:flex-row gap-3">
                        <input type="hidden" name="tab" value="verifikasi">
                        <div class="flex-1">
                            <input type="text" name="q" value="{{ $tab === 'verifikasi' ? request('q') : '' }}"
                                   placeholder="Cari nama calon santri, NIK, atau kode PSB..."
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2.5">
                            <select name="jenjang"
                                    class="text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="">Semua Jenjang</option>
                                @foreach($jenjangOptions as $j)
                                    <option value="{{ $j }}" {{ $tab === 'verifikasi' && request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                                @endforeach
                            </select>

                            <select name="psb_periode_id"
                                    class="text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="">Semua Periode</option>
                                @foreach($periodes as $p)
                                    <option value="{{ $p->id }}" {{ $tab === 'verifikasi' && (string) request('psb_periode_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->nama_periode }}</option>
                                @endforeach
                            </select>

                            <div class="flex items-center gap-2">
                                <button type="submit"
                                        class="px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                                    Cari
                                </button>
                                @if($tab === 'verifikasi' && (request()->filled('q') || request()->filled('jenjang') || request()->filled('psb_periode_id')))
                                    <a href="{{ route('admin.psb.index', ['tab' => 'verifikasi']) }}"
                                       class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                @if($antreanVerifikasi->isEmpty())
                    <div class="p-10 text-center space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Tidak ada antrean pendaftar yang menunggu verifikasi</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">Semua pendaftaran masuk telah selesai diverifikasi atau belum ada pendaftar baru sesuai filter yang dipilih.</p>
                    </div>
                @else
                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/80 text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Kode &amp; Tanggal</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Calon Santri</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Jenjang &amp; JK</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Orang Tua &amp; WA</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right font-bold uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($antreanVerifikasi as $item)
                                    @php $itemPayload = $buildPayload($item); @endphp
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-4 py-3.5 whitespace-nowrap tabular-nums">
                                            <div class="font-bold text-slate-900 font-mono">{{ $item->kode_pendaftaran }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $item->created_at?->format('d-m-Y') }}</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-slate-900">{{ $item->nama_lengkap }}</div>
                                            <div class="text-[11px] text-slate-500 font-mono tabular-nums">NIK: {{ $item->nik }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-bold bg-[#eef7f2] text-[#0f5132] border border-emerald-200">{{ $item->jenjang }}</span>
                                            <div class="text-[11px] text-slate-500 mt-1">{{ $item->jenis_kelamin }}</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-slate-800">{{ $item->nama_ayah }} / {{ $item->nama_ibu }}</div>
                                            <div class="text-[11px] text-slate-500 tabular-nums">{{ $item->no_hp_ortu }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $item->statusBadgeClass() }}">
                                                Menunggu
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                            <button type="button"
                                                    @click='openVerifikasiModal(@json($itemPayload), false)'
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold rounded-lg shadow-xs transition cursor-pointer">
                                                <span>Tinjau &amp; Verifikasi</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="md:hidden divide-y divide-slate-100">
                        @foreach($antreanVerifikasi as $item)
                            @php $itemPayload = $buildPayload($item); @endphp
                            <div class="p-4 space-y-3" data-item-card>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-[11px] font-mono font-bold text-[#157347]">{{ $item->kode_pendaftaran }} &bull; {{ $item->created_at?->format('d-m-Y') }}</div>
                                        <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $item->nama_lengkap }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono tabular-nums">NIK: {{ $item->nik }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border shrink-0 {{ $item->statusBadgeClass() }}">Menunggu</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/70 p-2.5 rounded-lg">
                                    <div><span class="text-slate-400">Jenjang:</span> <span class="font-semibold text-slate-700">{{ $item->jenjang }}</span></div>
                                    <div><span class="text-slate-400">JK:</span> <span class="font-semibold text-slate-700">{{ $item->jenis_kelamin }}</span></div>
                                    <div class="col-span-2"><span class="text-slate-400">Orang Tua:</span> <span class="font-semibold text-slate-700">{{ $item->nama_ayah }} / {{ $item->nama_ibu }}</span></div>
                                    <div class="col-span-2"><span class="text-slate-400">WA Ortu:</span> <span class="font-semibold text-slate-700 tabular-nums">{{ $item->no_hp_ortu }}</span></div>
                                </div>
                                <button type="button"
                                        @click='openVerifikasiModal(@json($itemPayload), false)'
                                        class="w-full py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-lg transition cursor-pointer">
                                    Tinjau &amp; Verifikasi
                                </button>
                            </div>
                        @endforeach
                    </div>

                    @if($antreanVerifikasi->hasPages())
                        <div class="px-4 py-3 border-t border-slate-100">
                            {{ $antreanVerifikasi->appends(['tab' => 'verifikasi'])->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 3: CALON SANTRI                                            -->
        <!-- ============================================================== -->
        <div x-show="tab === 'calon_santri'" x-cloak class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <!-- Header & Filter Bar Tab Calon Santri -->
                <div class="p-4 border-b border-slate-100 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-800">Arsip Calon Santri Hasil Verifikasi</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Data calon santri PSB tersimpan terpisah dari database Data Santri aktif.</p>
                        </div>

                        <a href="{{ route('admin.psb.calon-santri.cetak', $cetakCalonQuery) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-semibold text-xs rounded-xl shadow-xs transition shrink-0 self-start sm:self-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Cetak PDF</span>
                        </a>
                    </div>

                    <form action="{{ route('admin.psb.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                        <input type="hidden" name="tab" value="calon_santri">

                        <div class="lg:col-span-4">
                            <input type="text" name="q" value="{{ $tab === 'calon_santri' ? request('q') : '' }}"
                                   placeholder="Cari nama, NIK, kode PSB, orang tua..."
                                   class="w-full text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>

                        <div class="lg:col-span-2">
                            <select name="status"
                                    class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="diterima" {{ $statusCalon === 'diterima' ? 'selected' : '' }}>Diterima</option>
                                <option value="ditolak" {{ $statusCalon === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                <option value="semua" {{ $statusCalon === 'semua' ? 'selected' : '' }}>Semua Hasil</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <select name="jenjang"
                                    class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="">Semua Jenjang</option>
                                @foreach($jenjangOptions as $j)
                                    <option value="{{ $j }}" {{ $tab === 'calon_santri' && request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <select name="jenis_kelamin"
                                    class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="">Semua JK</option>
                                @foreach($jenisKelaminOptions as $jk)
                                    <option value="{{ $jk }}" {{ $tab === 'calon_santri' && request('jenis_kelamin') === $jk ? 'selected' : '' }}>{{ $jk }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <select name="psb_periode_id"
                                    class="w-full text-xs font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                <option value="">Semua Periode</option>
                                @foreach($periodes as $p)
                                    <option value="{{ $p->id }}" {{ $tab === 'calon_santri' && (string) request('psb_periode_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->nama_periode }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-12 flex items-center justify-end gap-2">
                            <button type="submit"
                                    class="px-5 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                                Terapkan Filter
                            </button>
                            @if($tab === 'calon_santri' && (request()->filled('q') || request()->filled('jenjang') || request()->filled('jenis_kelamin') || request()->filled('psb_periode_id') || request('status') === 'ditolak' || request('status') === 'semua'))
                                <a href="{{ route('admin.psb.index', ['tab' => 'calon_santri']) }}"
                                   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                @if($calonSantris->isEmpty())
                    <div class="p-10 text-center space-y-2">
                        <h3 class="text-sm font-bold text-slate-800">Belum ada data calon santri</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">Data pendaftar yang telah diverifikasi (diterima atau ditolak) akan tampil di sini sesuai filter.</p>
                    </div>
                @else
                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/80 text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Kode &amp; Periode</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Calon Santri</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Jenjang &amp; JK</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Tempat, Tgl Lahir</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Orang Tua &amp; WA</th>
                                    <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right font-bold uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach($calonSantris as $cs)
                                    @php $csPayload = $buildPayload($cs); @endphp
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <div class="font-mono font-bold text-slate-900">{{ $cs->kode_pendaftaran }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $cs->periode?->nama_periode ?? '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-slate-900">{{ $cs->nama_lengkap }}</div>
                                            <div class="text-[11px] text-slate-500 font-mono tabular-nums">NIK: {{ $cs->nik }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-bold bg-[#eef7f2] text-[#0f5132] border border-emerald-200">{{ $cs->jenjang }}</span>
                                            <div class="text-[11px] text-slate-500 mt-1">{{ $cs->jenis_kelamin }}</div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-slate-700">
                                            {{ $cs->tempat_lahir }}, {{ $cs->tanggal_lahir_formatted }}
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-slate-800">{{ $cs->nama_ayah }} / {{ $cs->nama_ibu }}</div>
                                            <div class="text-[11px] text-slate-500 tabular-nums">{{ $cs->no_hp_ortu }}</div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $cs->statusBadgeClass() }}">
                                                {{ $cs->statusLabel() }}
                                            </span>
                                            @if($cs->diverifikasi_at)
                                                <div class="text-[10px] text-slate-400 mt-1 tabular-nums">{{ $cs->diverifikasi_at->format('d-m-Y H:i') }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                            <button type="button"
                                                    @click='openVerifikasiModal(@json($csPayload), true)'
                                                    class="inline-flex items-center px-3 py-1.5 bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] border border-emerald-200 font-semibold rounded-lg transition cursor-pointer">
                                                Lihat Berkas
                                            </button>

                                            <form action="{{ route('admin.psb.pendaftar.destroy', $cs) }}" method="POST" class="inline"
                                                  data-konfirmasi="Hapus data pendaftaran PSB atas nama {{ $cs->nama_lengkap }} ({{ $cs->kode_pendaftaran }})?"
                                                  data-judul="Hapus Data Calon Santri"
                                                  data-tombol="Ya, Hapus">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="tab" value="calon_santri">
                                                <button type="submit"
                                                        class="inline-flex items-center px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg transition cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="md:hidden divide-y divide-slate-100">
                        @foreach($calonSantris as $cs)
                            @php $csPayload = $buildPayload($cs); @endphp
                            <div class="p-4 space-y-3" data-item-card>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-[11px] font-mono font-bold text-[#157347]">{{ $cs->kode_pendaftaran }}</div>
                                        <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $cs->nama_lengkap }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono tabular-nums">NIK: {{ $cs->nik }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border shrink-0 {{ $cs->statusBadgeClass() }}">{{ $cs->statusLabel() }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/70 p-2.5 rounded-lg">
                                    <div><span class="text-slate-400">Jenjang:</span> <span class="font-semibold text-slate-700">{{ $cs->jenjang }}</span></div>
                                    <div><span class="text-slate-400">JK:</span> <span class="font-semibold text-slate-700">{{ $cs->jenis_kelamin }}</span></div>
                                    <div class="col-span-2 tabular-nums"><span class="text-slate-400">TTL:</span> <span class="font-semibold text-slate-700">{{ $cs->tempat_lahir }}, {{ $cs->tanggal_lahir_formatted }}</span></div>
                                    <div class="col-span-2"><span class="text-slate-400">Orang Tua:</span> <span class="font-semibold text-slate-700">{{ $cs->nama_ayah }} / {{ $cs->nama_ibu }} ({{ $cs->no_hp_ortu }})</span></div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            @click='openVerifikasiModal(@json($csPayload), true)'
                                            class="flex-1 py-2 bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] border border-emerald-200 font-semibold text-xs rounded-lg transition cursor-pointer">
                                        Lihat Berkas
                                    </button>
                                    <form action="{{ route('admin.psb.pendaftar.destroy', $cs) }}" method="POST"
                                          data-konfirmasi="Hapus data pendaftaran PSB atas nama {{ $cs->nama_lengkap }} ({{ $cs->kode_pendaftaran }})?"
                                          data-judul="Hapus Data Calon Santri"
                                          data-tombol="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tab" value="calon_santri">
                                        <button type="submit" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs rounded-lg transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($calonSantris->hasPages())
                        <div class="px-4 py-3 border-t border-slate-100">
                            {{ $calonSantris->appends(['tab' => 'calon_santri'])->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL: TAMBAH / EDIT PERIODE PSB                               -->
        <!-- ============================================================== -->
        <div x-show="periodeModalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
            <div class="bg-white rounded-xl border border-slate-100 w-full max-w-lg overflow-hidden"
                 style="box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); border-top: 3px solid #157347;"
                 @click.outside="periodeModalOpen = false">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="periodeEditMode ? 'Edit Periode PSB' : 'Tambah Periode PSB'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tentukan jadwal buka-tutup dan batas kuota penerimaan calon santri baru.</p>
                    </div>
                    <button type="button" @click="periodeModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="periodeAction" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="tab" value="periode">
                    <template x-if="periodeEditMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label for="periode_nama" class="block text-xs font-semibold text-slate-700 mb-1">Nama Periode <span class="text-rose-500">*</span></label>
                        <input type="text" id="periode_nama" name="nama_periode" required x-model="periodeForm.nama_periode"
                               placeholder="Contoh: TA 2026/2027 Gelombang 1"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="periode_buka" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Buka <span class="text-rose-500">*</span></label>
                            <input type="date" id="periode_buka" name="tanggal_buka" required x-model="periodeForm.tanggal_buka"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        </div>
                        <div>
                            <label for="periode_tutup" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Tutup <span class="text-rose-500">*</span></label>
                            <input type="date" id="periode_tutup" name="tanggal_tutup" required x-model="periodeForm.tanggal_tutup"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="periode_kuota" class="block text-xs font-semibold text-slate-700 mb-1">Kuota Pendaftar (Opsional)</label>
                        <input type="number" id="periode_kuota" name="kuota" min="1" x-model="periodeForm.kuota"
                               placeholder="Kosongkan jika tanpa batas kuota"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                    </div>

                    <div>
                        <label for="periode_keterangan" class="block text-xs font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <textarea id="periode_keterangan" name="keterangan" rows="2" x-model="periodeForm.keterangan"
                                  placeholder="Catatan singkat mengenai jadwal atau persyaratan periode ini..."
                                  class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]"></textarea>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl bg-[#eef7f2] border border-emerald-200/80 cursor-pointer">
                        <input type="checkbox" name="is_aktif" value="1" x-model="periodeForm.is_aktif"
                               class="w-4 h-4 rounded text-[#157347] border-emerald-300 focus:ring-[#157347]">
                        <span class="text-xs font-semibold text-[#0f5132]">Aktifkan periode ini sekarang (otomatis menonaktifkan periode lain)</span>
                    </label>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="periodeModalOpen = false"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl shadow-sm transition cursor-pointer">
                            <span x-text="periodeEditMode ? 'Simpan Perubahan' : 'Simpan Periode'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL: KONFIRMASI HAPUS PERIODE                                -->
        <!-- ============================================================== -->
        <div x-show="deletePeriodeOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-md p-6 shadow-2xl space-y-5"
                 @click.outside="deletePeriodeOpen = false">
                <div class="sm:flex sm:items-start gap-4">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-rose-100 sm:mx-0 sm:h-11 sm:w-11 text-rose-600">
                        <svg class="h-6 w-6 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:text-left flex-1">
                        <h3 class="text-base font-bold text-slate-900">Hapus Periode PSB</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">
                            Apakah Anda yakin ingin menghapus periode <span class="font-bold text-slate-900" x-text="deletePeriodeName"></span>? Periode yang sudah memiliki pendaftar tidak dapat dihapus.
                        </p>
                    </div>
                </div>
                <form :action="deletePeriodeUrl" method="POST" class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="tab" value="periode">
                    <button type="button" @click="deletePeriodeOpen = false"
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL: TINJAU & VERIFIKASI / LIHAT BERKAS PENDAFTAR            -->
        <!-- ============================================================== -->
        <div x-show="detailModalOpen" x-cloak
             @click.self="closeDetailModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-[1px]">
            <div class="bg-white rounded-2xl border border-slate-100 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden"
                 style="box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28); border-top: 3px solid #157347;">

                <!-- Header Modal -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4 bg-white">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-base sm:text-lg font-bold text-slate-900"
                                x-text="detailReadOnly ? 'Detail Berkas Calon Santri' : 'Tinjau & Verifikasi Pendaftaran'"></h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-[#eef7f2] text-[#0f5132] border border-emerald-200"
                                  x-text="activeItem?.kode_pendaftaran || '-'"></span>
                            <template x-if="detailReadOnly && activeItem">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                      :class="activeItem.status_badge_class"
                                      x-text="activeItem.status_label"></span>
                            </template>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 tabular-nums">
                            Periode <span class="font-semibold text-slate-700" x-text="activeItem?.periode_nama || '-'"></span>
                            &bull; Dikirim pada <span x-text="activeItem?.waktu_daftar || '-'"></span> WIB
                        </p>
                    </div>
                    <button type="button" @click="closeDetailModal()"
                            class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body Modal -->
                <div class="p-5 sm:p-6 overflow-y-auto space-y-4 flex-1 bg-slate-50/40">
                    <!-- Blok 1: Data Calon Santri -->
                    <div class="bg-white rounded-xl border border-slate-200/80 p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">1</span>
                            <h3 class="text-sm font-bold text-[#0f5132]">Data Calon Santri</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-xs">
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Jenjang Pilihan</div>
                                <div class="mt-0.5">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md font-bold bg-[#eef7f2] text-[#0f5132] border border-emerald-200"
                                          x-text="activeItem?.jenjang || '-'"></span>
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Jenis Kelamin</div>
                                <div class="font-semibold text-slate-800 mt-0.5" x-text="activeItem?.jenis_kelamin || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Nama Lengkap</div>
                                <div class="font-bold text-slate-900 mt-0.5" x-text="activeItem?.nama_lengkap || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">NIK</div>
                                <div class="font-mono font-semibold text-slate-800 mt-0.5 tabular-nums" x-text="activeItem?.nik || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Tempat, Tanggal Lahir</div>
                                <div class="font-semibold text-slate-800 mt-0.5 tabular-nums"
                                     x-text="(activeItem?.tempat_lahir || '-') + ', ' + (activeItem?.tanggal_lahir_formatted || '-')"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Alamat Lengkap</div>
                                <div class="font-semibold text-slate-800 mt-0.5 leading-relaxed" x-text="activeItem?.alamat || '-'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Blok 2: Data Orang Tua / Wali -->
                    <div class="bg-white rounded-xl border border-slate-200/80 p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">2</span>
                            <h3 class="text-sm font-bold text-[#0f5132]">Data Orang Tua / Wali</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-xs">
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Nama Ayah</div>
                                <div class="font-bold text-slate-900 mt-0.5" x-text="activeItem?.nama_ayah || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Pekerjaan Ayah</div>
                                <div class="font-semibold text-slate-800 mt-0.5" x-text="activeItem?.pekerjaan_ayah || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Nama Ibu</div>
                                <div class="font-bold text-slate-900 mt-0.5" x-text="activeItem?.nama_ibu || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Pekerjaan Ibu</div>
                                <div class="font-semibold text-slate-800 mt-0.5" x-text="activeItem?.pekerjaan_ibu || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">No. HP / WhatsApp</div>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="font-semibold text-slate-800 tabular-nums" x-text="activeItem?.no_hp_ortu || '-'"></span>
                                    <template x-if="activeItem?.wa_url">
                                        <a :href="activeItem.wa_url" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-[#157347] border border-emerald-200 font-semibold text-[11px] transition">
                                            <span>Chat WA</span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] text-slate-400 font-medium">Alamat Orang Tua</div>
                                <div class="font-semibold text-slate-800 mt-0.5 leading-relaxed" x-text="activeItem?.alamat_orang_tua || '-'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Blok 3: Pratinjau 3 Dokumen Privat Admin -->
                    <div class="bg-white rounded-xl border border-slate-200/80 p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">3</span>
                            <h3 class="text-sm font-bold text-[#0f5132]">Dokumen Pendukung (Pratinjau Privat Admin)</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <template x-for="doc in (activeItem?.dokumen || [])" :key="doc.key">
                                <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/40 flex flex-col justify-between gap-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800 truncate" x-text="doc.label"></span>
                                        <button type="button" @click.stop="openLightbox(doc)"
                                                class="text-[11px] font-bold text-[#157347] hover:underline shrink-0 cursor-pointer"
                                                x-text="doc.is_pdf ? 'Pratinjau' : 'Perbesar'"></button>
                                    </div>

                                    <!-- Area Thumbnail / PDF -->
                                    <template x-if="!doc.is_pdf">
                                        <button type="button" @click.stop="openLightbox(doc)"
                                                class="group relative block w-full h-28 rounded-lg border border-dashed border-emerald-300 bg-[#eef7f2]/70 overflow-hidden cursor-pointer">
                                            <img :src="doc.url" :alt="doc.label"
                                                 class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-105">
                                            <div class="absolute inset-x-0 bottom-0 bg-slate-900/60 text-white text-[10px] font-semibold px-2 py-1 flex items-center justify-between">
                                                <span x-text="'Pratinjau ' + doc.ext_label"></span>
                                                <span class="tabular-nums" x-text="doc.size_label"></span>
                                            </div>
                                        </button>
                                    </template>

                                    <template x-if="doc.is_pdf">
                                        <button type="button" @click.stop="openLightbox(doc)"
                                                class="flex flex-col items-center justify-center w-full h-28 rounded-lg border border-dashed border-rose-300 bg-rose-50/70 hover:bg-rose-100/70 transition text-center px-3 cursor-pointer">
                                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px] uppercase tracking-wider">PDF</span>
                                            <span class="text-xs font-bold text-rose-800 mt-1.5">Klik untuk Pratinjau PDF</span>
                                            <span class="text-[11px] text-rose-600 tabular-nums mt-0.5" x-text="doc.size_label"></span>
                                        </button>
                                    </template>

                                    <div class="flex items-center justify-between gap-2 pt-0.5">
                                        <span class="text-[10px] text-slate-500 font-medium" x-text="doc.ext_label + ' &bull; ' + doc.size_label"></span>
                                        <div class="flex items-center gap-1.5">
                                            <a :href="doc.url" target="_blank" rel="noopener noreferrer"
                                               class="no-loader inline-flex items-center px-2 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-600 font-semibold text-[11px] transition">
                                                <span>Tab Baru</span>
                                            </a>
                                            <a :href="doc.download_url" download
                                               class="no-loader inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-semibold text-[11px] transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                                <span>Unduh</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Info Verifikasi (Hanya pada Mode Read-Only Tab Calon Santri) -->
                    <template x-if="detailReadOnly && activeItem">
                        <div class="bg-white rounded-xl border border-slate-200/80 p-4 text-xs space-y-1.5">
                            <div class="font-bold text-slate-800">Riwayat Verifikasi</div>
                            <div class="text-slate-600">
                                Diverifikasi oleh <span class="font-semibold text-slate-800" x-text="activeItem.verifikator_nama || '-'"></span>
                                pada <span class="tabular-nums font-semibold text-slate-800" x-text="activeItem.diverifikasi_at_formatted || '-'"></span> WIB
                            </div>
                            <template x-if="activeItem.catatan_verifikasi">
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                    <span class="font-semibold">Catatan:</span> <span x-text="activeItem.catatan_verifikasi"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Footer Modal -->
                <template x-if="!detailReadOnly && activeItem">
                    <div class="px-6 py-4 border-t border-slate-100 bg-white space-y-2">
                        <form x-ref="verifikasiForm" :action="activeItem.verifikasi_url" method="POST"
                              @keydown.enter.prevent
                              class="flex flex-col sm:flex-row sm:items-center gap-3">
                            @csrf
                            <input type="hidden" name="tab" value="verifikasi">
                            <input type="hidden" name="aksi" :value="aksiVerifikasi">
                            <div class="flex-1">
                                <input type="text" name="catatan_verifikasi" x-model="catatanVerifikasi"
                                       placeholder="Tulis catatan verifikasi (wajib diisi jika menolak)..."
                                       class="w-full text-xs sm:text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </div>
                            <div class="flex items-center justify-end gap-2 shrink-0">
                                <button type="button"
                                        :disabled="submittingVerifikasi"
                                        @click="submitVerifikasi('tolak')"
                                        class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs rounded-xl transition cursor-pointer disabled:opacity-50">
                                    Tolak
                                </button>
                                <button type="button"
                                        :disabled="submittingVerifikasi"
                                        @click="submitVerifikasi('terima')"
                                        class="px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-bold text-xs rounded-xl shadow-sm transition cursor-pointer disabled:opacity-50">
                                    <span x-text="submittingVerifikasi && aksiVerifikasi === 'terima' ? 'Memproses...' : 'Terima ke Calon Santri'"></span>
                                </button>
                            </div>
                        </form>
                        <p x-show="catatanError" x-cloak class="text-xs font-semibold text-rose-600" x-text="catatanError"></p>
                    </div>
                </template>

                <template x-if="detailReadOnly">
                    <div class="px-6 py-3.5 border-t border-slate-100 bg-white flex justify-end">
                        <button type="button" @click="closeDetailModal()"
                                class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL LIGHTBOX PRATINJAU DOKUMEN GAMBAR & PDF                  -->
        <!-- ============================================================== -->
        <div x-show="lightboxOpen" x-cloak
             @click.stop
             class="fixed inset-0 z-[70] flex flex-col bg-slate-950/90 backdrop-blur-xs">
            <div class="px-4 sm:px-6 py-3 border-b border-white/10 flex items-center justify-between gap-4 text-white">
                <div class="min-w-0">
                    <div class="text-sm font-bold truncate" x-text="lightboxDoc?.label || 'Pratinjau Dokumen'"></div>
                    <div class="text-[11px] text-slate-300 tabular-nums"
                         x-text="(activeItem?.kode_pendaftaran || '') + ' • ' + (lightboxDoc?.ext_label || '') + ' • ' + (lightboxDoc?.size_label || '')"></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <template x-if="lightboxDoc && !lightboxDoc.is_pdf">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="lightboxZoom = Math.max(0.5, Number((lightboxZoom - 0.25).toFixed(2)))"
                                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold cursor-pointer">-</button>
                            <span class="text-xs font-mono tabular-nums min-w-[46px] text-center" x-text="Math.round(lightboxZoom * 100) + '%'"></span>
                            <button type="button" @click="lightboxZoom = Math.min(3, Number((lightboxZoom + 0.25).toFixed(2)))"
                                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold cursor-pointer">+</button>
                            <button type="button" @click="lightboxZoom = 1"
                                    class="hidden sm:inline-flex px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold cursor-pointer">Reset</button>
                        </div>
                    </template>
                    <a :href="lightboxDoc?.url || '#'" target="_blank" rel="noopener noreferrer"
                       class="no-loader px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition">
                        Tab Baru
                    </a>
                    <a :href="lightboxDoc?.download_url || '#'" download
                       class="no-loader px-3 py-1.5 rounded-lg bg-[#157347] hover:bg-[#115e3a] text-white text-xs font-semibold transition">
                        Unduh
                    </a>
                    <button type="button" @click="closeLightbox()"
                            class="p-1.5 rounded-lg bg-white/10 hover:bg-rose-600 text-white transition cursor-pointer" title="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-auto flex items-center justify-center p-4 sm:p-8" @click.self="closeLightbox()">
                <template x-if="lightboxDoc && lightboxDoc.url && !lightboxDoc.is_pdf">
                    <div class="flex items-center justify-center w-full" @click.self="closeLightbox()">
                        <img :src="lightboxDoc.url" :alt="lightboxDoc.label || 'Dokumen'"
                             x-show="!lightboxImgError"
                             x-on:error="lightboxImgError = true"
                             :style="'transform: scale(' + lightboxZoom + '); transform-origin: center center;'"
                             class="max-h-[80vh] max-w-full object-contain rounded-lg shadow-2xl transition-transform duration-150 bg-white">
                        <div x-show="lightboxImgError" x-cloak
                             class="max-w-md w-full bg-white rounded-2xl p-6 text-center space-y-3 shadow-2xl">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="text-sm font-bold text-slate-900">Gagal memuat pratinjau gambar</div>
                            <p class="text-xs text-slate-500">Berkas gambar tidak dapat ditampilkan langsung di sini. Silakan buka di tab baru atau unduh berkas.</p>
                            <div class="pt-1 flex items-center justify-center gap-2">
                                <a :href="lightboxDoc.url" target="_blank" rel="noopener noreferrer"
                                   class="no-loader px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                                    Buka Tab Baru
                                </a>
                                <a :href="lightboxDoc.download_url" download
                                   class="no-loader px-4 py-2 rounded-xl bg-[#157347] hover:bg-[#115e3a] text-white text-xs font-semibold transition">
                                    Unduh
                                </a>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="lightboxDoc && lightboxDoc.url && lightboxDoc.is_pdf">
                    <iframe :src="lightboxDoc.url"
                            class="w-full max-w-5xl h-[78vh] rounded-xl bg-white shadow-2xl border border-white/15"
                            title="Pratinjau Dokumen PDF"></iframe>
                </template>
            </div>
        </div>
    </div>
</x-app-layout>
