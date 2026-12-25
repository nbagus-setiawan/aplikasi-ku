<x-app-layout>
    @section('title', 'Detail Surat Keluar ' . $suratKeluar->no_surat)

    <div class="max-w-5xl mx-auto space-y-6 pb-12"
         x-data="{
             modalDigital: false,
             modalBasah: false,
             modalUnduh: false,
             unduhFormat: 'pdf',
             unduhNamaFormat: 'PDF Resmi',
             unduhUrl: '',
             selectedUrutan: 1,
             konfirmasiUnduh(format, url, nama) {
                 this.unduhFormat = format;
                 this.unduhNamaFormat = nama;
                 this.unduhUrl = url;
                 this.modalUnduh = true;
             },
             eksekusiUnduh() {
                 this.modalUnduh = false;
                 if (this.unduhFormat === 'print') {
                     setTimeout(() => window.print(), 250);
                 } else if (this.unduhUrl) {
                     window.location.href = this.unduhUrl;
                 }
             }
         }">
        <!-- Top Navigation & Action Buttons -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-keluar.index') }}" class="hover:text-[#157347] transition">Surat Keluar</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold font-mono">{{ $suratKeluar->no_surat }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight font-mono">{{ $suratKeluar->no_surat }}</h1>
                    @if ($suratKeluar->status === 'draft')
                        <span class="px-2.5 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 font-semibold rounded-full text-xs">Draft</span>
                    @elseif ($suratKeluar->status === 'final')
                        <span class="px-2.5 py-0.5 bg-[#eef7f2] text-[#0f5132] border border-[#157347]/20 font-semibold rounded-full text-xs">Final (Terkunci)</span>
                    @else
                        <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-full text-xs">Terkirim</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (!empty($suratKeluar->file_surat_asli))
                    <button type="button"
                            @click="konfirmasiUnduh('print', '', 'Cetak / Simpan PDF Asli')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                        <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak PDF</span>
                    </button>
                @else
                    <button type="button"
                            @click="konfirmasiUnduh('pdf', '{{ route('admin.surat-keluar.cetak', [$suratKeluar, 'format' => 'pdf', 'download' => 1]) }}', 'Dokumen PDF Resmi')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                        <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Unduh PDF</span>
                    </button>
                @endif

                <button type="button"
                        @click="konfirmasiUnduh('docx', '{{ route('admin.surat-keluar.cetak', [$suratKeluar, 'format' => 'docx', 'download' => 1]) }}', 'Dokumen Word (.docx)')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] border border-slate-200 hover:border-[#157347]/40 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh Word (.docx)</span>
                </button>

                @if (! $suratKeluar->isFinal())
                    <a href="{{ route('admin.surat-keluar.edit', $suratKeluar) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs sm:text-sm font-semibold rounded-xl border border-amber-200 transition active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Ubah</span>
                    </a>
                @endif

                @if ($suratKeluar->status === 'final')
                    <form method="POST" action="{{ route('admin.surat-keluar.status', $suratKeluar) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="terkirim">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#157347] hover:bg-[#0f5132] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            <span>Tandai Terkirim</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.surat-keluar.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-semibold rounded-xl transition active:scale-[0.98] shadow-xs">
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        <!-- Card Detail Surat -->
        <div class="bg-white rounded-xl overflow-hidden"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div class="px-5 sm:px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <span class="font-bold text-xs text-slate-700 uppercase tracking-wider">Rincian Dokumen Surat Keluar</span>
                <div class="flex items-center gap-2.5 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs">
                    @if (!empty($qrCodeDataUri))
                        <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi" class="w-9 h-9 rounded border border-slate-100" />
                    @endif
                    <div class="normal-case leading-tight">
                        <span class="block text-[10px] text-slate-400 font-semibold uppercase">Kode Verifikasi QR</span>
                        <span class="text-[#0f5132] font-mono text-xs font-bold">{{ $suratKeluar->kode_verifikasi }}</span>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-7 grid grid-cols-1 md:grid-cols-2 gap-5 text-xs sm:text-sm">
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Nomor Surat Baku</span>
                    <span class="block text-base font-mono font-bold text-[#0f5132] mt-0.5">{{ $suratKeluar->no_surat }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Jenis &amp; Kategori Surat</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">
                        {{ $suratKeluar->kategori ? $suratKeluar->kategori->nama . ' (' . $suratKeluar->kategori->kode . ')' : '-' }}
                    </span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Tempat &amp; Tanggal Surat</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">{{ $suratKeluar->tempat_surat ?: 'Putak' }}, {{ $suratKeluar->formatted_tgl_surat }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Lampiran &amp; Kertas</span>
                    <span class="block text-sm font-semibold text-slate-800 mt-0.5">
                        Lampiran: {{ $suratKeluar->lampiran_teks ?: '- (Tidak Ada)' }} &bull; {{ strtoupper($suratKeluar->ukuran_kertas ?? 'A4') }}
                    </span>
                </div>
                <div class="md:col-span-2 pt-3 border-t border-slate-100">
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Tujuan Surat (Kepada Yth)</span>
                    <span class="block text-sm font-bold text-slate-900 mt-0.5">{{ $suratKeluar->tujuan }}</span>
                </div>
                <div class="md:col-span-2">
                    <span class="block text-slate-400 text-[11px] uppercase font-semibold tracking-wider">Perihal Dokumen</span>
                    <span class="block text-sm sm:text-base font-bold text-slate-900 mt-0.5">{{ $suratKeluar->perihal }}</span>
                </div>

                <!-- GALERI BERKAS & LAMPIRAN SURAT KELUAR -->
                <div class="md:col-span-2 pt-3">
                    <x-galeri-lampiran :model="$suratKeluar" type="surat-keluar" title="Galeri & Berkas Lampiran Surat Keluar" />
                </div>

                <!-- PRATINJAU DOKUMEN SURAT RESMI -->
                @php
                    $tampilanGambar = null;
                    $tampilanPdf = null;
                    if (!empty($suratKeluar->file_final)) {
                        $extFin = strtolower(pathinfo($suratKeluar->file_final, PATHINFO_EXTENSION));
                        if (in_array($extFin, ['png', 'jpg', 'jpeg', 'webp'], true) && Storage::disk('public')->exists($suratKeluar->file_final)) {
                            $tampilanGambar = asset('storage/' . $suratKeluar->file_final);
                        } elseif ($extFin === 'pdf' && Storage::disk('public')->exists($suratKeluar->file_final)) {
                            $tampilanPdf = asset('storage/' . $suratKeluar->file_final);
                        }
                    }

                    if (! $tampilanGambar && ! $tampilanPdf && ! empty($suratKeluar->file_surat_asli)) {
                        $matchingPngs = glob(storage_path('app/public/surat-keluar/dokumen-' . $suratKeluar->id . '-*.png')) ?: [];
                        if (! empty($matchingPngs)) {
                            $tampilanGambar = asset('storage/surat-keluar/' . basename($matchingPngs[0]));
                        } else {
                            $matchingPdfs = glob(storage_path('app/public/surat-keluar/asli-pdf-' . $suratKeluar->id . '-*.pdf')) ?: [];
                            if (! empty($matchingPdfs)) {
                                $tampilanPdf = asset('storage/surat-keluar/' . basename($matchingPdfs[0]));
                            }
                        }
                    }
                @endphp
                <div class="md:col-span-2 space-y-4 pt-4 border-t border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#eef7f2] p-3.5 rounded-xl border border-[#157347]/15">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#157347] text-white flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xs sm:text-sm font-bold text-[#0f5132]">Pratinjau Lembar Surat Resmi (Ber-QR Code &amp; Terverifikasi)</h3>
                                <p class="text-[11px] text-[#157347]">Kode Verifikasi: <span class="font-mono font-bold">{{ $suratKeluar->kode_verifikasi }}</span> &bull; Dilengkapi QR Code &amp; tanda tangan</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if (!empty($suratKeluar->file_surat_asli))
                                <button type="button"
                                        @click="konfirmasiUnduh('print', '', 'Cetak / Simpan PDF Asli')"
                                        class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg transition shadow-2xs flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    <span>Cetak PDF</span>
                                </button>
                            @else
                                <button type="button"
                                        @click="konfirmasiUnduh('pdf', '{{ route('admin.surat-keluar.cetak', [$suratKeluar, 'format' => 'pdf', 'download' => 1]) }}', 'Dokumen PDF Resmi')"
                                        class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg transition shadow-2xs flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Unduh PDF</span>
                                </button>
                            @endif
                            <button type="button"
                                    @click="konfirmasiUnduh('docx', '{{ route('admin.surat-keluar.cetak', [$suratKeluar, 'format' => 'docx', 'download' => 1]) }}', 'Dokumen Word (.docx)')"
                                    class="px-3 py-1.5 bg-[#157347] hover:bg-[#0f5132] text-white text-xs font-semibold rounded-lg transition shadow-2xs flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Unduh Word (.docx)</span>
                            </button>
                        </div>
                    </div>

                    <!-- KONTEN LEMBAR SURAT RESMI -->
                    <div class="p-2 sm:p-5 bg-slate-100/80 rounded-xl border border-slate-200 flex justify-center">
                        @if (! empty($suratKeluar->file_surat_asli))
                            <div class="w-full max-w-4xl space-y-3" id="area-dokumen-asli-word">
                                <div id="docx-loading" class="flex flex-col items-center justify-center p-12 space-y-3 bg-white rounded-xl border border-slate-200 shadow-xs">
                                    <div class="w-8 h-8 border-4 border-[#157347] border-t-transparent rounded-full animate-spin"></div>
                                    <div class="text-center">
                                        <p class="text-xs sm:text-sm text-slate-800 font-bold">Memuat Lembar Dokumen Word Asli...</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Menampilkan tata letak naskah asli, kop surat, tabel, dan tanda tangan</p>
                                    </div>
                                </div>
                                <div id="docx-render-target" class="w-full bg-transparent flex justify-center"></div>
                            </div>
                        @elseif ($tampilanGambar)
                            <div class="w-full max-w-3xl bg-white p-3 rounded-xl shadow-md border border-slate-200">
                                <img src="{{ $tampilanGambar }}" alt="Dokumen Surat Resmi {{ $suratKeluar->no_surat }}" class="w-full h-auto rounded-lg mx-auto shadow-xs" />
                            </div>
                        @elseif ($tampilanPdf)
                            <div class="w-full max-w-3xl bg-white rounded-xl shadow-md border border-slate-200 overflow-hidden">
                                <iframe src="{{ $tampilanPdf }}#toolbar=0"
                                        class="w-full h-[850px] border-0"
                                        title="Dokumen Lembar Surat Resmi {{ $suratKeluar->no_surat }}"></iframe>
                            </div>
                        @elseif ($pratinjauSuratHtml)
                            <div class="w-full max-w-3xl bg-white rounded-xl shadow-md border border-slate-200 overflow-hidden">
                                <iframe srcdoc="{!! e($pratinjauSuratHtml) !!}"
                                        class="w-full h-[850px] border-0"
                                        title="Dokumen Lembar Surat Resmi {{ $suratKeluar->no_surat }}"></iframe>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-7 py-3 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500">
                Dibuat oleh: <span class="font-semibold text-slate-700">{{ $suratKeluar->user ? $suratKeluar->user->name : 'Sekretaris' }}</span> &bull; {{ $suratKeluar->created_at->format('d-m-Y H:i') }} WIB
            </div>
        </div>

        <!-- MODAL POP-UP KONFIRMASI UNDUH DOKUMEN RESMI -->
        <div x-show="modalUnduh" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 sm:p-7 space-y-5 shadow-2xl relative border border-slate-100"
                 @click.away="modalUnduh = false"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                <div class="w-12 h-12 rounded-xl mx-auto flex items-center justify-center bg-[#eef7f2] text-[#157347]">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                </div>

                <div class="text-center space-y-1.5">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900">Yakin Ingin Mengunduh?</h3>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Anda akan mengunduh dokumen resmi dalam format <strong class="text-slate-900" x-text="unduhNamaFormat"></strong>.
                    </p>
                </div>

                <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/70 text-xs space-y-2.5">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Nomor Surat</span>
                        <span class="font-mono font-bold text-slate-900">{{ $suratKeluar->no_surat }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Perihal</span>
                        <span class="font-semibold text-slate-900 truncate max-w-[210px]">{{ $suratKeluar->perihal }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-slate-200/70">
                        <span class="text-slate-500 font-medium">Kode Verifikasi</span>
                        <span class="font-mono font-bold text-[#0f5132] bg-[#eef7f2] px-2 py-0.5 rounded">
                            {{ $suratKeluar->kode_verifikasi }}
                        </span>
                    </div>
                    <div class="text-[11px] text-[#157347] font-medium flex items-center gap-1.5 pt-1">
                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span>QR Code resmi &amp; Kode Verifikasi valid sudah tertanam.</span>
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="button" @click="modalUnduh = false"
                            class="flex-1 py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-xs sm:text-sm rounded-xl transition">
                        Batal
                    </button>
                    <button type="button" @click="eksekusiUnduh()"
                            class="flex-1 py-2.5 px-4 bg-[#157347] hover:bg-[#0f5132] text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-xs flex items-center justify-center gap-1.5 active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span x-text="unduhFormat === 'print' ? 'Ya, Cetak PDF' : 'Ya, Unduh'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    @if (! empty($suratKeluar->file_surat_asli))
    <style>
        #area-dokumen-asli-word {
            width: 100%;
        }
        #docx-render-target {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        #docx-render-target .docx-wrapper {
            background: transparent !important;
            padding: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        #docx-render-target section.docx,
        #docx-render-target .docx {
            background: white !important;
            color: #0f172a !important;
            border-radius: 4px;
            box-sizing: border-box !important;
        }
        #docx-render-target table {
            max-width: 100% !important;
        }
        #docx-render-target img {
            max-width: 100% !important;
            height: auto !important;
        }
        @media print {
            .no-print, header, aside, nav, footer, button, .modal-backdrop {
                display: none !important;
            }
            body * {
                visibility: hidden !important;
            }
            #docx-render-target, #docx-render-target * {
                visibility: visible !important;
            }
            .docx-page-scaler {
                width: 100% !important;
                height: auto !important;
                position: static !important;
                margin: 0 !important;
                box-shadow: none !important;
            }
            #docx-render-target {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #docx-render-target section.docx,
            #docx-render-target .docx {
                position: static !important;
                transform: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                page-break-after: always;
            }
        }
    </style>
    <script src="{{ asset('vendor/docx-preview/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/docx-preview/docx-preview.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const docxUrl = "{{ asset('storage/' . $suratKeluar->file_surat_asli) }}";
            const loadingEl = document.getElementById('docx-loading');
            const targetEl = document.getElementById('docx-render-target');

            function adjustDocxScale() {
                if (!targetEl) return;
                const sections = targetEl.querySelectorAll('section.docx, .docx');
                if (!sections.length) return;

                const parentContainer = targetEl.parentElement || targetEl;
                const isMobile = window.innerWidth < 768;
                const availableWidth = parentContainer.clientWidth - (isMobile ? 12 : 24);
                if (availableWidth <= 20) return;

                sections.forEach(function (sec) {
                    if (!sec.dataset.origWidth) {
                        sec.dataset.origWidth = sec.offsetWidth || 794;
                    }
                    const origW = parseFloat(sec.dataset.origWidth) || 794;

                    if (!sec.dataset.origHeight) {
                        sec.dataset.origHeight = sec.scrollHeight || sec.offsetHeight || 1123;
                    }
                    const origH = parseFloat(sec.dataset.origHeight) || 1123;

                    let wrap = sec.parentElement;
                    if (!wrap || !wrap.classList.contains('docx-page-scaler')) {
                        wrap = document.createElement('div');
                        wrap.className = 'docx-page-scaler';
                        sec.parentNode.insertBefore(wrap, sec);
                        wrap.appendChild(sec);
                    }

                    if (availableWidth < origW) {
                        const scale = Math.max(0.30, availableWidth / origW);
                        const scaledW = Math.round(origW * scale);
                        const scaledH = Math.round(origH * scale);

                        wrap.style.width = scaledW + 'px';
                        wrap.style.height = scaledH + 'px';
                        wrap.style.margin = '0 auto 1.5rem auto';
                        wrap.style.position = 'relative';
                        wrap.style.overflow = 'hidden';
                        wrap.style.boxShadow = '0 4px 20px -2px rgba(0, 0, 0, 0.12)';
                        wrap.style.borderRadius = '6px';
                        wrap.style.maxWidth = '100%';

                        sec.style.width = origW + 'px';
                        sec.style.minWidth = origW + 'px';
                        sec.style.maxWidth = origW + 'px';
                        sec.style.height = origH + 'px';
                        sec.style.position = 'absolute';
                        sec.style.top = '0';
                        sec.style.left = '0';
                        sec.style.transformOrigin = 'top left';
                        sec.style.transform = 'scale(' + scale + ')';
                        sec.style.margin = '0';
                        sec.style.boxShadow = 'none';
                    } else {
                        wrap.style.width = origW + 'px';
                        wrap.style.height = 'auto';
                        wrap.style.margin = '0 auto 1.5rem auto';
                        wrap.style.position = 'relative';
                        wrap.style.overflow = 'visible';
                        wrap.style.boxShadow = 'none';
                        wrap.style.borderRadius = '0';
                        wrap.style.maxWidth = '100%';

                        sec.style.width = origW + 'px';
                        sec.style.minWidth = origW + 'px';
                        sec.style.maxWidth = origW + 'px';
                        sec.style.height = 'auto';
                        sec.style.position = 'relative';
                        sec.style.top = '';
                        sec.style.left = '';
                        sec.style.transformOrigin = '';
                        sec.style.transform = '';
                        sec.style.margin = '0 auto 1.5rem auto';
                        sec.style.boxShadow = '0 4px 25px -4px rgba(0, 0, 0, 0.12), 0 0 0 1px rgba(0, 0, 0, 0.05)';
                    }
                });
            }

            if (docxUrl && targetEl && window.docx) {
                fetch(docxUrl)
                    .then(function(res) {
                        if (!res.ok) throw new Error('Gagal mengambil file .docx');
                        return res.blob();
                    })
                    .then(function(blob) {
                        return window.docx.renderAsync(blob, targetEl, null, {
                            inWrapper: true,
                            ignoreWidth: false,
                            ignoreHeight: false,
                            breakPages: true,
                            renderHeaders: true,
                            renderFooters: true
                        });
                    })
                    .then(function() {
                        if (loadingEl) loadingEl.style.display = 'none';
                        setTimeout(adjustDocxScale, 50);
                        setTimeout(adjustDocxScale, 300);
                    })
                    .catch(function(err) {
                        console.error('Gagal render docx preview:', err);
                        if (loadingEl) {
                            loadingEl.innerHTML = `
                                <div class="text-center p-6 space-y-2">
                                    <p class="text-xs font-bold text-rose-600">Pratinjau naskah Word asli siap dibuka</p>
                                    <p class="text-[11px] text-gray-500">Silakan gunakan tombol "Unduh Word (.docx)" di atas untuk membuka naskah asli di Microsoft Word.</p>
                                </div>
                            `;
                        }
                    });

                window.addEventListener('resize', adjustDocxScale);
                window.addEventListener('orientationchange', function () {
                    setTimeout(adjustDocxScale, 150);
                });
            }
        });
    </script>
    @endif
    @endpush
</x-app-layout>
