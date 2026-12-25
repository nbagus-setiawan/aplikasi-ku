<x-app-layout>
    @section('title', 'Detail Surat Masuk #' . $suratMasuk->no_agenda)

    <div class="max-w-5xl mx-auto space-y-5 pb-10">
        <!-- Top Navigation & Action Buttons -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-masuk.index') }}" class="hover:text-[#157347] transition">Surat Masuk</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Agenda #{{ $suratMasuk->no_agenda }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Surat Masuk #{{ $suratMasuk->no_agenda }}</h1>
                    @if ($suratMasuk->status_disposisi === 'baru')
                        <span class="px-2.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 font-semibold rounded-full text-xs">Baru</span>
                    @elseif ($suratMasuk->status_disposisi === 'diproses')
                        <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-full text-xs">Diproses</span>
                    @else
                        <span class="px-2.5 py-0.5 bg-[#eef7f2] text-[#0f5132] border border-[#157347]/20 font-semibold rounded-full text-xs">Selesai</span>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.surat-masuk.edit', $suratMasuk) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs sm:text-sm font-semibold rounded-xl border border-amber-200 transition active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Ubah Data</span>
                </a>

                <form method="POST" action="{{ route('admin.surat-masuk.destroy', $suratMasuk) }}"
                      data-konfirmasi="Apakah Anda yakin ingin menghapus surat masuk ini?"
                      data-judul="Hapus Surat Masuk"
                      data-tombol="Ya, Hapus Surat">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs sm:text-sm font-semibold rounded-xl border border-rose-200 transition active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus</span>
                    </button>
                </form>

                <a href="{{ route('admin.surat-masuk.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-xs transition active:scale-[0.98]">
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        <!-- Detail Data Surat -->
        <div class="bg-white rounded-xl overflow-hidden"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div class="px-5 sm:px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="font-bold text-xs text-slate-700 uppercase tracking-wider">Informasi Dokumen Surat Masuk</span>
                    <span class="text-xs font-mono font-semibold text-[#0f5132] bg-[#eef7f2] px-2.5 py-1 rounded-lg tabular-nums">
                        Agenda: #{{ $suratMasuk->no_agenda }}
                    </span>
                </div>
                @if ($suratMasuk->kode_verifikasi)
                    <div class="flex items-center gap-2.5 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs">
                        @if (!empty($qrCodeDataUri))
                            <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi" class="w-9 h-9 rounded border border-slate-100" />
                        @endif
                        <div class="leading-tight">
                            <span class="block text-[10px] text-slate-400 font-semibold uppercase">Kode Verifikasi QR</span>
                            <span class="text-[#0f5132] font-mono text-xs font-bold">{{ $suratMasuk->kode_verifikasi }}</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="p-5 sm:p-7 grid grid-cols-1 md:grid-cols-2 gap-5 text-xs sm:text-sm">
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Nomor Agenda Surat</span>
                    <span class="block text-base font-bold text-[#0f5132] mt-0.5 tabular-nums">#{{ $suratMasuk->no_agenda }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Nomor Surat Asal</span>
                    <span class="block text-base font-mono font-bold text-slate-900 mt-0.5">{{ $suratMasuk->no_surat }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Pengirim / Instansi Asal</span>
                    <span class="block text-sm font-bold text-slate-900 mt-0.5">{{ $suratMasuk->pengirim }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Keterangan Lampiran</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">{{ $suratMasuk->lampiran_teks ?: '- (Tidak Ada)' }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Tempat &amp; Tanggal Surat</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">{{ $suratMasuk->tempat_surat ?: 'Putak' }}, {{ $suratMasuk->formatted_tgl_surat }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Tanggal Diterima Sekretariat</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">{{ $suratMasuk->formatted_tgl_diterima }}</span>
                </div>
                <div class="md:col-span-2 pt-3 border-t border-slate-100">
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Perihal Dokumen</span>
                    <p class="text-sm sm:text-base font-bold text-slate-900 mt-1 leading-relaxed">{{ $suratMasuk->perihal }}</p>
                </div>

                <!-- Dokumen Surat Masuk Asli -->
                <div class="md:col-span-2 space-y-3 pt-4 border-t border-slate-100">
                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">Berkas Dokumen Surat Masuk Asli</span>
                    @if ($suratMasuk->file)
                        @php
                            $extFile = strtolower(pathinfo($suratMasuk->file, PATHINFO_EXTENSION));
                            $isImage = in_array($extFile, ['png', 'jpg', 'jpeg', 'webp']);
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 p-4 bg-slate-50/80 rounded-xl border border-slate-200/70">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ basename($suratMasuk->file) }}</p>
                                    <p class="text-[11px] text-slate-500">Berkas surat masuk tersimpan asli di sistem</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ asset('storage/' . $suratMasuk->file) }}" target="_blank"
                                   class="px-4 py-2 bg-[#157347] hover:bg-[#0f5132] text-white text-xs font-semibold rounded-xl transition shadow-xs">
                                    Buka Dokumen Asli
                                </a>
                                @if ($suratMasuk->file_surat_asli && $suratMasuk->file_surat_asli !== $suratMasuk->file)
                                    <a href="{{ asset('storage/' . $suratMasuk->file_surat_asli) }}" download
                                       class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold rounded-xl transition">
                                        Unduh File Word Asli (.docx)
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($isImage)
                            <div class="p-3 bg-slate-100/80 rounded-xl border border-slate-200 flex justify-center">
                                <img src="{{ asset('storage/' . $suratMasuk->file) }}" alt="Dokumen Surat Masuk Asli" class="max-h-[750px] w-auto rounded-lg shadow-xs bg-white" />
                            </div>
                        @elseif ($extFile === 'pdf')
                            <div class="w-full h-[650px] rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <iframe src="{{ asset('storage/' . $suratMasuk->file) }}" class="w-full h-full" title="Dokumen Surat Masuk Asli"></iframe>
                            </div>
                        @endif
                    @else
                        <p class="text-slate-400 italic text-xs">Tidak ada berkas surat masuk yang diunggah.</p>
                    @endif
                </div>

                <div class="md:col-span-2 pt-3">
                    <x-galeri-lampiran :model="$suratMasuk" type="surat-masuk" title="Galeri & Berkas Lampiran Surat Masuk" />
                </div>
            </div>

            <div class="px-5 sm:px-7 py-3 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500">
                Dicatat oleh: <span class="font-semibold text-slate-700">{{ $suratMasuk->user ? $suratMasuk->user->name : 'Sekretaris' }}</span> &bull; {{ $suratMasuk->created_at->format('d-m-Y H:i') }} WIB
            </div>
        </div>

        <!-- Disposisi Pimpinan -->
        <div class="bg-white rounded-xl p-5 sm:p-7 space-y-4"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div class="flex items-center gap-3 pb-3.5 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Disposisi &amp; Instruksi Tindak Lanjut</h2>
                    <p class="text-xs text-slate-500">Instruksi pimpinan pondok dan pembagian tugas divisi atas surat masuk ini.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.surat-masuk.disposisi', $suratMasuk) }}" class="space-y-4 pt-1">
                @csrf
                @method('PATCH')

                <div>
                    <label for="status_disposisi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Status Disposisi <span class="text-rose-500">*</span>
                    </label>
                    <select name="status_disposisi" id="status_disposisi" required
                            class="w-full sm:w-64 text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 font-medium">
                        <option value="baru" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'baru' ? 'selected' : '' }}>Baru</option>
                        <option value="diproses" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'diproses' ? 'selected' : '' }}>Diproses</option>
                        <option value="selesai" {{ old('status_disposisi', $suratMasuk->status_disposisi) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>

                <div>
                    <label for="disposisi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Catatan Disposisi / Instruksi Tindak Lanjut
                    </label>
                    <textarea name="disposisi" id="disposisi" rows="4"
                              placeholder="Ketik instruksi tindak lanjut pimpinan atau pembagian tugas divisi..."
                              class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 leading-relaxed">{{ old('disposisi', $suratMasuk->disposisi) }}</textarea>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Perbarui Disposisi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
