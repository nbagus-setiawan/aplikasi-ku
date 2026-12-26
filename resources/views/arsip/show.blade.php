<x-app-layout>
    @section('title', 'Detail Arsip Dokumen')

    <div class="space-y-6 pb-12">
        <!-- Top Navigation & Action Buttons -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1.5 font-medium">
                    <span>Agenda & Arsip</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.arsip.index') }}" class="hover:text-[#157347] transition">Arsip Dokumen</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold truncate max-w-xs">Detail Arsip</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $arsip->judul }}</h1>
                    <span class="px-2.5 py-0.5 bg-emerald-50 text-[#157347] border border-emerald-200/70 font-bold rounded-lg text-xs tabular-nums">
                        {{ $arsip->kategori }} &bull; {{ $arsip->tahun }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Unduh File -->
                <a href="{{ route('admin.arsip.unduh', $arsip) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh Berkas</span>
                </a>

                <!-- Ubah -->
                <a href="{{ route('admin.arsip.edit', $arsip) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs sm:text-sm font-bold rounded-xl border border-amber-200/80 shadow-2xs transition active:scale-95">
                    <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Ubah</span>
                </a>

                <!-- Hapus -->
                <form method="POST" action="{{ route('admin.arsip.destroy', $arsip) }}"
                      data-konfirmasi="Apakah Anda yakin ingin menghapus arsip dokumen ini secara permanen?"
                      data-judul="Hapus Arsip Dokumen"
                      data-tombol="Ya, Hapus Arsip"
                      class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs sm:text-sm font-bold rounded-xl border border-rose-200/80 shadow-2xs transition active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus</span>
                    </button>
                </form>

                <a href="{{ route('admin.arsip.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-2xs transition active:scale-95">
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        <!-- Detail Box -->
        <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 font-extrabold text-xs text-slate-700 uppercase tracking-wider">
                Informasi Dokumen Arsip
            </div>
            <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs sm:text-sm">
                <div>
                    <span class="block text-slate-400 text-xs uppercase font-bold tracking-wider">Judul Dokumen</span>
                    <span class="block text-base font-bold text-slate-900 mt-0.5">{{ $arsip->judul }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-xs uppercase font-bold tracking-wider">Kategori & Tahun</span>
                    <span class="block text-sm font-semibold text-slate-900 mt-0.5 tabular-nums">{{ $arsip->kategori }} (Tahun {{ $arsip->tahun }})</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-xs uppercase font-bold tracking-wider">Nama File Fisik</span>
                    <span class="block text-xs font-mono font-bold text-slate-800 mt-0.5 truncate">{{ basename($arsip->file) }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 text-xs uppercase font-bold tracking-wider">Tautan Surat Terkait</span>
                    @if ($arsip->suratMasuk)
                        <div class="mt-0.5">
                            <a href="{{ route('admin.surat-masuk.show', $arsip->suratMasuk) }}" class="text-[#157347] font-bold hover:underline" target="_blank">
                                [Surat Masuk] #{{ $arsip->suratMasuk->no_agenda }} &mdash; {{ $arsip->suratMasuk->no_surat }}
                            </a>
                        </div>
                    @elseif ($arsip->suratKeluar)
                        <div class="mt-0.5">
                            <a href="{{ route('admin.surat-keluar.show', $arsip->suratKeluar) }}" class="text-sky-700 font-bold hover:underline" target="_blank">
                                [Surat Keluar] {{ $arsip->suratKeluar->no_surat }}
                            </a>
                        </div>
                    @else
                        <span class="block text-slate-400 italic mt-0.5">- Tidak ada surat yang ditautkan -</span>
                    @endif
                </div>

                <div class="md:col-span-2 pt-2 border-t border-slate-100">
                    <span class="block text-slate-400 text-xs uppercase font-bold tracking-wider mb-1.5">Keterangan / Catatan Arsip</span>
                    <p class="text-xs sm:text-sm text-slate-700 bg-slate-50/70 p-3.5 rounded-xl border border-slate-200/70 leading-relaxed font-normal">
                        {{ $arsip->keterangan ?: 'Tidak ada keterangan tambahan.' }}
                    </p>
                </div>

                <!-- Galeri Berkas Lampiran Multi-File -->
                <div class="md:col-span-2 pt-2 border-t border-slate-100">
                    <x-galeri-lampiran :model="$arsip" type="arsip" title="Galeri Berkas Dokumen Arsip" />
                </div>

                <!-- Pratinjau Dokumen -->
                <div class="md:col-span-2 space-y-2 pt-2 border-t border-slate-100">
                    <span class="block text-xs font-bold uppercase tracking-wider text-[#157347]">Pratinjau Berkas Dokumen Utama</span>
                    @if ($arsip->is_image)
                        <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 flex items-center justify-center max-h-[600px] overflow-hidden">
                            <img src="{{ asset('storage/' . $arsip->file) }}" alt="{{ $arsip->judul }}" class="max-h-[580px] w-auto rounded-xl shadow-xs object-contain bg-white" />
                        </div>
                    @elseif ($arsip->is_pdf)
                        <!-- Pratinjau Desktop / Tablet -->
                        <div class="hidden sm:block border border-slate-200 rounded-xl overflow-hidden bg-slate-50 h-[650px]">
                            <iframe src="{{ asset('storage/' . $arsip->file) }}" class="w-full h-full border-0" title="Pratinjau PDF {{ $arsip->judul }}"></iframe>
                        </div>

                        <!-- Tampilan Card Mobile (Mencegah Layar Gelap Iframe di Layar HP) -->
                        <div class="block sm:hidden p-5 bg-rose-50/50 rounded-xl border border-rose-200/80 shadow-2xs space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 font-black text-xs">
                                    PDF
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-slate-900 truncate">{{ $arsip->judul }}</h4>
                                    <p class="text-xs text-slate-500 font-mono mt-0.5 truncate">{{ basename($arsip->file) }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2 border-t border-rose-100">
                                <a href="{{ asset('storage/' . $arsip->file) }}" target="_blank"
                                   class="flex-1 py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl text-center shadow-xs transition">
                                    Buka Dokumen PDF
                                </a>
                                <a href="{{ route('admin.arsip.unduh', $arsip) }}"
                                   class="flex-1 py-2.5 px-3 bg-[#157347] hover:bg-[#115e3a] text-white font-bold text-xs rounded-xl text-center shadow-xs transition">
                                    Unduh Berkas
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="p-5 bg-slate-50/70 rounded-xl border border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900 text-xs sm:text-sm">Berkas Format: {{ strtoupper($arsip->file_extension) }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Pratinjau langsung tidak tersedia untuk format dokumen ini. Silakan unduh berkas untuk melihat.</p>
                            </div>
                            <a href="{{ route('admin.arsip.unduh', $arsip) }}"
                               class="px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white text-xs font-bold rounded-xl transition shadow-xs whitespace-nowrap">
                                Unduh Dokumen
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-6 sm:px-8 py-3 bg-slate-50/50 border-t border-slate-100 text-xs text-slate-500 tabular-nums">
                Diunggah oleh: <span class="font-semibold text-slate-700">{{ $arsip->user ? $arsip->user->name : 'Sekretaris' }}</span> &bull; {{ $arsip->created_at->format('d-m-Y H:i') }} WIB
            </div>
        </div>
    </div>
</x-app-layout>
