@extends('layouts.public')

@section('title', 'VERIFIKASI SURAT')
@section('meta_description', 'Layanan verifikasi keaslian dan keabsahan dokumen surat resmi yang diterbitkan oleh Sekretariat Pondok Pesantren Salafiyah Al-Falah Putak melalui QR code dan kode pengesahan unik.')

@section('content')
<!-- Header Verifikasi -->
<section class="bg-emerald-950 text-white py-12 sm:py-16 border-b border-emerald-900/60">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-3">
        <span class="inline-block px-3.5 py-1 rounded-full bg-emerald-900/80 border border-emerald-700/60 text-emerald-300 text-xs font-semibold uppercase tracking-wider">
            Layanan Resmi Sekretariat
        </span>
        <h1 class="text-xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
            Verifikasi Keaslian Dokumen Surat
        </h1>
        <p class="max-w-xl mx-auto text-emerald-100/90 text-xs sm:text-sm md:text-base font-normal leading-relaxed">
            Periksa keabsahan dan keaslian dokumen surat resmi yang diterbitkan oleh Sekretariat Pondok Pesantren Al-Falah Putak.
        </p>
    </div>
</section>

<section class="py-10 sm:py-14 bg-slate-50 min-h-[500px]">
    <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

        <!-- Form Pencarian Kode Verifikasi -->
        <div class="bg-white p-5 sm:p-7 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="space-y-1">
                <h2 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <span>Pengecekan Kode Verifikasi Surat</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Pindai QR Code pada dokumen surat fisik atau ketik 8 karakter kode verifikasi (atau nomor surat) di bawah ini:
                </p>
            </div>

            <form action="{{ route('publik.verifikasi.index') }}" method="GET" id="form-verifikasi" class="space-y-3 pt-1">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="flex-grow">
                        <input type="text"
                               name="kode"
                               id="input-kode"
                               value="{{ $kode ?? '' }}"
                               placeholder="Contoh: AF-7B9A atau 001/SPm.01/AF-PA/..."
                               required
                               class="w-full rounded-xl border border-slate-200 text-sm sm:text-base focus:border-emerald-500 focus:ring-emerald-500 py-3 px-4 min-h-[48px] font-mono uppercase tracking-wider">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                id="btn-toggle-scan"
                                class="flex-1 sm:flex-none min-h-[48px] px-4 py-3 rounded-xl font-bold text-xs sm:text-sm text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition shrink-0 flex items-center justify-center gap-2 shadow-xs active:scale-95">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                            <span>Scan QR</span>
                        </button>
                        <button type="submit"
                                class="flex-1 sm:flex-none min-h-[48px] px-5 py-3 rounded-xl font-bold text-xs sm:text-sm text-white bg-emerald-700 hover:bg-emerald-800 shadow-xs transition shrink-0 flex items-center justify-center gap-2 active:scale-95">
                            <span>Periksa</span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Container Pemindai QR Kamera (Tersembunyi Awal) -->
            <div id="scanner-wrapper" class="hidden mt-4 p-5 bg-gray-900 rounded-2xl text-white space-y-4 border border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-800 pb-3">
                    <div class="flex items-center gap-2 text-sm font-bold text-emerald-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Pemindai QR Code Dokumen
                    </div>
                    <button type="button" id="btn-close-scan" class="inline-flex items-center gap-1.5 text-gray-400 hover:text-white px-2 py-1 rounded-lg hover:bg-gray-800 transition text-xs font-semibold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Tutup Scanner</span>
                    </button>
                </div>
                <p class="text-xs text-gray-400">
                    Arahkan kamera ke QR Code yang tertera di surat resmi, atau unggah foto/berkas QR Code di bawah ini:
                </p>
                <div id="qr-reader" class="w-full max-w-sm mx-auto overflow-hidden rounded-xl border border-gray-700 bg-black"></div>
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-400 pt-2">
                    <label class="cursor-pointer inline-flex items-center gap-2 px-3 py-2 bg-gray-800 hover:bg-gray-700 rounded-xl transition text-gray-200">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>Unggah Foto / Gambar QR</span>
                        <input type="file" id="qr-input-file" accept="image/*" class="hidden">
                    </label>
                    <span id="scan-status" class="text-emerald-400 italic font-mono text-[11px]"></span>
                </div>
            </div>
        </div>

        @if ($surat)
            <!-- Dokumen Ditemukan & Terverifikasi Sah -->
            <div class="bg-white rounded-2xl border border-emerald-300 shadow-md overflow-hidden">
                <!-- Status Banner Sah -->
                <div class="bg-emerald-950 p-6 sm:p-7 text-white text-center space-y-2 border-b border-emerald-900">
                    <div class="w-12 h-12 mx-auto bg-emerald-900 border border-emerald-700 rounded-full flex items-center justify-center text-emerald-300 shadow-xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="inline-block px-3 py-0.5 rounded-full bg-emerald-900 text-amber-300 text-[10px] font-bold uppercase tracking-wider border border-emerald-800">
                        Status Validasi Sah
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-wide text-white uppercase">DOKUMEN RESMI TERVERIFIKASI SAH</h3>
                    <p class="text-xs text-emerald-200/90 max-w-md mx-auto leading-relaxed">
                        Dokumen ini terdaftar secara sah dalam pangkalan data resmi Sekretariat Pondok Pesantren Al-Falah Putra.
                    </p>
                </div>

                <!-- Rincian Data Surat -->
                <div class="p-5 sm:p-8 space-y-4 text-xs sm:text-sm text-gray-700">
                    <div class="border-b border-gray-100 pb-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Nomor Surat</span>
                            <span class="block text-base sm:text-lg font-mono font-bold text-emerald-950 mt-0.5">{{ $surat->no_surat }}</span>
                        </div>
                        <div class="flex items-center gap-2.5 bg-emerald-50/70 border border-emerald-200 px-3 py-2 rounded-xl">
                            @if (!empty($qrCodeDataUri))
                                <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi" class="w-12 h-12 sm:w-14 sm:h-14 rounded bg-white p-0.5 border border-emerald-100" />
                            @endif
                            <div>
                                <span class="block text-xs font-bold uppercase text-emerald-800">Kode Verifikasi QR:</span>
                                <span class="font-mono text-sm sm:text-base font-extrabold text-emerald-950">{{ $surat->kode_verifikasi }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Tanggal Surat</span>
                            <span class="block text-xs sm:text-sm font-semibold text-gray-800 mt-0.5">{{ $surat->tgl_surat ? $surat->tgl_surat->format('d-m-Y') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Jenis Surat</span>
                            <span class="block text-xs sm:text-sm font-semibold text-gray-800 mt-0.5">{{ $surat->kategori->nama ?? 'Surat Keluar' }}</span>
                        </div>
                    </div>

                    <div class="border-b border-gray-100 pb-3">
                        <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Tujuan Surat</span>
                        <span class="block text-xs sm:text-sm font-semibold text-gray-800 mt-0.5">{{ $surat->tujuan }}</span>
                    </div>

                    <div class="border-b border-gray-100 pb-3">
                        <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Perihal</span>
                        <p class="text-xs sm:text-sm font-semibold text-gray-900 mt-0.5 leading-relaxed">{{ $surat->perihal }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Keterangan Lampiran</span>
                            <span class="block text-sm font-semibold text-gray-800 mt-0.5">{{ $surat->lampiran_teks ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Status Surat</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 mt-0.5 uppercase">
                                {{ $surat->status }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Untuk menjaga kerahasiaan arsip pondok, dokumen lengkap hanya dapat dilihat melalui layanan resmi Sekretariat. Halaman ini menampilkan bukti keabsahan dokumen.</span>
                    </div>
                </div>
            </div>

        @elseif (!empty($suratMasuk))
            <!-- Dokumen Surat Masuk Terverifikasi Sah -->
            <div class="bg-white rounded-2xl border border-emerald-300 shadow-md overflow-hidden">
                <div class="bg-emerald-950 p-6 sm:p-7 text-white text-center space-y-2 border-b border-emerald-900">
                    <div class="w-12 h-12 mx-auto bg-emerald-900 border border-emerald-700 rounded-full flex items-center justify-center text-emerald-300 shadow-xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="inline-block px-3 py-0.5 rounded-full bg-emerald-900 text-amber-300 text-[10px] font-bold uppercase tracking-wider border border-emerald-800">
                        Surat Masuk Terarsip Sah
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-wide text-white uppercase">DOKUMEN SURAT MASUK TERDAFTAR</h3>
                    <p class="text-xs text-emerald-200/90 max-w-md mx-auto leading-relaxed">
                        Surat masuk ini tercatat resmi dalam buku agenda Sekretariat Pondok Pesantren Al-Falah Putra.
                    </p>
                </div>

                <div class="p-5 sm:p-8 space-y-4 text-xs sm:text-sm text-gray-700">
                    <div class="border-b border-gray-100 pb-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Nomor Agenda</span>
                            <span class="block text-base sm:text-lg font-mono font-bold text-emerald-950 mt-0.5">{{ $suratMasuk->no_agenda }}</span>
                        </div>
                        <div class="flex items-center gap-2.5 bg-emerald-50/70 border border-emerald-200 px-3 py-2 rounded-xl">
                            @if (!empty($qrCodeDataUri))
                                <img src="{{ $qrCodeDataUri }}" alt="QR Verifikasi" class="w-12 h-12 sm:w-14 sm:h-14 rounded bg-white p-0.5 border border-emerald-100" />
                            @endif
                            <div>
                                <span class="block text-xs font-bold uppercase text-emerald-800">Kode Verifikasi:</span>
                                <span class="font-mono text-sm sm:text-base font-extrabold text-emerald-950">{{ $suratMasuk->kode_verifikasi }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Nomor Surat Asal</span>
                            <span class="block font-semibold text-gray-800 mt-0.5">{{ $suratMasuk->no_surat }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Pengirim</span>
                            <span class="block font-semibold text-gray-800 mt-0.5">{{ $suratMasuk->pengirim }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Tanggal Diterima</span>
                            <span class="block font-semibold text-gray-800 mt-0.5">{{ $suratMasuk->tgl_diterima ? $suratMasuk->tgl_diterima->format('d-m-Y') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Jenis Surat</span>
                            <span class="block font-semibold text-gray-800 mt-0.5">{{ $suratMasuk->kategori->nama ?? 'Surat Masuk' }}</span>
                        </div>
                    </div>

                    <div class="border-b border-gray-100 pb-3">
                        <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Perihal</span>
                        <p class="font-semibold text-gray-900 mt-0.5 leading-relaxed">{{ $suratMasuk->perihal }}</p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Untuk menjaga kerahasiaan arsip pondok, berkas surat tidak dapat diunduh dari halaman verifikasi publik.</span>
                    </div>
                </div>
            </div>

        @elseif (!empty($suratUks))
            <!-- Dokumen Surat UKS Terverifikasi Sah -->
            <div class="bg-white rounded-2xl border border-emerald-300 shadow-md overflow-hidden">
                <!-- Status Banner Sah -->
                <div class="bg-emerald-950 p-6 sm:p-7 text-white text-center space-y-2 border-b border-emerald-900">
                    <div class="w-12 h-12 mx-auto bg-emerald-900 border border-emerald-700 rounded-full flex items-center justify-center text-emerald-300 shadow-xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="inline-block px-3 py-0.5 rounded-full bg-emerald-900 text-amber-300 text-[10px] font-bold uppercase tracking-wider border border-emerald-800">
                        Status Validasi Sah
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-wide text-white uppercase">DOKUMEN RESMI TERVERIFIKASI SAH</h3>
                    <p class="text-xs text-emerald-200/90 max-w-md mx-auto leading-relaxed">
                        Dokumen fisik resmi diterbitkan oleh Sekretariat Pondok Pesantren Al-Falah Putak.
                    </p>
                </div>

                <!-- Rincian Data Surat UKS Sesuai Ketentuan -->
                <div class="p-5 sm:p-8 space-y-4 text-xs sm:text-sm text-gray-700">
                    <div class="border-b border-gray-100 pb-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Kode Surat</span>
                            <span class="block text-2xl font-mono font-black text-emerald-950 mt-0.5 tracking-widest">{{ $suratUks->kode_verifikasi }}</span>
                        </div>
                        <div class="bg-emerald-50/70 border border-emerald-200 px-3.5 py-1.5 rounded-xl">
                            <span class="text-xs font-bold text-emerald-800">4 Digit Resmi</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Jenis Surat</span>
                            <span class="block text-sm font-bold text-gray-900 mt-0.5">{{ $suratUks->jenis_label }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Status Dokumen</span>
                            @if ($suratUks->status === 'tersedia')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 mt-0.5">
                                    Blangko Resmi (Belum Terpakai / Tersedia)
                                </span>
                            @elseif ($suratUks->status === 'terjual')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-0.5">
                                    Terpakai / Sedang Izin
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 mt-0.5">
                                    Telah Kembali ke Pondok
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-gray-100 pb-3">
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Tanggal Cetak Blangko</span>
                            <span class="block text-xs sm:text-sm font-semibold text-gray-800 mt-0.5">{{ $suratUks->tanggal_cetak ? $suratUks->tanggal_cetak->format('d-m-Y') : '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-500 font-semibold uppercase text-xs tracking-wider">Tanggal Pembelian / Izin</span>
                            <span class="block text-xs sm:text-sm font-semibold text-gray-800 mt-0.5">
                                {{ $suratUks->tanggal_pembelian ? $suratUks->tanggal_pembelian->format('d-m-Y') : 'Belum Dicatat Pembelian' }}
                            </span>
                        </div>
                    </div>

                    <!-- Data Santri Pemegang Surat (Jika sudah dicatat terjual) -->
                    @if ($suratUks->status !== 'tersedia' && !empty($suratUks->nama_santri))
                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 space-y-3">
                            <span class="block text-slate-700 font-bold uppercase text-xs tracking-wider">Data Santri Pemegang Surat Izin</span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <span class="block text-slate-400 text-[11px] font-medium">Nama Santri:</span>
                                    <span class="block text-sm font-bold text-slate-900">{{ $suratUks->nama_santri }}</span>
                                </div>
                                <div>
                                    <span class="block text-slate-400 text-[11px] font-medium">Kelas:</span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $suratUks->kelas ?: '-' }}</span>
                                </div>
                                <div>
                                    <span class="block text-slate-400 text-[11px] font-medium">Asrama / Kamar:</span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $suratUks->asrama ?: '-' }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Blangko fisik ini sah dan telah terbit dengan nomor resmi, namun belum dicatat pemakaian / pembelian atas nama santri tertentu.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif(!empty($kode))
            <!-- Dokumen Tidak Ditemukan -->
            <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-8 text-center space-y-4">
                <div class="w-14 h-14 mx-auto bg-rose-50 text-rose-600 rounded-full flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <h3 class="text-base font-bold text-gray-900 uppercase">Dokumen Tidak Ditemukan</h3>
                <p class="text-xs text-gray-500 max-w-md mx-auto leading-relaxed">
                    Kode verifikasi atau nomor surat <code class="bg-gray-100 px-2 py-0.5 rounded text-rose-600 font-mono">{{ $kode }}</code> tidak terdaftar dalam pangkalan data kami. Pastikan kode yang Anda masukkan berasal dari dokumen resmi.
                </p>
            </div>
        @endif

    </div>
</section>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnToggle = document.getElementById('btn-toggle-scan');
    const btnClose = document.getElementById('btn-close-scan');
    const wrapper = document.getElementById('scanner-wrapper');
    const inputKode = document.getElementById('input-kode');
    const form = document.getElementById('form-verifikasi');
    const statusEl = document.getElementById('scan-status');
    const fileInput = document.getElementById('qr-input-file');

    let html5QrCode = null;
    let isScanning = false;

    function handleDecodedText(decodedText) {
        if (!decodedText) return;

        statusEl.textContent = 'QR Berhasil Dibaca!';
        statusEl.className = 'text-emerald-400 font-bold text-xs';

        // Jika isi decodedText adalah URL lengkap (.../verifikasi/KODE)
        let extractedCode = decodedText.trim();
        if (extractedCode.includes('/verifikasi/')) {
            const parts = extractedCode.split('/verifikasi/');
            if (parts.length > 1) {
                extractedCode = parts[1].split('?')[0].split('#')[0].trim();
            }
        }

        inputKode.value = extractedCode;
        stopScanner();

        // Otomatis submit form
        setTimeout(() => {
            form.submit();
        }, 500);
    }

    async function startScanner() {
        wrapper.classList.remove('hidden');
        statusEl.textContent = 'Menyiapkan kamera...';

        try {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("qr-reader");
            }

            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };

            await html5QrCode.start(
                { facingMode: "environment" },
                config,
                (decodedText) => {
                    handleDecodedText(decodedText);
                },
                (errorMessage) => {
                    // scanning progress
                }
            );

            isScanning = true;
            statusEl.textContent = 'Kamera aktif. Silakan arahkan ke QR Code.';
        } catch (err) {
            console.error('Error starting scanner:', err);
            statusEl.textContent = 'Gagal mengakses kamera: ' + (err.message || 'Izin kamera ditolak.');
            statusEl.className = 'text-rose-400 text-[11px]';
        }
    }

    async function stopScanner() {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
            } catch (err) {
                console.error('Error stopping scanner:', err);
            }
            isScanning = false;
        }
        wrapper.classList.add('hidden');
        statusEl.textContent = '';
    }

    if (btnToggle) {
        btnToggle.addEventListener('click', function () {
            if (isScanning) {
                stopScanner();
            } else {
                startScanner();
            }
        });
    }

    if (btnClose) {
        btnClose.addEventListener('click', stopScanner);
    }

    if (fileInput) {
        fileInput.addEventListener('change', async function (e) {
            if (e.target.files.length === 0) return;
            const file = e.target.files[0];

            try {
                statusEl.textContent = 'Memproses berkas gambar...';
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode("qr-reader");
                }
                const result = await html5QrCode.scanFile(file, true);
                handleDecodedText(result);
            } catch (err) {
                console.error('Scan file error:', err);
                statusEl.textContent = 'Tidak ditemukan QR Code yang valid pada gambar tersebut.';
                statusEl.className = 'text-rose-400 text-[11px]';
            }
        });
    }
});
</script>

@endpush
@endsection
