<x-app-layout>
    @section('title', 'Detail Surat Izin - ' . $suratUk->nomor_surat)

    <div class="max-w-4xl mx-auto space-y-5 pb-10">
        <!-- Header & Breadcrumb -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-uks.index') }}" class="hover:text-[#157347] transition">Surat Izin UKS</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">{{ $suratUk->nomor_surat }}</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight flex flex-wrap items-center gap-2.5">
                    <span>{{ $suratUk->jenis_label }}</span>
                    @if ($suratUk->status === 'kembali')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#eef7f2] text-[#0f5132] border border-[#157347]/20">
                            Sudah Kembali
                        </span>
                    @elseif ($suratUk->status === 'aktif')
                        @if ($suratUk->is_overdue)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                Melewati Batas Kembali
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                Sedang Izin
                            </span>
                        @endif
                    @endif
                </h1>
                <p class="font-mono text-xs text-slate-500 mt-0.5">{{ $suratUk->nomor_surat }}</p>
            </div>

            <!-- Tombol Aksi Utama -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.surat-uks.cetak', $suratUk) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#157347] hover:bg-[#0f5132] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    <span>Cetak PDF (A4)</span>
                </a>

                <a href="{{ route('admin.surat-uks.cetak', ['suratUk' => $suratUk, 'format' => 'slip']) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] border border-slate-200 hover:border-[#157347]/40 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]"
                   title="Cetak format slip setengah A4 rangkap dua (1 arsip UKS, 1 santri/satpam)">
                    <span>Slip Rangkap 2</span>
                </a>

                <a href="{{ route('admin.surat-uks.word', $suratUk) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] border border-slate-200 hover:border-[#157347]/40 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    <span>Unduh Word (.doc)</span>
                </a>

                <a href="{{ route('admin.surat-uks.edit', $suratUk) }}"
                   class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs sm:text-sm font-semibold rounded-xl transition">
                    Edit
                </a>

                @if ($suratUk->status === 'aktif')
                    <form action="{{ route('admin.surat-uks.kembali', $suratUk) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                data-konfirmasi="Tandai santri telah kembali ke pondok sekarang?"
                                data-judul="Konfirmasi Santri Kembali"
                                data-tombol="Ya, Sudah Kembali"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#0f5132] hover:bg-emerald-950 text-white text-xs sm:text-sm font-semibold rounded-xl transition shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Tandai Kembali</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Kartu Rincian Informasi -->
        <div class="bg-white rounded-xl overflow-hidden"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $suratUk->jenis === 'sakit' ? 'bg-slate-100 text-slate-700' : 'bg-[#eef7f2] text-[#157347]' }}">
                        @if ($suratUk->jenis === 'sakit')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        @else
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ $suratUk->santri?->nama ?? 'Santri' }}</h3>
                        <p class="text-xs text-slate-500">
                            NIS: <strong class="text-slate-700">{{ $suratUk->santri?->nis ?? '-' }}</strong> &bull;
                            Kelas: <strong class="text-slate-700">{{ $suratUk->santri?->kelas ?? '-' }}</strong> &bull;
                            Kamar: <strong class="text-slate-700">{{ $suratUk->santri?->kamar ?? '-' }}</strong>
                        </p>
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Diterbitkan Oleh</span>
                    <span class="text-xs font-bold text-slate-800">{{ $suratUk->petugas }}</span>
                    <span class="text-[11px] text-slate-500 block">{{ $suratUk->jabatan_petugas }}</span>
                </div>
            </div>

            <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-xs sm:text-sm">
                <div class="space-y-4">
                    <div>
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Masa Berlaku Izin</span>
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Mulai Izin</span>
                                <strong class="text-slate-900">{{ $suratUk->tanggal_mulai ? $suratUk->tanggal_mulai->translatedFormat('l, d F Y') : '-' }}</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Rencana Kembali</span>
                                <strong class="text-slate-900">{{ $suratUk->tanggal_selesai ? $suratUk->tanggal_selesai->translatedFormat('l, d F Y') : '-' }}</strong>
                            </div>
                            @if ($suratUk->tanggal_kembali_riil)
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60 text-[#157347]">
                                    <span>Realisasi Kembali</span>
                                    <strong class="font-bold">{{ $suratUk->tanggal_kembali_riil->translatedFormat('d-m-Y H:i') }} WIB</strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Keperluan / Alasan</span>
                        <p class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 text-slate-800 font-medium leading-relaxed">
                            {{ $suratUk->keperluan }}
                        </p>
                    </div>

                    @if ($suratUk->diagnosa)
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Diagnosa / Tindakan Medis UKS</span>
                            <div class="p-3.5 rounded-xl bg-[#eef7f2] border border-[#157347]/15 text-[#0f5132] font-medium leading-relaxed flex items-start gap-2">
                                <svg class="w-5 h-5 text-[#157347] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                <span>{{ $suratUk->diagnosa }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <div>
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Informasi Wali &amp; Penjemput</span>
                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Wali Santri</span>
                                <strong class="text-slate-900">{{ $suratUk->santri?->nama_wali ?? '-' }}</strong>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">No. HP Wali</span>
                                <strong class="text-slate-900">{{ $suratUk->santri?->no_hp_wali ?? '-' }}</strong>
                            </div>
                            @if ($suratUk->penjemput)
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/60">
                                    <span class="text-slate-500">Nama Penjemput</span>
                                    <strong class="text-slate-900">{{ $suratUk->penjemput }} ({{ $suratUk->hubungan_penjemput ?? 'Wali' }})</strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1">Catatan Tambahan</span>
                        <p class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 text-slate-700 leading-relaxed">
                            {{ $suratUk->keterangan ?: 'Tidak ada catatan tambahan.' }}
                        </p>
                    </div>

                    <div class="pt-1">
                        <span class="text-[11px] text-slate-400">
                            Dicatat oleh: <strong class="text-slate-600">{{ $suratUk->user?->name ?? 'Sekretaris' }}</strong> pada {{ $suratUk->created_at->translatedFormat('d-m-Y H:i') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Footer Aksi Hapus -->
            <div class="px-5 sm:px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('admin.surat-uks.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#157347] transition">
                    &larr; Kembali ke Daftar
                </a>

                <form action="{{ route('admin.surat-uks.destroy', $suratUk) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            data-konfirmasi="Yakin ingin menghapus surat izin {{ $suratUk->nomor_surat }}? Data dapat dipulihkan melalui soft delete."
                            data-judul="Hapus Surat Izin"
                            data-tombol="Ya, Hapus"
                            class="text-xs font-semibold text-rose-600 hover:text-rose-800 transition">
                        Hapus Surat Izin
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
