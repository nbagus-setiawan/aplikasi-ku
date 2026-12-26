<x-app-layout>
    @section('title', 'Pengaturan Sistem')

    @php
        $initialTab = session('active_tab', request('tab', 'identitas'));
        if ($errors->hasAny(['kode', 'nama', 'keterangan'])) {
            $initialTab = 'surat';
        } elseif ($errors->hasAny(['file_backup'])) {
            $initialTab = 'backup';
        } elseif ($errors->hasAny(['kop_tipe', 'kop_yayasan', 'kop_nama', 'kop_alamat', 'kop_kontak', 'kop_gambar', 'ukuran_kertas', 'margin_kertas'])) {
            $initialTab = 'kop';
        } elseif ($errors->hasAny(['kode_lembaga', 'pola_nomor_surat'])) {
            $initialTab = 'surat';
        }
        $kopTipeAwal = old('kop_tipe', $pengaturans['kop_tipe'] ?? 'teks');
    @endphp

    <div class="max-w-5xl mx-auto space-y-6"
         x-data="{
            tab: '{{ $initialTab }}',
            kopTipe: '{{ $kopTipeAwal }}',
            kodeLembaga: @js(old('kode_lembaga', $pengaturans['kode_lembaga'] ?? 'AF-PA')),
            polaNomor: @js(old('pola_nomor_surat', $pengaturans['pola_nomor_surat'] ?? '{urut}/{jenis}/{lembaga}/{bulan}/{tahun}')),
            kopYayasan: @js(old('kop_yayasan', $pengaturans['kop_yayasan'] ?? 'YAYASAN PONDOK PESANTREN AL-FALAH PUTAK')),
            kopNama: @js(old('kop_nama', $pengaturans['kop_nama'] ?? 'PONDOK PESANTREN AL-FALAH PUTRA')),
            kopAlamat: @js(old('kop_alamat', $pengaturans['kop_alamat'] ?? 'Desa Putak, Kecamatan Gelumbang, Kabupaten Muara Enim, Sumatera Selatan 31171')),
            kopKontak: @js(old('kop_kontak', $pengaturans['kop_kontak'] ?? 'No. Telp/HP: 0812-7890-3117 | Email: sekretariat@alfalahputra.sch.id')),
            editKategoriId: null,
            previewNomor() {
                let p = this.polaNomor || '{urut}/{jenis}/{lembaga}/{bulan}/{tahun}';
                return p
                    .replace('{urut}', '001')
                    .replace('{jenis}', 'SPm.01')
                    .replace('{lembaga}', this.kodeLembaga || 'AF-PA')
                    .replace('{bulan}', 'XII')
                    .replace('{tahun}', '{{ date('Y') }}');
            }
         }">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
            <span>Utama</span>
            <span>/</span>
            <span class="text-[#157347] font-semibold">Pengaturan Sistem</span>
        </nav>

        <!-- Header Judul -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Pengaturan Sistem</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Pusat kendali identitas lembaga, kop surat resmi, penomoran surat otomatis, dan cadangan database.</p>
            </div>
            <a href="{{ route('profile.edit') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-xs rounded-xl shadow-xs transition self-start sm:self-auto">
                <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span>Akun &amp; Kata Sandi</span>
            </a>
        </div>

        <!-- Navigasi Tab -->
        <div class="bg-white rounded-xl border border-slate-100 p-1.5 flex flex-wrap gap-1.5" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <button type="button" @click="tab = 'identitas'"
                    :class="tab === 'identitas' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                    class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <span>Identitas &amp; Pejabat</span>
            </button>

            <button type="button" @click="tab = 'kop'"
                    :class="tab === 'kop' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                    class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Kop Surat &amp; Kertas PDF</span>
            </button>

            <button type="button" @click="tab = 'surat'"
                    :class="tab === 'surat' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                    class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                </svg>
                <span>Penomoran &amp; Jenis Surat</span>
            </button>

            <button type="button" @click="tab = 'backup'"
                    :class="tab === 'backup' ? 'bg-[#157347] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'"
                    class="flex-1 min-w-[140px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                </svg>
                <span>Backup &amp; Restore</span>
            </button>
        </div>

        <!-- FORM UTAMA PENGATURAN (Tab 1, Tab 2, dan Bagian Pola Nomor Tab 3) -->
        <form action="{{ route('admin.pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="active_tab" :value="tab">

            <!-- TAB 1: IDENTITAS LEMBAGA & PEJABAT -->
            <div x-show="tab === 'identitas'" x-cloak class="bg-white rounded-xl border border-slate-100 p-6 space-y-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-800">Identitas Lembaga &amp; Pejabat Penandatangan</h2>
                    <p class="text-xs text-slate-500 mt-1">Informasi ini digunakan pada judul aplikasi, halaman publik, dan blok tanda tangan laporan PDF.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_situs" class="block text-xs font-semibold text-slate-700 mb-1">Nama Situs / Aplikasi <span class="text-red-500">*</span></label>
                        <input type="text" id="nama_situs" name="nama_situs" required
                               value="{{ old('nama_situs', $pengaturans['nama_situs'] ?? 'SAP | SEKRETARIS AL-FALAH PUTRA') }}"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('nama_situs')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="nama_lembaga" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lembaga <span class="text-red-500">*</span></label>
                        <input type="text" id="nama_lembaga" name="nama_lembaga" required
                               value="{{ old('nama_lembaga', $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra') }}"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('nama_lembaga')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="telepon" class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA Sekretariat</label>
                        <input type="text" id="telepon" name="telepon"
                               value="{{ old('telepon', $pengaturans['telepon'] ?? '') }}"
                               placeholder="Contoh: 0812-7890-3117"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        @error('telepon')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Resmi</label>
                        <input type="email" id="email" name="email"
                               value="{{ old('email', $pengaturans['email'] ?? '') }}"
                               placeholder="sekretariat@alfalahputra.sch.id"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('email')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Pondok</label>
                        <textarea id="alamat" name="alamat" rows="2"
                                  class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">{{ old('alamat', $pengaturans['alamat'] ?? '') }}</textarea>
                        @error('alamat')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <!-- Pejabat Penandatangan Laporan -->
                <div class="border-t border-slate-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Penandatangan Default Laporan &amp; Absensi</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_sekretaris" class="block text-xs font-semibold text-slate-700 mb-1">Nama Sekretaris Pondok</label>
                            <input type="text" id="nama_sekretaris" name="nama_sekretaris"
                                   value="{{ old('nama_sekretaris', $pengaturans['nama_sekretaris'] ?? '') }}"
                                   placeholder="Nama lengkap beserta gelar"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>
                        <div>
                            <label for="niy_sekretaris" class="block text-xs font-semibold text-slate-700 mb-1">NIP / NIY Sekretaris</label>
                            <input type="text" id="niy_sekretaris" name="niy_sekretaris"
                                   value="{{ old('niy_sekretaris', $pengaturans['niy_sekretaris'] ?? '') }}"
                                   placeholder="Nomor Induk Yayasan / Pegawai"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        </div>
                    </div>
                </div>

                <!-- Logo Pondok -->
                <div class="border-t border-slate-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Logo Lembaga</h3>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 bg-slate-50/70 p-4 rounded-xl border border-slate-200">
                        <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0 p-1.5">
                            @if(!empty($pengaturans['logo']))
                                <img src="{{ asset('storage/' . $pengaturans['logo']) }}" alt="Logo Pondok" class="w-full h-full object-contain">
                            @else
                                <img src="{{ asset('images/logo.png') }}" alt="Logo Default" class="w-full h-full object-contain">
                            @endif
                        </div>
                        <div class="flex-1 w-full">
                            <label for="logo" class="block text-xs font-semibold text-slate-700 mb-1">Unggah Logo Baru (PNG, JPG, WEBP, SVG &mdash; Maks 5 MB)</label>
                            <input type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#157347] hover:file:bg-emerald-100 border border-slate-200 rounded-xl bg-white cursor-pointer">
                            @error('logo')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition cursor-pointer">
                        <span>Simpan Identitas</span>
                    </button>
                </div>
            </div>

            <!-- TAB 2: KOP SURAT & FORMAT KERTAS PDF -->
            <div x-show="tab === 'kop'" x-cloak class="bg-white rounded-xl border border-slate-100 p-6 space-y-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-800">Kop Surat Resmi &amp; Standar Kertas PDF</h2>
                    <p class="text-xs text-slate-500 mt-1">Digunakan pada seluruh cetakan PDF Surat Keluar, Tanda Tangan Elektronik, Santri, Bendahara, dan Laporan.</p>
                </div>

                <!-- Pilihan Mode Kop -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Mode Kop Surat</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                                   :class="kopTipe === 'teks' ? 'border-[#157347] bg-emerald-50/60' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50'">
                                <input type="radio" name="kop_tipe" value="teks" x-model="kopTipe" class="text-[#157347] focus:ring-[#157347]">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Kop Teks Terstruktur</div>
                                    <div class="text-[11px] text-slate-500">Sistem menyusun logo &amp; teks kop secara otomatis.</div>
                                </div>
                            </label>

                            <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                                   :class="kopTipe === 'gambar' ? 'border-[#157347] bg-emerald-50/60' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50'">
                                <input type="radio" name="kop_tipe" value="gambar" x-model="kopTipe" class="text-[#157347] focus:ring-[#157347]">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Kop Gambar Custom</div>
                                    <div class="text-[11px] text-slate-500">Unggah gambar banner kop surat siap pakai.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Detail Kop Teks -->
                    <div x-show="kopTipe === 'teks'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="kop_yayasan" class="block text-xs font-semibold text-slate-700 mb-1">Baris 1 (Nama Yayasan)</label>
                                <input type="text" id="kop_yayasan" name="kop_yayasan" x-model="kopYayasan"
                                       class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </div>
                            <div>
                                <label for="kop_nama" class="block text-xs font-semibold text-slate-700 mb-1">Baris 2 (Nama Instansi Utama)</label>
                                <input type="text" id="kop_nama" name="kop_nama" x-model="kopNama"
                                       class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="kop_alamat" class="block text-xs font-semibold text-slate-700 mb-1">Baris 3 (Alamat Kop)</label>
                                <input type="text" id="kop_alamat" name="kop_alamat" x-model="kopAlamat"
                                       class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="kop_kontak" class="block text-xs font-semibold text-slate-700 mb-1">Baris 4 (Kontak &amp; Email Kop)</label>
                                <input type="text" id="kop_kontak" name="kop_kontak" x-model="kopKontak"
                                       class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </div>
                        </div>

                        <!-- Pratinjau Kop Teks -->
                        <div class="border border-slate-200 rounded-xl p-5 bg-white">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-3">Pratinjau Kop Surat</div>
                            <div class="border-b-2 border-slate-900 pb-3 text-center space-y-0.5">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-700" x-text="kopYayasan"></div>
                                <div class="text-base sm:text-lg font-extrabold uppercase tracking-wide text-slate-900" x-text="kopNama"></div>
                                <div class="text-[11px] text-slate-600" x-text="kopAlamat"></div>
                                <div class="text-[11px] text-slate-600" x-text="kopKontak"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Kop Gambar -->
                    <div x-show="kopTipe === 'gambar'" class="space-y-4 bg-slate-50/70 p-4 rounded-xl border border-slate-200">
                        @if(!empty($pengaturans['kop_gambar']))
                            <div class="space-y-2">
                                <div class="text-xs font-semibold text-slate-700">Gambar Kop Saat Ini</div>
                                <img src="{{ asset('storage/' . $pengaturans['kop_gambar']) }}" alt="Kop Gambar" class="w-full max-h-40 object-contain rounded-lg border border-slate-200 bg-white p-2">
                                <label class="inline-flex items-center gap-2 text-xs text-red-700 font-medium cursor-pointer">
                                    <input type="checkbox" name="hapus_kop_gambar" value="1" class="rounded border-red-300 text-red-600 focus:ring-red-500">
                                    <span>Hapus gambar kop dan kembali ke mode teks</span>
                                </label>
                            </div>
                        @endif

                        <div>
                            <label for="kop_gambar" class="block text-xs font-semibold text-slate-700 mb-1">Unggah Gambar Kop Surat (PNG/JPG/WEBP &mdash; Maks 5 MB)</label>
                            <input type="file" id="kop_gambar" name="kop_gambar" accept=".png,.jpg,.jpeg,.webp"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#157347] hover:file:bg-emerald-100 border border-slate-200 rounded-xl bg-white cursor-pointer">
                            @error('kop_gambar')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <!-- Standar Kertas & Orientasi -->
                <div class="border-t border-slate-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Standar Kertas &amp; Margin Cetak PDF</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-emerald-50/40 p-4 rounded-xl border border-emerald-200/80">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ukuran Kertas Utama</label>
                            <select name="ukuran_kertas" class="w-full text-xs rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347] bg-white font-semibold">
                                <option value="a4" {{ ($pengaturans['ukuran_kertas'] ?? 'a4') === 'a4' ? 'selected' : '' }}>A4 (210 &times; 297 mm)</option>
                                <option value="f4" {{ ($pengaturans['ukuran_kertas'] ?? 'a4') === 'f4' ? 'selected' : '' }}>F4 / Folio (215 &times; 330 mm)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Orientasi Cetak</label>
                            <select name="orientasi_kertas" class="w-full text-xs rounded-xl border-emerald-200 focus:border-[#157347] focus:ring-[#157347] bg-emerald-50 font-bold text-[#157347]">
                                <option value="portrait" selected>Potret (Tegak)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Margin Lembar</label>
                            <select name="margin_kertas" class="w-full text-xs rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347] bg-white font-semibold">
                                <option value="standar" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'standar' ? 'selected' : '' }}>Standar Dinas (Kiri 2.5cm, Rata 2cm)</option>
                                <option value="ringkas" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'ringkas' ? 'selected' : '' }}>Ringkas (2cm Keliling)</option>
                                <option value="lebar" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'lebar' ? 'selected' : '' }}>Lebar (Kiri 3cm / Map Berkas)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition cursor-pointer">
                        <span>Simpan Kop &amp; Kertas</span>
                    </button>
                </div>
            </div>

            <!-- TAB 3 (BAGIAN 1): POLA PENOMORAN SURAT -->
            <div x-show="tab === 'surat'" x-cloak class="bg-white rounded-xl border border-slate-100 p-6 space-y-5" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-800">Pola Penomoran Surat Keluar Otomatis</h2>
                    <p class="text-xs text-slate-500 mt-1">Digunakan oleh sistem setiap kali membuat nomor surat keluar baru secara otomatis (reset urut tiap tahun).</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="kode_lembaga" class="block text-xs font-semibold text-slate-700 mb-1">Kode Lembaga <span class="text-red-500">*</span></label>
                        <input type="text" id="kode_lembaga" name="kode_lembaga" required x-model="kodeLembaga"
                               class="w-full text-sm font-mono font-semibold rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('kode_lembaga')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="pola_nomor_surat" class="block text-xs font-semibold text-slate-700 mb-1">Pola Format Nomor Surat <span class="text-red-500">*</span></label>
                        <input type="text" id="pola_nomor_surat" name="pola_nomor_surat" required x-model="polaNomor"
                               class="w-full text-sm font-mono rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        <p class="text-[11px] text-slate-500 mt-1">Placeholder tersedia: <code>{urut}</code>, <code>{jenis}</code>, <code>{lembaga}</code>, <code>{bulan}</code>, <code>{tahun}</code>.</p>
                        @error('pola_nomor_surat')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-700">Contoh Hasil Nomor Surat:</span>
                    <span class="font-mono text-sm font-bold text-[#157347] tabular-nums" x-text="previewNomor()"></span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition cursor-pointer">
                        <span>Simpan Pola Nomor</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- TAB 3 (BAGIAN 2): KELOLA JENIS / KATEGORI SURAT (FORM TERPISAH AGAR TIDAK NESTED) -->
        <div x-show="tab === 'surat'" x-cloak class="bg-white rounded-xl border border-slate-100 p-6 space-y-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-800">Daftar Jenis / Kategori Surat</h2>
                <p class="text-xs text-slate-500 mt-1">Kode jenis surat (contoh: <code>SPm.01</code>, <code>SK</code>, <code>SU</code>) akan muncul sebagai pilihan saat membuat Surat Keluar.</p>
            </div>

            <!-- Form Tambah Jenis Surat -->
            <form action="{{ route('admin.kategori-surat.store') }}" method="POST" class="bg-slate-50/70 p-4 rounded-xl border border-slate-200 space-y-3">
                @csrf
                <div class="text-xs font-bold uppercase tracking-wider text-slate-600">Tambah Jenis Surat Baru</div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-3">
                        <input type="text" name="kode" required value="{{ old('kode') }}" placeholder="Kode (mis. SPm.01)"
                               class="w-full text-xs font-mono font-semibold rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('kode')<p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-4">
                        <input type="text" name="nama" required value="{{ old('nama') }}" placeholder="Nama Jenis (mis. Surat Permohonan)"
                               class="w-full text-xs rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('nama')<p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-3">
                        <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Keterangan (opsional)"
                               class="w-full text-xs rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit"
                                class="w-full px-4 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl shadow-sm transition cursor-pointer">
                            Tambah
                        </button>
                    </div>
                </div>
            </form>

            <!-- Tabel Daftar Jenis Surat -->
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Kode</th>
                            <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Nama Jenis Surat</th>
                            <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Keterangan</th>
                            <th class="px-4 py-3 text-right font-bold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($kategoriSurats as $kat)
                            <tr x-show="editKategoriId !== {{ $kat->id }}">
                                <td class="px-4 py-3 font-mono font-bold text-[#157347]">{{ $kat->kode }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $kat->nama }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $kat->keterangan ?: '-' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="editKategoriId = {{ $kat->id }}"
                                            class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg transition cursor-pointer">
                                        Ubah
                                    </button>
                                    <form action="{{ route('admin.kategori-surat.destroy', $kat) }}" method="POST" class="inline"
                                          data-konfirmasi="Hapus jenis surat {{ $kat->kode }} ({{ $kat->nama }})?"
                                          data-judul="Hapus Jenis Surat"
                                          data-tombol="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 font-semibold rounded-lg transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <!-- Baris Edit Inline -->
                            <tr x-show="editKategoriId === {{ $kat->id }}" x-cloak class="bg-emerald-50/40">
                                <td colspan="4" class="px-4 py-3">
                                    <form action="{{ route('admin.kategori-surat.update', $kat) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="sm:col-span-3">
                                            <input type="text" name="kode" required value="{{ $kat->kode }}"
                                                   class="w-full text-xs font-mono font-semibold rounded-lg border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                                        </div>
                                        <div class="sm:col-span-4">
                                            <input type="text" name="nama" required value="{{ $kat->nama }}"
                                                   class="w-full text-xs rounded-lg border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <input type="text" name="keterangan" value="{{ $kat->keterangan }}" placeholder="Keterangan"
                                                   class="w-full text-xs rounded-lg border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                                        </div>
                                        <div class="sm:col-span-2 flex justify-end gap-1.5">
                                            <button type="submit" class="px-3 py-1.5 bg-[#157347] text-white font-semibold rounded-lg cursor-pointer">Simpan</button>
                                            <button type="button" @click="editKategoriId = null" class="px-2.5 py-1.5 bg-slate-200 text-slate-700 font-semibold rounded-lg cursor-pointer">Batal</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada kategori/jenis surat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: CADANGAN & PEMULIHAN DATABASE (BACKUP & RESTORE) -->
        <div x-show="tab === 'backup'" x-cloak class="bg-white rounded-xl border border-slate-100 p-6 space-y-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Cadangan &amp; Pemulihan Database (Backup &amp; Restore)</h2>
                    <p class="text-xs text-slate-500 mt-1">Kelola cadangan data harian sistem dan pulihkan database saat diperlukan.</p>
                </div>
                <span class="px-3 py-1 bg-emerald-50 text-[#157347] font-semibold text-xs rounded-full self-start sm:self-auto border border-emerald-200">
                    Hemat Ruang (1 File Terbaru)
                </span>
            </div>

            <!-- Sub-bagian A: Backup Database -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Cadangan Database (Backup)</h3>
                <div class="bg-slate-50/70 rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0 font-bold text-base border border-emerald-200">
                            ZIP
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-mono tabular-nums font-bold text-slate-800">
                                    {{ $backupInfo['filename'] ?? ('Backup' . now()->format('dmy') . '.zip') }}
                                </span>
                                <span class="px-2 py-0.5 bg-emerald-50 text-[#157347] border border-emerald-200 rounded text-[11px] font-semibold tabular-nums">
                                    {{ $backupInfo['size_formatted'] ?? 'Siap' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
                                Terakhir diperbarui: <strong class="text-slate-700">{{ $backupInfo['updated_at'] ?? now()->format('d-m-Y H:i') }}</strong>
                                &bull; Backup lama otomatis terhapus.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                        <form action="{{ route('admin.pengaturan.backup') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-semibold text-xs rounded-xl transition cursor-pointer">
                                <span>Perbarui Cadangan</span>
                            </button>
                        </form>

                        <a href="{{ route('admin.pengaturan.backup.download') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl shadow-sm transition">
                            <span>Unduh Cadangan</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Sub-bagian B: Pemulihan Database (Restore) -->
            <div class="border-t border-slate-100 pt-5 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Pemulihan Database (Restore)</h3>

                <div class="p-4 bg-amber-50/80 border border-amber-200 rounded-xl flex items-start gap-3 text-xs text-amber-900 leading-relaxed">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <strong class="font-bold text-amber-950">PERINGATAN PENTING:</strong> Tindakan pemulihan (restore) akan <strong>menimpa seluruh database</strong> dengan data dari berkas cadangan. Disarankan mengunduh cadangan terkini sebelum melanjutkan.
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-slate-50/70 rounded-xl border border-slate-200 p-4 flex flex-col justify-between space-y-4">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase">Opsi 1: Unggah File Cadangan</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                Pilih file cadangan berformat <span class="font-mono font-semibold text-[#157347]">.zip</span> atau <span class="font-mono font-semibold text-[#157347]">.sql</span> (maksimal 20 MB).
                            </p>
                        </div>

                        <form action="{{ route('admin.pengaturan.restore') }}"
                              method="POST"
                              enctype="multipart/form-data"
                              data-konfirmasi="PERINGATAN: Memulihkan database akan menimpa seluruh data yang ada saat ini dengan file yang dipilih. Lanjutkan?"
                              data-judul="Pulihkan Database dari File"
                              data-tombol="Ya, Pulihkan Database"
                              class="space-y-3">
                            @csrf
                            <input type="file"
                                   name="file_backup"
                                   accept=".zip,.sql,.txt"
                                   required
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-[#157347] hover:file:bg-emerald-100 border border-slate-200 rounded-xl bg-white cursor-pointer focus:outline-hidden">
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-semibold text-xs rounded-xl transition cursor-pointer">
                                <span>Pulihkan dari File Unggahan</span>
                            </button>
                        </form>
                    </div>

                    <div class="bg-slate-50/70 rounded-xl border border-slate-200 p-4 flex flex-col justify-between space-y-4">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase">Opsi 2: Pulihkan dari Server</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                Pulihkan langsung dari file cadangan terakhir yang ada di server:
                                <strong class="text-slate-800 font-mono tabular-nums block mt-1">{{ $backupInfo['filename'] ?? 'Belum ada file backup' }}</strong>
                            </p>
                        </div>

                        <form action="{{ route('admin.pengaturan.restore') }}"
                              method="POST"
                              data-konfirmasi="PERINGATAN: Memulihkan database dari cadangan server akan menimpa seluruh data sistem saat ini. Lanjutkan?"
                              data-judul="Pulihkan Database dari Server"
                              data-tombol="Ya, Pulihkan Sekarang">
                            @csrf
                            <input type="hidden" name="sumber" value="server">
                            <button type="submit"
                                    @if(empty($backupInfo['exists'])) disabled @endif
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 {{ !empty($backupInfo['exists']) ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 cursor-pointer' : 'bg-slate-200 text-slate-400 border border-slate-200 cursor-not-allowed' }} font-semibold text-xs rounded-xl transition">
                                <span>Pulihkan Cadangan Server</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
