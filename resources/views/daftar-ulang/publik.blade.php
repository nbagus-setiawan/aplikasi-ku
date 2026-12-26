<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulir Daftar Ulang Santri &mdash; {{ $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra' }}</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes heroReveal {
            from { opacity: 0; transform: translateY(-10px) scale(0.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes ornamentFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.35; }
            50% { transform: translateY(-6px) rotate(2deg); opacity: 0.52; }
        }
        @keyframes checkDraw {
            from { stroke-dashoffset: 48; }
            to { stroke-dashoffset: 0; }
        }
        @keyframes ripplePulse {
            0% { transform: scale(0.92); opacity: 0.6; }
            70% { transform: scale(1.22); opacity: 0; }
            100% { transform: scale(1.22); opacity: 0; }
        }
        .anim-hero {
            animation: heroReveal 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .anim-card {
            opacity: 0;
            animation: fadeSlideUp 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .anim-delay-1 { animation-delay: 0.08s; }
        .anim-delay-2 { animation-delay: 0.16s; }
        .anim-delay-3 { animation-delay: 0.24s; }
        .anim-delay-4 { animation-delay: 0.32s; }
        .anim-ornament {
            animation: ornamentFloat 8s ease-in-out infinite;
        }
        .anim-check-path {
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            animation: checkDraw 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.25s forwards;
        }
        .anim-ripple {
            animation: ripplePulse 2.2s cubic-bezier(0.16, 1, 0.3, 1) infinite;
        }
        @media (prefers-reduced-motion: reduce) {
            .anim-hero, .anim-card, .anim-ornament, .anim-check-path, .anim-ripple {
                animation: none !important;
                opacity: 1 !important;
                stroke-dashoffset: 0 !important;
            }
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen" style="background-color: #eef3f0;">
    @php
        $logoUrl = (!empty($pengaturans['logo']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturans['logo']))
            ? asset('storage/' . $pengaturans['logo'])
            : asset('images/logo.png');
        $namaLembaga = 'Pondok Pesantren Al Falah Putra';
        $alamatLembaga = $pengaturans['alamat'] ?? 'Putak, Gelumbang, Muara Enim, Sumatera Selatan';
        $teleponLembaga = $pengaturans['telepon'] ?? '0821-1870-2717';
    @endphp

    <!-- Hero Header Berwibawa -->
    <header class="relative overflow-hidden text-white pt-7 pb-16 sm:pt-10 sm:pb-20"
            style="background: linear-gradient(110deg, #0f5132 0%, #157347 55%, #198754 100%);">
        <!-- Ornamen Geometris Islami Emas (Sudut Kiri & Kanan) -->
        <svg class="pointer-events-none absolute top-0 left-0 w-44 h-44 sm:w-56 sm:h-56 text-[#f2c14e]/35 anim-ornament" viewBox="0 0 200 200" fill="none">
            <circle cx="0" cy="120" r="85" stroke="currentColor" stroke-width="1.2" />
            <circle cx="0" cy="120" r="62" stroke="currentColor" stroke-width="1" />
            <path d="M0 24 L48 72 L0 120 M0 48 L24 72 L0 96 M28 0 L76 48 L28 96 M56 0 L104 48 L56 96" stroke="currentColor" stroke-width="1.2" />
            <rect x="-20" y="30" width="76" height="76" transform="rotate(45 18 68)" stroke="currentColor" stroke-width="1.1" />
        </svg>
        <svg class="pointer-events-none absolute top-0 right-0 w-48 h-48 sm:w-64 sm:h-64 text-[#f2c14e]/35 anim-ornament" style="animation-delay: -4s;" viewBox="0 0 220 220" fill="none">
            <circle cx="220" cy="130" r="95" stroke="currentColor" stroke-width="1.2" />
            <circle cx="220" cy="130" r="70" stroke="currentColor" stroke-width="1" />
            <path d="M220 20 L168 72 L220 124 M192 0 L140 52 L192 104 M164 0 L112 52 L164 104" stroke="currentColor" stroke-width="1.2" />
            <rect x="135" y="18" width="78" height="78" transform="rotate(45 174 57)" stroke="currentColor" stroke-width="1.1" />
        </svg>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 anim-hero">
            <div class="flex items-center gap-4 sm:gap-5">
                <!-- Logo Tanpa Bingkai -->
                <img src="{{ $logoUrl }}"
                     onerror="this.onerror=null;this.src='{{ asset('images/logo.png') }}'"
                     alt="Logo {{ $namaLembaga }}"
                     class="w-16 h-16 sm:w-20 sm:h-20 object-contain shrink-0 transition-transform duration-300 hover:scale-105"
                     style="filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.28));">
                <div>
                    <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight leading-tight">{{ $namaLembaga }}</h1>
                    <p class="text-xs sm:text-sm text-emerald-100/95 mt-0.5">Formulir Daftar Ulang &amp; Pembaruan Biodata Santri</p>
                    <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-[#f2c14e] text-[#0f3d21] mt-2 shadow-xs">
                        Sekretariat Putra
                    </span>
                </div>
            </div>

            <div class="hidden sm:flex items-center gap-2 text-xs text-emerald-100 bg-white/10 backdrop-blur-xs border border-white/15 px-3.5 py-2 rounded-xl self-start sm:self-center">
                <svg class="w-4 h-4 text-[#f2c14e]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-medium">Layanan Administrasi Digital</span>
            </div>
        </div>
    </header>

    <!-- Konten Utama (Overlap Halus di Atas Hero) -->
    <main class="relative max-w-6xl mx-auto px-4 sm:px-6 -mt-10 pb-12">
        <!-- Banner Panduan Ringkas (Hanya Mobile) -->
        <div class="lg:hidden mb-4 bg-white rounded-xl border border-slate-100 p-3.5 flex items-start gap-3 anim-card anim-delay-1"
             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
            <div class="w-7 h-7 rounded-lg bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="text-xs text-slate-600 leading-relaxed">
                <span class="font-bold text-slate-800">Panduan:</span> 1. Isi Biodata &bull; 2. Pilih Asrama &amp; Kelas &bull; 3. Verifikasi Sekretaris.
                <span class="block text-[11px] text-[#157347] font-medium mt-0.5">NIS boleh dikosongkan jika lupa.</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Panel Kiri Desktop: Panduan & Kontak -->
            <aside class="hidden lg:block lg:col-span-4 space-y-5">
                <!-- Kartu Panduan Pengisian -->
                <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-4 anim-card anim-delay-1 transition-shadow duration-300 hover:shadow-md"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h2 class="text-sm font-bold text-slate-800">Panduan Pengisian</h2>
                    </div>

                    <div class="relative space-y-4 before:absolute before:left-3 before:top-3 before:bottom-3 before:w-0.5 before:bg-emerald-100">
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">1</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Isi Biodata</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Isi identitas diri santri secara lengkap dan teliti.</p>
                            </div>
                        </div>
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">2</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Pilih Asrama &amp; Kelas</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Tentukan penempatan asrama dan tingkatan kelas.</p>
                            </div>
                        </div>
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">3</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Verifikasi Sekretaris</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Data akan diverifikasi oleh tim sekretariat putra.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-[#eef7f2] border border-emerald-200/80 text-[11px] text-[#0f5132] leading-relaxed">
                        Kolom bertanda <span class="text-rose-600 font-bold">*</span> wajib diisi. <strong>NIS boleh dikosongkan</strong> apabila lupa.
                    </div>
                </div>

                <!-- Kartu Kontak Sekretariat -->
                <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-3 anim-card anim-delay-2 transition-shadow duration-300 hover:shadow-md"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2.5">Kontak Sekretariat Putra</h2>
                    <div class="space-y-2.5 text-xs text-slate-600">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-[#157347] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{{ $alamatLembaga }}</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-[#157347] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Jam Layanan: 08.00 &ndash; 16.00 WIB</span>
                        </div>
                        @if(!empty($pengaturans['telepon']))
                            <div class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 text-[#157347] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                                <span class="tabular-nums font-medium">{{ $teleponLembaga }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </aside>

            <!-- Panel Kanan: Formulir Utama atau Halaman Sukses -->
            <section class="lg:col-span-8">
                @if(session('daftar_ulang_sukses'))
                    @php $sukses = session('daftar_ulang_sukses'); @endphp
                    <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-10 text-center space-y-5 anim-card anim-delay-1"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
                        <div class="relative w-16 h-16 mx-auto">
                            <span class="absolute inset-0 rounded-full bg-[#157347]/20 anim-ripple"></span>
                            <div class="relative w-16 h-16 rounded-full bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path class="anim-check-path" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        </div>
                        <div class="space-y-1.5 max-w-md mx-auto">
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Data Daftar Ulang Berhasil Dikirim</h2>
                            <p class="text-xs sm:text-sm text-slate-500">Terima kasih, data pembaruan biodata santri telah diterima dan menunggu verifikasi sekretaris.</p>
                        </div>
                        <div class="max-w-sm mx-auto bg-slate-50/80 border border-slate-200 rounded-xl p-4 text-xs text-left space-y-2">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Nama Santri:</span>
                                <span class="font-bold text-slate-800">{{ $sukses['nama'] ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Waktu Kirim:</span>
                                <span class="font-semibold text-slate-700 tabular-nums">{{ $sukses['waktu'] ?? '-' }} WIB</span>
                            </div>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('publik.daftar-ulang') }}"
                               class="inline-flex items-center justify-center px-6 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5">
                                Kirim Data Santri Lain
                            </a>
                        </div>
                    </div>
                @else
                    <div class="bg-white rounded-xl border border-slate-100 p-5 sm:p-7 space-y-6 anim-card anim-delay-1"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                         x-data="{
                            submitting: false,
                            previewUrl: null,
                            onFileChange(e) {
                                const file = e.target.files[0];
                                this.previewUrl = file ? URL.createObjectURL(file) : null;
                            },
                            formatUpper(el) {
                                const start = el.selectionStart;
                                const end = el.selectionEnd;
                                const next = el.value.toUpperCase();
                                if (el.value !== next) {
                                    el.value = next;
                                    if (start !== null && end !== null) {
                                        el.setSelectionRange(start, end);
                                    }
                                }
                            },
                            formatTitle(el) {
                                const start = el.selectionStart;
                                const end = el.selectionEnd;
                                const next = el.value.replace(/(^|\s)\S/g, ch => ch.toUpperCase());
                                if (el.value !== next) {
                                    el.value = next;
                                    if (start !== null && end !== null) {
                                        el.setSelectionRange(start, end);
                                    }
                                }
                            }
                         }">
                        <div class="border-b border-slate-100 pb-3.5">
                            <h2 class="text-base sm:text-lg font-bold text-slate-900">Formulir Daftar Ulang Santri</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Isi data dengan lengkap dan benar untuk memperbarui catatan santri di sekretariat.</p>
                        </div>

                        @if($errors->any())
                            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                                <div class="font-bold">Mohon periksa kembali isian Anda:</div>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('publik.daftar-ulang.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
                            @csrf

                            <!-- Seksi 1: Identitas Santri -->
                            <div class="space-y-4 anim-card anim-delay-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">1</span>
                                    <h3 class="text-sm font-bold text-slate-800">Identitas Santri</h3>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="nis" class="block text-xs font-semibold text-slate-700 mb-1">NIS (Opsional jika lupa)</label>
                                        <input type="text" id="nis" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 20240105"
                                               class="w-full min-h-[42px] text-sm font-mono rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                    </div>
                                    <div>
                                        <label for="nama" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                                        <input type="text" id="nama" name="nama" required value="{{ old('nama') }}"
                                               placeholder="MASUKKAN NAMA LENGKAP SANTRI"
                                               @input="formatUpper($el)"
                                               class="w-full min-h-[42px] text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('nama')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="tempat_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                                        <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}"
                                               placeholder="Contoh: Muara Enim"
                                               @input="formatTitle($el)"
                                               class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                    </div>
                                    <div>
                                        <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                                               class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                                        <textarea id="alamat" name="alamat" rows="2"
                                                  placeholder="Tuliskan Alamat Rumah Lengkap (RT/RW, Desa, Kecamatan, Kabupaten/Kota, Provinsi)"
                                                  @input="formatTitle($el)"
                                                  class="w-full text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">{{ old('alamat') }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Seksi 2: Data Wali & Kontak -->
                            <div class="space-y-4 border-t border-slate-100 pt-5 anim-card anim-delay-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">2</span>
                                    <h3 class="text-sm font-bold text-slate-800">Data Wali &amp; Kontak</h3>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="nama_wali" class="block text-xs font-semibold text-slate-700 mb-1">Nama Wali</label>
                                        <input type="text" id="nama_wali" name="nama_wali" value="{{ old('nama_wali') }}"
                                               placeholder="NAMA LENGKAP AYAH / IBU / WALI"
                                               @input="formatUpper($el)"
                                               class="w-full min-h-[42px] text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                    </div>
                                    <div>
                                        <label for="hp_wali" class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp Wali</label>
                                        <input type="tel" id="hp_wali" name="hp_wali" value="{{ old('hp_wali') }}" placeholder="Contoh: 081234567890"
                                               class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                    </div>
                                </div>
                            </div>

                            <!-- Seksi 3: Penempatan Pondok -->
                            <div class="space-y-4 border-t border-slate-100 pt-5 anim-card anim-delay-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">3</span>
                                    <h3 class="text-sm font-bold text-slate-800">Penempatan Pondok</h3>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div x-data="{
                                            pilihan: @js(old('kamar', '')),
                                            manual: @js(old('kamar', '')),
                                            daftar: @js($listKamar ?? [])
                                         }"
                                         x-init="if (pilihan && !daftar.includes(pilihan)) { manual = pilihan; pilihan = '__lainnya__'; }">
                                        <label for="kamar_select" class="block text-xs font-semibold text-slate-700 mb-1">Asrama</label>
                                        <template x-if="daftar.length > 0">
                                            <div class="space-y-2">
                                                <select id="kamar_select" x-model="pilihan"
                                                        class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                                    <option value="">-- Pilih Asrama --</option>
                                                    <template x-for="asrama in daftar" :key="asrama">
                                                        <option :value="asrama" x-text="asrama"></option>
                                                    </template>
                                                    <option value="__lainnya__">Lainnya (tulis manual)</option>
                                                </select>
                                                <input type="hidden" name="kamar" :value="pilihan === '__lainnya__' ? manual : pilihan">
                                                <input type="text" x-show="pilihan === '__lainnya__'" x-cloak x-model="manual"
                                                       placeholder="Tulis nama asrama"
                                                       class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                            </div>
                                        </template>
                                        <template x-if="daftar.length === 0">
                                            <input type="text" id="kamar_select" name="kamar" value="{{ old('kamar') }}" placeholder="Contoh: Darussalam 03"
                                                   class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        </template>
                                    </div>

                                    <div>
                                        <label for="kelas" class="block text-xs font-semibold text-slate-700 mb-1">Kelas</label>
                                        <input type="text" id="kelas" name="kelas" value="{{ old('kelas') }}" placeholder="Contoh: VII A / X Aliyah"
                                               class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                    </div>

                                    <div>
                                        <label for="tahun_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tahun Masuk</label>
                                        <input type="text" id="tahun_masuk" name="tahun_masuk" value="{{ old('tahun_masuk') }}" placeholder="Contoh: 2024"
                                               class="w-full min-h-[42px] text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                    </div>
                                </div>
                            </div>

                            <!-- Seksi 4: Foto Santri Terbaru -->
                            <div class="space-y-3 border-t border-slate-100 pt-5 anim-card anim-delay-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">4</span>
                                    <h3 class="text-sm font-bold text-slate-800">Foto Santri Terbaru (Opsional)</h3>
                                </div>

                                <label class="group block border-2 border-dashed border-slate-200 hover:border-[#157347]/70 hover:bg-[#eef7f2]/40 rounded-xl p-4 text-center cursor-pointer bg-slate-50/40 transition-all duration-200">
                                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFileChange">
                                    <template x-if="previewUrl">
                                        <div class="space-y-2">
                                            <img :src="previewUrl" alt="Pratinjau Foto" class="w-20 h-20 rounded-xl object-cover mx-auto border border-slate-200 shadow-xs">
                                            <div class="text-xs font-semibold text-[#157347]">Ganti Foto</div>
                                        </div>
                                    </template>
                                    <template x-if="!previewUrl">
                                        <div class="space-y-1">
                                            <svg class="w-7 h-7 text-slate-400 group-hover:text-[#157347] group-hover:-translate-y-0.5 transition-all duration-200 mx-auto" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <div class="text-xs text-slate-600 font-medium">Unggah foto santri terbaru (JPG/PNG, maks. 2 MB)</div>
                                            <div class="text-xs font-bold text-[#157347]">Pilih File</div>
                                        </div>
                                    </template>
                                </label>
                                @error('foto')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>

                            <button type="submit" :disabled="submitting"
                                    class="w-full py-3.5 px-5 bg-[#157347] hover:bg-[#115e3a] disabled:opacity-60 text-white font-semibold text-sm rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5 active:translate-y-0 cursor-pointer flex items-center justify-center gap-2">
                                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                                <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="submitting ? 'Menyimpan Data...' : 'Kirim Data Daftar Ulang'"></span>
                            </button>
                        </form>
                    </div>
                @endif
            </section>
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-8">
            &copy; {{ date('Y') }} {{ $namaLembaga }} &mdash; Sekretariat Putra
        </p>
    </main>
</body>
</html>
