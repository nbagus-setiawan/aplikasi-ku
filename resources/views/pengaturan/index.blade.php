<x-app-layout>
    @section('title', 'Pengaturan Sistem')

    <div class="max-w-4xl mx-auto space-y-6">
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
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola pengaturan standar kertas &amp; orientasi dokumen serta cadangan harian database.</p>
            </div>
        </div>

        <!-- Form Standar Kertas & Orientasi Dokumen -->
        <form action="{{ route('admin.pengaturan.update') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="nama_situs" value="{{ $pengaturans['nama_situs'] ?? 'SAP | SEKRETARIS AL-FALAH PUTRA' }}">
            <input type="hidden" name="nama_lembaga" value="{{ $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra' }}">
            <input type="hidden" name="kode_lembaga" value="{{ $pengaturans['kode_lembaga'] ?? 'AF-PA' }}">
            <input type="hidden" name="pola_nomor_surat" value="{{ $pengaturans['pola_nomor_surat'] ?? '{urut}/{jenis}/{lembaga}/{bulan}/{tahun}' }}">

            <!-- Pengaturan Standar Kertas & Orientasi Dokumen -->
            <div class="bg-white rounded-xl border border-slate-100 p-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="border-b border-slate-100 pb-3 mb-5">
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-emerald-50 text-[#157347]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </span>
                        <span>1. Pengaturan Standar Kertas &amp; Orientasi Dokumen</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Standarisasi ukuran kertas, arah cetak, dan batas tepi (margin) seluruh dokumen pesantren.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-emerald-50/40 p-4 rounded-xl border border-emerald-200/80">
                    <!-- Ukuran Kertas Default -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ukuran Kertas Utama</label>
                        <select name="ukuran_kertas" class="w-full text-xs rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347] bg-white font-semibold">
                            <option value="a4" {{ ($pengaturans['ukuran_kertas'] ?? 'a4') === 'a4' ? 'selected' : '' }}>A4 (210 &times; 297 mm)</option>
                            <option value="f4" {{ ($pengaturans['ukuran_kertas'] ?? 'a4') === 'f4' ? 'selected' : '' }}>F4 / Folio (215 &times; 330 mm)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Dapat disetel A4 atau F4/Folio.</p>
                    </div>

                    <!-- Orientasi Kertas (Potret - Wajib / Terkunci) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Orientasi Cetak Dokumen</label>
                        <select name="orientasi_kertas" class="w-full text-xs rounded-xl border-emerald-200 focus:border-[#157347] focus:ring-[#157347] bg-emerald-50 font-bold text-[#157347]">
                            <option value="portrait" selected>Potret (Tegak) &mdash; Bukan Lanskap</option>
                        </select>
                        <p class="text-[11px] text-[#157347] font-semibold mt-1">Wajib Potret (Tegak) untuk surat resmi.</p>
                    </div>

                    <!-- Margin Standar -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Margin Lembar</label>
                        <select name="margin_kertas" class="w-full text-xs rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347] bg-white font-semibold">
                            <option value="standar" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'standar' ? 'selected' : '' }}>Standar Dinas (Kiri 2.5cm, Rata 2cm)</option>
                            <option value="ringkas" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'ringkas' ? 'selected' : '' }}>Ringkas (2cm Keliling)</option>
                            <option value="lebar" {{ ($pengaturans['margin_kertas'] ?? 'standar') === 'lebar' ? 'selected' : '' }}>Lebar (Kiri 3cm / Map Berkas)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Batas tepi naskah surat dinas.</p>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- BAGIAN 2: Cadangan & Pemulihan Database (Backup & Restore) -->
        <div class="bg-white rounded-xl border border-slate-100 p-6 space-y-6" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-emerald-50 text-[#157347]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </span>
                        <span>2. Cadangan &amp; Pemulihan Database (Backup &amp; Restore)</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Kelola cadangan data harian sistem dan pulihkan database saat diperlukan.
                    </p>
                </div>
                <span class="px-3 py-1 bg-emerald-50 text-[#157347] font-semibold text-xs rounded-full self-start sm:self-auto border border-emerald-200">
                    Hemat Ruang (1 File Terbaru)
                </span>
            </div>

            <!-- Sub-bagian A: Backup Database -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Cadangan Database (Backup)</span>
                </h3>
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
                        <!-- Tombol Backup Sekarang (Timpa Backup Lama) -->
                        <form action="{{ route('admin.pengaturan.backup') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-semibold text-xs rounded-xl transition">
                                <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Perbarui Cadangan</span>
                            </button>
                        </form>

                        <!-- Tombol Unduh File Backup Terbaru -->
                        <a href="{{ route('admin.pengaturan.backup.download') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl shadow-sm transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh Cadangan</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Sub-bagian B: Pemulihan Database (Restore) -->
            <div class="border-t border-slate-100 pt-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Pemulihan Database (Restore)</span>
                    </h3>
                </div>

                <!-- Alert Peringatan Restore -->
                <div class="p-4 bg-amber-50/80 border border-amber-200 rounded-xl flex items-start gap-3 text-xs text-amber-900 leading-relaxed">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <strong class="font-bold text-amber-950">PERINGATAN PENTING:</strong> Tindakan pemulihan (restore) akan <strong>menimpa seluruh database</strong> dengan data dari berkas cadangan. Disarankan mengunduh cadangan terkini sebelum melanjutkan.
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Opsi 1: Unggah File Backup (.zip / .sql) -->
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
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-semibold text-xs rounded-xl transition">
                                <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                <span>Pulihkan dari File Unggahan</span>
                            </button>
                        </form>
                    </div>

                    <!-- Opsi 2: Pulihkan dari Backup Server Terbaru -->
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
                                <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Pulihkan Cadangan Server</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
