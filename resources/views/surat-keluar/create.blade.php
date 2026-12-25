<x-app-layout>
    @section('title', 'Upload & Terbitkan Surat Keluar')

    <div class="space-y-5 pb-10" x-data="suratKeluarCreateForm()">
        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-keluar.index') }}" class="hover:text-[#157347] transition">Surat Keluar</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Buat Baru</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Upload &amp; Terbitkan Surat Keluar</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Unggah dokumen surat (PDF, Word, atau Gambar), lengkapi rincian surat, dan dapatkan kode verifikasi QR resmi.
                </p>
            </div>
            <a href="{{ route('admin.surat-keluar.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-xs transition shrink-0 self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                <span>Kembali</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs space-y-1">
                <div class="font-bold">Gagal menerbitkan surat:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-show="errorMsg" x-cloak class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs font-semibold flex items-center justify-between">
            <span x-text="errorMsg"></span>
            <button type="button" @click="errorMsg = ''" class="text-rose-600 font-bold">✕</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- KOLOM KIRI / UTAMA (8 KOLOM) -->
            <div class="lg:col-span-8 space-y-5">
                <form method="POST" action="{{ route('admin.surat-keluar.store') }}" enctype="multipart/form-data" id="formUploadSurat" class="space-y-5">
                    @csrf
                    <input type="hidden" name="aksi_simpan" value="terbitkan_word">
                    <input type="hidden" name="kode_verifikasi" :value="kodeVerifikasi">
                    <input type="hidden" name="nama_penandatangan" value="-">
                    <input type="hidden" name="jabatan_penandatangan" value="-">

                    <!-- TAHAP 1: UPLOAD SURAT ANDA -->
                    <div class="bg-white rounded-xl p-5 sm:p-6 space-y-4 transition"
                         :style="uploadBerhasil ? 'box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;' : 'box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;'">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold"
                                      :class="uploadBerhasil ? 'bg-[#157347] text-white' : 'bg-[#eef7f2] text-[#157347]'">
                                    1
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Upload Berkas Surat (PDF / Word / Foto)</h2>
                                    <p class="text-[11px] text-slate-500">Pilih berkas surat yang akan diterbitkan dan ditempel QR Code verifikasi pada footer dokumen</p>
                                </div>
                            </div>
                            <span x-show="uploadBerhasil" x-cloak class="px-2.5 py-1 bg-[#eef7f2] text-[#0f5132] rounded-full text-xs font-semibold flex items-center gap-1">
                                &check; Berhasil Diupload
                            </span>
                        </div>

                        <label class="block cursor-pointer border-2 border-dashed rounded-xl p-6 sm:p-8 text-center transition"
                               :class="uploadBerhasil ? 'border-[#157347]/40 bg-[#eef7f2]/40' : 'border-slate-200 hover:border-[#157347]/60 bg-slate-50/70 hover:bg-[#eef7f2]/25'">
                            <input type="file" name="file_surat_asli[]" multiple accept=".docx,.doc,.pdf,.jpg,.jpeg,.png" required class="hidden" @change="handleFileSurat($event)">
                            <div class="space-y-2.5">
                                <div class="w-12 h-12 mx-auto rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                </div>
                                <div x-show="selectedMainFiles.length === 0" class="text-sm font-bold text-slate-800">
                                    Klik untuk memilih berkas Surat Keluar (<span class="text-[#157347]">bisa pilih banyak berkas sekaligus</span>)
                                </div>
                                <p x-show="selectedMainFiles.length === 0" class="text-xs text-slate-500">
                                    Tahan tombol <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px] font-semibold text-slate-700">Ctrl</kbd> atau <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px] font-semibold text-slate-700">Shift</kbd> untuk memilih berkas surat utama dan lampiran sekaligus.
                                </p>

                                <div x-show="selectedMainFiles.length === 0" class="flex flex-wrap items-center justify-center gap-1.5 pt-1">
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.DOCX</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.PDF</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.JPG / .PNG</span>
                                </div>

                                <div x-show="selectedMainFiles.length > 0" x-cloak class="pt-2 text-left max-w-xl mx-auto space-y-2" @click.stop>
                                    <div class="text-xs font-bold text-[#0f5132] flex flex-wrap items-center justify-between gap-1">
                                        <span x-text="selectedMainFiles.length + ' Berkas Dipilih:'"></span>
                                        <span class="text-[11px] text-slate-500 font-normal">Berkas pertama sebagai surat utama, berikutnya jadi lampiran</span>
                                    </div>
                                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                        <template x-for="(item, idx) in selectedMainFiles" :key="idx">
                                            <div class="flex items-center justify-between p-2.5 rounded-xl border text-xs"
                                                 :class="item.isMain ? 'bg-[#eef7f2] border-[#157347]/25 text-[#0f5132] font-semibold' : 'bg-white border-slate-200 text-slate-700 font-medium'">
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase shrink-0"
                                                          :class="item.isMain ? 'bg-[#157347] text-white' : 'bg-slate-600 text-white'"
                                                          x-text="item.isMain ? 'Dokumen Surat' : 'Lampiran #' + idx"></span>
                                                    <span class="truncate" x-text="item.name"></span>
                                                </div>
                                                <span class="text-[11px] text-slate-500 shrink-0 ml-2 tabular-nums" x-text="item.size"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500" x-show="!uploadBerhasil">
                                    Setelah berkas dipilih, formulir rincian surat akan otomatis muncul di bawah.
                                </p>
                                <p class="text-xs text-[#157347] font-semibold" x-show="uploadBerhasil" x-cloak>
                                    Berkas siap. Silakan lengkapi informasi surat pada formulir di bawah.
                                </p>
                            </div>
                        </label>
                    </div>

                    <!-- TAHAP 2: FORMULIR INPUT MANUAL -->
                    <div x-show="uploadBerhasil" x-cloak class="bg-white rounded-xl p-5 sm:p-6 space-y-5 transition"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-[#157347] text-white flex items-center justify-center text-xs font-bold">
                                    2
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Rincian Informasi Dokumen Surat</h2>
                                    <p class="text-[11px] text-slate-500">Silakan isi formulir secara manual sesuai isi surat Anda</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 bg-[#eef7f2] px-3 py-1.5 rounded-xl">
                                <span class="text-[10px] text-[#0f5132] font-semibold uppercase tracking-wider">Kode QR:</span>
                                <strong class="font-mono text-xs text-[#0f5132]" x-text="kodeVerifikasi"></strong>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="sm:col-span-2 space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <div class="flex items-center justify-between">
                                    <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                        1. Jenis Surat <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[10px] text-[#157347] font-semibold">Ketik Manual / Pilih Rekomendasi</span>
                                </div>
                                <input type="text" name="jenis_surat" list="list-jenis-surat-keluar" x-model="formData.jenis_surat" required
                                       placeholder="Ketik jenis surat (contoh: Surat Permohonan, Surat Undangan, Surat Tugas, dll)..."
                                       class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3 bg-white" />
                                <datalist id="list-jenis-surat-keluar">
                                    @foreach($kategoriList as $kat)
                                        <option value="{{ $kat->nama }}">{{ $kat->nama }} ({{ $kat->kode }})</option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div class="sm:col-span-2 space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                    2. Perihal Surat <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="perihal" x-model="formData.perihal" required
                                       placeholder="Masukkan perihal surat..."
                                       class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3 bg-white" />
                            </div>

                            <div class="sm:col-span-2 space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                    3. Tujuan Surat (Kepada Yth.) <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="tujuan" x-model="formData.tujuan" required
                                       placeholder="Contoh: Kepala Kantor Kemenag / Wali Santri / Instansi..."
                                       class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3 bg-white" />
                            </div>

                            <div class="sm:col-span-2 space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                        4. Nomor Surat (Manual)
                                    </label>
                                    <span class="text-[10px] text-[#157347] font-semibold">Ketik angka urut (misal: 001) atau nomor lengkap</span>
                                </div>
                                <input type="text" name="no_surat_manual" x-model="formData.no_surat"
                                       placeholder="Contoh: 001 atau 001/SPm.01/AF-PA/X/2026 (kosongkan jika ingin nomor otomatis)"
                                       class="w-full font-mono text-xs font-bold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3 bg-white" />
                            </div>

                            <div class="space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                    5. Keterangan Lampiran
                                </label>
                                <input type="text" name="lampiran_teks" x-model="formData.lampiran_teks"
                                       placeholder="Contoh: - atau 1 Lembar / 1 Berkas"
                                       class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5 bg-white" />
                                <div class="flex flex-wrap items-center gap-1 pt-1">
                                    <button type="button" @click="setLampiranCepat('-')" class="px-2 py-0.5 rounded border text-[10px] font-semibold bg-white text-slate-700 hover:bg-slate-100 border-slate-200">Tanpa (-)</button>
                                    <button type="button" @click="setLampiranCepat('1 Lembar')" class="px-2 py-0.5 rounded border text-[10px] font-semibold bg-[#eef7f2] text-[#0f5132] hover:bg-[#d8eee2] border-[#157347]/20">1 Lembar</button>
                                    <button type="button" @click="setLampiranCepat('2 Lembar')" class="px-2 py-0.5 rounded border text-[10px] font-semibold bg-[#eef7f2] text-[#0f5132] hover:bg-[#d8eee2] border-[#157347]/20">2 Lembar</button>
                                    <button type="button" @click="setLampiranCepat('1 Berkas')" class="px-2 py-0.5 rounded border text-[10px] font-semibold bg-[#eef7f2] text-[#0f5132] hover:bg-[#d8eee2] border-[#157347]/20">1 Berkas</button>
                                </div>
                            </div>

                            <div class="space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                    6. Status Dokumen Surat
                                </label>
                                <select name="status" x-model="formData.status"
                                        class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5 bg-white">
                                    <option value="final">Final (Terkunci &amp; Diberi QR Code Resmi)</option>
                                    <option value="draft">Draft (Konsep Sementara)</option>
                                    <option value="terkirim">Terkirim (Sudah Didistribusikan)</option>
                                </select>
                                <p class="text-[10px] text-slate-500">Pilih status penerbitan dokumen surat keluar ini.</p>
                            </div>

                            <div class="sm:col-span-2 space-y-1.5 p-3.5 bg-slate-50/70 rounded-xl border border-slate-100">
                                <label class="block text-slate-700 font-semibold text-[11px] uppercase tracking-wider">
                                    7. Tempat &amp; Tanggal Surat
                                </label>
                                <div class="grid grid-cols-2 gap-3">
                                    <input type="text" name="tempat_surat" x-model="formData.tempat_surat" placeholder="Tempat (Putak)"
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5 bg-white" />
                                    <input type="date" name="tgl_surat" x-model="formData.tgl_surat"
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5 bg-white" />
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <x-multi-file-upload
                                    label="8. Berkas Lampiran Tambahan (Multi-File - Opsional)"
                                    hint="Bisa pilih atau drag banyak berkas sekaligus (Tahan Ctrl / Shift). Format: PDF, Word, atau Gambar (Maks 10 MB per berkas)."
                                />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                            <a href="{{ route('admin.surat-keluar.index') }}" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold transition">
                                Batal
                            </a>
                            <button type="button" @click="lanjutKonfirmasi()"
                                    class="px-5 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white rounded-xl text-xs sm:text-sm font-semibold shadow-xs transition flex items-center gap-1.5">
                                <span>&check; Simpan &amp; Terbitkan Surat</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- KOLOM KANAN: PANEL PANDUAN & INFO QR (4 KOLOM) -->
            <div class="lg:col-span-4 space-y-4">
                <!-- Kartu Preview Kode Verifikasi QR -->
                <div class="bg-white rounded-xl p-5 space-y-3"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-800">Identitas Verifikasi QR</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#eef7f2] text-[#0f5132]">Otomatis</span>
                    </div>
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                        @if (!empty($qrPreviewDataUri))
                            <img src="{{ $qrPreviewDataUri }}" alt="QR Preview" class="w-14 h-14 rounded-lg border border-slate-200 bg-white p-1 shrink-0" />
                        @else
                            <div class="w-12 h-12 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <span class="block text-[10.5px] text-slate-400 font-semibold uppercase">Kode Verifikasi</span>
                            <span class="block font-mono text-sm font-bold text-[#0f5132] truncate" x-text="kodeVerifikasi || '-'"></span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Tertanam otomatis di footer dokumen</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu Alur Penerbitan -->
                <div class="bg-white rounded-xl p-5 space-y-3.5"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Alur Penerbitan Surat</h3>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0"
                                  :class="uploadBerhasil ? 'bg-[#157347] text-white' : 'bg-[#eef7f2] text-[#157347]'">1</span>
                            <div>
                                <p class="font-semibold text-slate-800">Unggah Berkas Utama</p>
                                <p class="text-[11px] text-slate-500">Pilih file surat (.docx, .pdf, atau foto). File tambahan otomatis jadi lampiran.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0"
                                  :class="uploadBerhasil ? 'bg-[#eef7f2] text-[#157347]' : 'bg-slate-100 text-slate-500'">2</span>
                            <div>
                                <p class="font-semibold text-slate-800">Lengkapi Rincian Surat</p>
                                <p class="text-[11px] text-slate-500">Isi jenis surat, perihal, tujuan, dan nomor urut (atau biarkan otomatis).</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center text-[11px] font-bold shrink-0">3</span>
                            <div>
                                <p class="font-semibold text-slate-800">Terbitkan &amp; Verifikasi QR</p>
                                <p class="text-[11px] text-slate-500">Dokumen siap diunduh sebagai PDF/Word ber-QR Code resmi pesantren.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- POP-UP KONFIRMASI PENERBITAN DOKUMEN -->
        <div x-show="showConfirmModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-5 shadow-2xl border border-slate-100" @click.away="if (!isSubmitting) showConfirmModal = false">
                <div class="text-center space-y-2">
                    @if (!empty($qrPreviewDataUri))
                        <div class="inline-flex flex-col items-center p-2.5 bg-white rounded-xl border border-slate-200 shadow-xs mx-auto">
                            <img src="{{ $qrPreviewDataUri }}" alt="QR Code Verifikasi" class="w-20 h-20" />
                            <span class="text-[10px] font-mono font-bold text-[#0f5132] mt-1">Kode: <span x-text="kodeVerifikasi"></span></span>
                        </div>
                    @else
                        <div class="w-12 h-12 mx-auto rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                    @endif
                    <h3 class="text-base font-bold text-slate-900">
                        Konfirmasi Penerbitan Surat Keluar
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Pastikan seluruh rincian informasi di bawah sudah sesuai sebelum disimpan ke sistem.
                    </p>
                </div>

                <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/70 space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Jenis Surat</span>
                        <span class="font-semibold text-[#0f5132] text-right" x-text="formData.jenis_surat || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Perihal</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="formData.perihal || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tujuan</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="formData.tujuan || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">No. Surat</span>
                        <span class="font-mono font-bold text-slate-900 text-right" x-text="formData.no_surat || '(Otomatis oleh sistem)'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Lampiran</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="formData.lampiran_teks || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status</span>
                        <span class="font-bold text-[#157347] uppercase text-right" x-text="formData.status"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tempat, Tgl</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="(formData.tempat_surat || 'Putak') + ', ' + formData.tgl_surat"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Kode Verifikasi</span>
                        <span class="font-mono font-bold text-[#157347] text-right" x-text="kodeVerifikasi"></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-1">
                    <button type="button" @click="showConfirmModal = false" :disabled="isSubmitting"
                            class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold transition">
                        Periksa Kembali
                    </button>
                    <button type="button" @click="terbitkanSekarang()" :disabled="isSubmitting"
                            class="px-5 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white rounded-xl text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                        <span x-show="!isSubmitting">&check; Ya, Simpan &amp; Terbitkan</span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        window.suratKeluarCreateForm = function () {
            return {
                uploadBerhasil: false,
                fileSuratName: '',
                selectedMainFiles: [],
                fileLampiranName: '',
                errorMsg: '',
                kategoriList: {{ Js::from($kategoriList->map(fn($k) => ['nama' => $k->nama, 'kode' => $k->kode])) }},
                kodeVerifikasi: '{{ $suggestedKode ?? '' }}',
                showConfirmModal: false,
                isSubmitting: false,
                formData: {
                    jenis_surat: '',
                    perihal: '',
                    tujuan: '',
                    no_surat: '',
                    lampiran_teks: '-',
                    status: 'final',
                    tempat_surat: 'Putak',
                    tgl_surat: '{{ date('Y-m-d') }}'
                },
                handleFileSurat(event) {
                    const files = Array.from(event.target.files || []);
                    if (files.length === 0) return;
                    const file = files[0];
                    this.errorMsg = '';
                    this.selectedMainFiles = files.map((f, idx) => ({
                        name: f.name,
                        size: (f.size / 1024).toFixed(1) + ' KB',
                        isMain: idx === 0
                    }));
                    this.fileSuratName = files.length === 1
                        ? file.name
                        : file.name + ' (+ ' + (files.length - 1) + ' berkas lampiran)';
                    this.uploadBerhasil = true;
                },
                handleFileLampiran(event) {
                    const files = event.target.files;
                    if (!files || files.length === 0) return;
                    if (files.length === 1) {
                        this.fileLampiranName = files[0].name;
                    } else {
                        this.fileLampiranName = files.length + ' berkas lampiran dipilih (' + files[0].name + ', dst)';
                    }
                },
                setLampiranCepat(val) {
                    this.formData.lampiran_teks = val;
                },
                lanjutKonfirmasi() {
                    if (!this.fileSuratName) {
                        this.errorMsg = 'Silakan upload file surat (PDF, Word, atau Gambar) terlebih dahulu.';
                        return;
                    }
                    if (!this.formData.jenis_surat.trim()) {
                        this.errorMsg = 'Jenis surat wajib diisi.';
                        return;
                    }
                    if (!this.formData.perihal.trim()) {
                        this.errorMsg = 'Perihal surat wajib diisi.';
                        return;
                    }
                    if (!this.formData.tujuan.trim()) {
                        this.errorMsg = 'Tujuan surat wajib diisi.';
                        return;
                    }
                    const rawLamp = (this.formData.lampiran_teks || '').trim().toLowerCase();
                    const lampAktif = rawLamp !== '' && !['-', '0', 'nihil', 'tidak ada', 'tanpa lampiran'].includes(rawLamp);
                    const lampInput = document.querySelector('input[name="lampiran_berkas[]"]');
                    const hasExtraLamp = this.selectedMainFiles.length > 1 || (lampInput && lampInput.files && lampInput.files.length > 0);
                    if (lampAktif && !hasExtraLamp) {
                        this.errorMsg = 'Lampiran diaktifkan: wajib mengunggah minimal 1 berkas lampiran.';
                        return;
                    }
                    this.errorMsg = '';
                    this.showConfirmModal = true;
                },
                terbitkanSekarang() {
                    this.isSubmitting = true;
                    document.getElementById('formUploadSurat').submit();
                }
            };
        };
    </script>
    @endpush
</x-app-layout>
