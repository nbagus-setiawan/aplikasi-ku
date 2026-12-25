<x-app-layout>
    @section('title', 'Ubah Surat Masuk')

    <div class="max-w-5xl mx-auto space-y-5 pb-10">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-masuk.index') }}" class="hover:text-[#157347] transition">Surat Masuk</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Ubah #{{ $suratMasuk->no_agenda }}</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Ubah Surat Masuk #{{ $suratMasuk->no_agenda }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Perbarui rincian naskah surat masuk, status disposisi pimpinan, atau berkas pindaian.</p>
            </div>
            <a href="{{ route('admin.surat-masuk.show', $suratMasuk) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-xs transition self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Detail</span>
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-xl p-5 sm:p-8"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <form method="POST" action="{{ route('admin.surat-masuk.update', $suratMasuk) }}" enctype="multipart/form-data" class="space-y-8">
                @csrf
                @method('PUT')

                <!-- SEKSI 1: NOMOR AGENDA & DATA SURAT ASAL -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                        <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-[#eef7f2] text-[#157347] text-xs font-bold">1</span>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Nomor Agenda &amp; Asal Surat</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 bg-slate-50/70 p-4 sm:p-5 rounded-xl border border-slate-100">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nomor Agenda (Baku)
                            </label>
                            <input type="text" value="{{ $suratMasuk->no_agenda }}" disabled
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-100 text-slate-700 font-bold font-mono py-2.5 px-3.5 cursor-not-allowed" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Nomor urut agenda buku surat masuk.</p>
                        </div>

                        <div>
                            <label for="no_surat" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Nomor Surat Asal <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="no_surat" id="no_surat" value="{{ old('no_surat', $suratMasuk->no_surat) }}" required
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Nomor dari instansi/lembaga pengirim.</p>
                            @error('no_surat')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="pengirim" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Pengirim / Instansi Asal <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="pengirim" id="pengirim" value="{{ old('pengirim', $suratMasuk->pengirim) }}" required
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Lembaga asal pembuat surat.</p>
                            @error('pengirim')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- SEKSI 2: TANGGAL & KLASIFIKASI -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                        <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-[#eef7f2] text-[#157347] text-xs font-bold">2</span>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Tanggal, Tempat &amp; Klasifikasi Surat</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 p-4 sm:p-5 rounded-xl border border-slate-100 bg-slate-50/40">
                        <div>
                            <label for="tempat_surat" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Kota / Tempat Asal
                            </label>
                            <input type="text" name="tempat_surat" id="tempat_surat"
                                   value="{{ old('tempat_surat', $suratMasuk->tempat_surat ?: 'Putak') }}"
                                   placeholder="Contoh: Putak, Muara Enim"
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Kota penetapan surat asal.</p>
                            @error('tempat_surat')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tgl_surat" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Tanggal Surat Asal <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tgl_surat" id="tgl_surat"
                                   value="{{ old('tgl_surat', $suratMasuk->tgl_surat ? $suratMasuk->tgl_surat->format('Y-m-d') : '') }}" required
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Tanggal pada naskah asal.</p>
                            @error('tgl_surat')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tgl_diterima" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Tanggal Diterima <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tgl_diterima" id="tgl_diterima"
                                   value="{{ old('tgl_diterima', $suratMasuk->tgl_diterima ? $suratMasuk->tgl_diterima->format('Y-m-d') : '') }}" required
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Waktu surat tiba di sekretariat.</p>
                            @error('tgl_diterima')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <x-kategori-surat-select
                                :kategori-list="$kategoriList"
                                :selected-id="old('kategori_id', $suratMasuk->kategori_id)"
                                :required="false"
                                label="Jenis / Kategori Surat"
                                helper-text="Klasifikasi arsip surat masuk (opsional)."
                            />
                            @error('kategori_id')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- SEKSI 3: PERIHAL & LAMPIRAN -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                        <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-[#eef7f2] text-[#157347] text-xs font-bold">3</span>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Perihal &amp; Keterangan Lampiran</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 p-4 sm:p-5 rounded-xl border border-slate-100 bg-slate-50/40">
                        <div class="md:col-span-2">
                            <label for="perihal" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Perihal Surat <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="perihal" id="perihal" value="{{ old('perihal', $suratMasuk->perihal) }}" required
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Ringkasan maksud isi surat yang diterima.</p>
                            @error('perihal')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="lampiran_teks" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Keterangan Lampiran
                            </label>
                            <input type="text" name="lampiran_teks" id="lampiran_teks" value="{{ old('lampiran_teks', $suratMasuk->lampiran_teks ?: '-') }}"
                                   placeholder="Contoh: 1 Berkas / 1 Lembar / -"
                                   class="w-full text-sm rounded-xl bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5" />
                            <p class="text-[11px] text-slate-500 mt-1.5">Rincian teks lampiran pada naskah asal.</p>
                            @error('lampiran_teks')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- SEKSI 4: STATUS DISPOSISI & BERKAS DOKUMEN -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-2.5 border-b border-slate-100">
                        <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-[#eef7f2] text-[#157347] text-xs font-bold">4</span>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">Disposisi &amp; Berkas Dokumen</h3>
                    </div>

                    <div class="bg-slate-50/70 p-4 sm:p-5 rounded-xl border border-slate-100 space-y-5">
                        <div>
                            <label for="status_disposisi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Status Tindak Lanjut Disposisi <span class="text-rose-500">*</span>
                            </label>
                            <select name="status_disposisi" id="status_disposisi" required
                                    class="w-full max-w-md text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]/20 py-2.5 px-3.5">
                                <option value="baru" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'baru' ? 'selected' : '' }}>Baru (Belum Ditindaklanjuti)</option>
                                <option value="diproses" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'diproses' ? 'selected' : '' }}>Diproses (Sedang Berjalan)</option>
                                <option value="selesai" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'selesai' ? 'selected' : '' }}>Selesai (Sudah Tuntas)</option>
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1.5">Tentukan tahapan tindak lanjut surat.</p>
                            @error('status_disposisi')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-slate-200/70">
                            <div>
                                <label for="file" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Ganti Berkas Dokumen Surat Asli (Opsional)
                                </label>
                                @if ($suratMasuk->file)
                                    <div class="mb-2 p-2.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 flex items-center justify-between">
                                        <span class="flex items-center gap-1.5 min-w-0">
                                            <svg class="w-4 h-4 text-[#157347] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                            <span class="truncate max-w-[200px]">Dokumen: <strong>{{ basename($suratMasuk->file) }}</strong></span>
                                        </span>
                                        <a href="{{ asset('storage/' . $suratMasuk->file) }}" target="_blank" class="text-[#157347] font-semibold hover:underline shrink-0">
                                            Lihat &rarr;
                                        </a>
                                    </div>
                                @endif
                                <input type="file" name="file" id="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                       class="w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#eef7f2] file:text-[#0f5132] hover:file:bg-[#d8eee2] border border-slate-200 rounded-xl cursor-pointer bg-white" />
                                <p class="text-[11px] text-slate-500 mt-1.5">Format: PDF, JPG, PNG, DOCX (Maks 5 MB).</p>
                                @error('file')
                                    <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="file_lampiran" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Ganti Berkas Lampiran Tambahan (Opsional)
                                </label>
                                @if ($suratMasuk->file_lampiran)
                                    <div class="mb-2 p-2.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 flex items-center justify-between">
                                        <span class="flex items-center gap-1.5 min-w-0">
                                            <svg class="w-4 h-4 text-[#157347] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                            <span class="truncate max-w-[200px]">Lampiran: <strong>{{ basename($suratMasuk->file_lampiran) }}</strong></span>
                                        </span>
                                        <a href="{{ asset('storage/' . $suratMasuk->file_lampiran) }}" target="_blank" class="text-[#157347] font-semibold hover:underline shrink-0">
                                            Lihat &rarr;
                                        </a>
                                    </div>
                                @endif
                                <input type="file" name="file_lampiran" id="file_lampiran" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                       class="w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-200 rounded-xl cursor-pointer bg-white" />
                                <p class="text-[11px] text-slate-500 mt-1.5">Berkas tambahan seperti jadwal/lampiran (Maks 5 MB).</p>
                                @error('file_lampiran')
                                    <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200/70">
                            <x-multi-file-upload
                                label="Tambah Berkas Lampiran Baru (Bisa Pilih Banyak Sekaligus)"
                                hint="Pilih atau seret banyak berkas sekaligus (PDF, Word, atau Gambar). File yang dipilih akan ditambahkan ke galeri lampiran surat."
                            />
                        </div>

                        <div>
                            <label for="disposisi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Catatan / Instruksi Disposisi Pimpinan
                            </label>
                            <textarea name="disposisi" id="disposisi" rows="3"
                                      class="w-full text-sm rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 bg-white py-2.5 px-3.5">{{ old('disposisi', $suratMasuk->disposisi) }}</textarea>
                            <p class="text-[11px] text-slate-500 mt-1.5">Petunjuk tertulis dari pimpinan pondok terkait disposisi surat.</p>
                            @error('disposisi')
                                <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- FOOTER TOMBOL AKSI -->
                <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-100">
                    <a href="{{ route('admin.surat-masuk.show', $suratMasuk) }}"
                       class="px-5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-sm rounded-xl transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
