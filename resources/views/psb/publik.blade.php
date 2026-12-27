<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PSB Online &mdash; Pondok Pesantren Al Falah Putak</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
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
        html, body {
            overflow-x: hidden;
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen" style="background-color: #eef3f0;">
    @php
        $logoUrl = (!empty($pengaturans['logo']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturans['logo']))
            ? asset('storage/' . $pengaturans['logo'])
            : asset('images/logo.png');
        $namaLembaga = 'Pondok Pesantren Al Falah Putak';
        $alamatLembaga = $pengaturans['alamat'] ?? 'Putak, Gelumbang, Muara Enim, Sumatera Selatan';
        $teleponLembaga = $pengaturans['telepon'] ?? '0821-1870-2717';
        $waClean = preg_replace('/[^0-9]/', '', (string) $teleponLembaga);
        if (str_starts_with($waClean, '0')) {
            $waClean = '62' . substr($waClean, 1);
        }
        $waSekretariatUrl = $waClean !== ''
            ? 'https://wa.me/' . $waClean . '?text=' . rawurlencode("Assalamu'alaikum Wr. Wb. Saya ingin bertanya mengenai Pendaftaran Santri Baru (PSB Online) Pondok Pesantren Al Falah Putak.")
            : null;

        // Tentukan langkah awal otomatis jika terjadi validation error dari server
        $step1Fields = ['jenjang', 'jenis_kelamin', 'nama_lengkap', 'nik', 'tempat_lahir', 'tanggal_lahir', 'alamat'];
        $step2Fields = ['nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'no_hp_ortu', 'alamat_orang_tua'];
        $step3Fields = ['file_nik_kk', 'file_akta_kelahiran', 'file_identitas_ortu'];

        $initialStep = 1;
        if ($errors->hasAny($step1Fields)) {
            $initialStep = 1;
        } elseif ($errors->hasAny($step2Fields)) {
            $initialStep = 2;
        } elseif ($errors->hasAny($step3Fields)) {
            $initialStep = 3;
        }

        $isCekStatusSubmitted = session()->has('cek_status_result')
            || session()->has('cek_status_error')
            || old('kode_pendaftaran') !== null
            || $errors->has('kode_pendaftaran');
        $formNikOld = $isCekStatusSubmitted ? '' : (string) old('nik', '');
        $initialTab = $isCekStatusSubmitted ? 'status' : 'formulir';
    @endphp

    <div x-data="{ activeTab: @js($initialTab), mobileMenuOpen: false }"
         @keydown.escape.window="mobileMenuOpen = false"
         @resize.window="if (window.innerWidth >= 1024 && activeTab === 'panduan') activeTab = 'formulir'">

    <!-- Hero Header Ramping -->
    <header class="relative z-10 text-white pt-4 pb-11 sm:pt-8 sm:pb-16"
            style="background: linear-gradient(110deg, #0f5132 0%, #157347 55%, #198754 100%);">
        <!-- Lapisan Ornamen Geometris Islami Emas (Terpotong Rapi di Layer Dekoratif) -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
            <svg class="absolute top-0 left-0 w-40 h-40 sm:w-56 sm:h-56 text-[#f2c14e]/35 anim-ornament" viewBox="0 0 200 200" fill="none">
                <circle cx="0" cy="120" r="85" stroke="currentColor" stroke-width="1.2" />
                <circle cx="0" cy="120" r="62" stroke="currentColor" stroke-width="1" />
                <path d="M0 24 L48 72 L0 120 M0 48 L24 72 L0 96 M28 0 L76 48 L28 96 M56 0 L104 48 L56 96" stroke="currentColor" stroke-width="1.2" />
                <rect x="-20" y="30" width="76" height="76" transform="rotate(45 18 68)" stroke="currentColor" stroke-width="1.1" />
            </svg>
            <svg class="absolute top-0 right-0 w-44 h-44 sm:w-64 sm:h-64 text-[#f2c14e]/35 anim-ornament" style="animation-delay: -4s;" viewBox="0 0 220 220" fill="none">
                <circle cx="220" cy="130" r="95" stroke="currentColor" stroke-width="1.2" />
                <circle cx="220" cy="130" r="70" stroke="currentColor" stroke-width="1" />
                <path d="M220 20 L168 72 L220 124 M192 0 L140 52 L192 104 M164 0 L112 52 L164 104" stroke="currentColor" stroke-width="1.2" />
                <rect x="135" y="18" width="78" height="78" transform="rotate(45 174 57)" stroke="currentColor" stroke-width="1.1" />
            </svg>
        </div>

        <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 anim-hero">
            <div class="flex items-center justify-between gap-3 sm:gap-5">
                <!-- Kiri: Logo + Judul + Pill -->
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <img src="{{ $logoUrl }}"
                         onerror="this.onerror=null;this.src='{{ asset('images/logo.png') }}'"
                         alt="Logo {{ $namaLembaga }}"
                         class="w-12 h-12 sm:w-16 sm:h-16 object-contain shrink-0 transition-transform duration-300 hover:scale-105"
                         style="filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.28));">
                    <div class="min-w-0">
                        <h1 class="text-[15px] sm:text-xl font-extrabold leading-snug tracking-tight">{{ $namaLembaga }}</h1>
                        <p class="text-[11px] sm:text-sm text-emerald-100/95 mt-0.5 leading-snug">
                            <span class="sm:hidden">PSB Online{{ $periodeAktif ? ' • ' . $periodeAktif->nama_periode : '' }}</span>
                            <span class="hidden sm:inline">Formulir Pendaftaran Santri Baru (PSB Online){{ $periodeAktif ? ' — ' . $periodeAktif->nama_periode : '' }}</span>
                        </p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-[#f2c14e] text-[#0f3d21] shadow-xs">
                                Panitia PSB
                            </span>
                            <span class="md:hidden inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white/15 text-white border border-white/25"
                                  x-text="activeTab === 'formulir' ? 'Tab: Formulir' : (activeTab === 'status' ? 'Tab: Cek Status' : 'Tab: Panduan')"></span>
                        </div>
                    </div>
                </div>

                <!-- Kanan Mobile: Tombol Hamburger -->
                <button type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        :aria-expanded="mobileMenuOpen ? 'true' : 'false'"
                        aria-label="Buka menu navigasi PSB"
                        class="md:hidden w-11 h-11 rounded-xl bg-white/15 hover:bg-white/25 border border-white/28 text-white flex items-center justify-center shrink-0 transition cursor-pointer">
                    <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Kanan Desktop: Pill Tab Switcher -->
                <nav aria-label="Navigasi Tab PSB"
                     class="hidden md:flex items-center gap-1 p-1 rounded-xl bg-white/12 border border-white/20 backdrop-blur-xs shrink-0">
                    <button type="button"
                            @click="activeTab = 'formulir'"
                            :class="activeTab === 'formulir' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer whitespace-nowrap">
                        Formulir Pendaftaran
                    </button>
                    <button type="button"
                            @click="activeTab = 'status'"
                            :class="activeTab === 'status' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer whitespace-nowrap">
                        Cek Status Pendaftaran
                    </button>
                    <button type="button"
                            @click="activeTab = 'panduan'"
                            :class="activeTab === 'panduan' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                            class="lg:hidden px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer whitespace-nowrap">
                        Panduan &amp; Kontak
                    </button>
                </nav>
            </div>
        </div>
    </header>

    <!-- Overlay Dropdown Menu Hamburger Mobile (Di Luar Header pada Layer z-50) -->
    <div x-show="mobileMenuOpen"
         x-cloak
         class="fixed inset-0 z-50 md:hidden"
         role="dialog"
         aria-modal="true"
         aria-label="Menu Navigasi PSB">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]"
             @click="mobileMenuOpen = false"
             aria-hidden="true"></div>

        <div x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
             class="relative mx-4 mt-20 rounded-2xl bg-white p-2.5 shadow-2xl border border-slate-100 space-y-1 text-slate-800">
            <div class="flex items-center justify-between px-3 py-1.5 border-b border-slate-100 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Menu PSB Online</span>
                <button type="button"
                        @click="mobileMenuOpen = false"
                        aria-label="Tutup menu navigasi PSB"
                        class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <button type="button"
                    @click="activeTab = 'formulir'; mobileMenuOpen = false"
                    :class="activeTab === 'formulir' ? 'bg-[#eef7f2] text-[#0f5132] font-bold' : 'text-slate-700 hover:bg-slate-50 font-semibold'"
                    class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl flex items-center justify-between gap-3 text-left text-sm transition cursor-pointer">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 shrink-0" :class="activeTab === 'formulir' ? 'text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Formulir Pendaftaran</span>
                </span>
                <span x-show="activeTab === 'formulir'" class="w-2 h-2 rounded-full bg-[#157347] shrink-0"></span>
            </button>

            <button type="button"
                    @click="activeTab = 'status'; mobileMenuOpen = false"
                    :class="activeTab === 'status' ? 'bg-[#eef7f2] text-[#0f5132] font-bold' : 'text-slate-700 hover:bg-slate-50 font-semibold'"
                    class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl flex items-center justify-between gap-3 text-left text-sm transition cursor-pointer">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 shrink-0" :class="activeTab === 'status' ? 'text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>Cek Status Pendaftaran</span>
                </span>
                <span x-show="activeTab === 'status'" class="w-2 h-2 rounded-full bg-[#157347] shrink-0"></span>
            </button>

            <button type="button"
                    @click="activeTab = 'panduan'; mobileMenuOpen = false"
                    :class="activeTab === 'panduan' ? 'bg-[#eef7f2] text-[#0f5132] font-bold' : 'text-slate-700 hover:bg-slate-50 font-semibold'"
                    class="w-full min-h-[48px] px-3.5 py-2.5 rounded-xl flex items-center justify-between gap-3 text-left text-sm transition cursor-pointer">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 shrink-0" :class="activeTab === 'panduan' ? 'text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Panduan &amp; Kontak Panitia</span>
                </span>
                <span x-show="activeTab === 'panduan'" class="w-2 h-2 rounded-full bg-[#157347] shrink-0"></span>
            </button>
        </div>
    </div>

    <!-- Konten Utama (Overlap Halus di Atas Hero) -->
    <main class="relative z-20 max-w-6xl mx-auto px-4 sm:px-6 -mt-5 sm:-mt-10 pb-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Panel Kiri Desktop: Panduan 3 Langkah & Kontak Panitia PSB -->
            <aside class="hidden lg:block lg:col-span-4 space-y-5">
                <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-4 anim-card anim-delay-1 transition-shadow duration-300 hover:shadow-md"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h2 class="text-sm font-bold text-slate-800">Panduan Pendaftaran 3 Langkah</h2>
                    </div>

                    <div class="relative space-y-4 before:absolute before:left-3 before:top-3 before:bottom-3 before:w-0.5 before:bg-emerald-100">
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">1</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Data Calon Santri</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Pilih jenjang, jenis kelamin, NIK 16 digit, dan biodata lengkap.</p>
                            </div>
                        </div>
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">2</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Data Orang Tua</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Isi nama ayah/ibu, pekerjaan, nomor WhatsApp aktif, dan alamat.</p>
                            </div>
                        </div>
                        <div class="relative flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">3</span>
                            <div>
                                <div class="text-xs font-bold text-slate-800">Upload Dokumen</div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Unggah KK/KIA, Akta Kelahiran, dan KTP Orang Tua (maks 5 MB).</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-[#eef7f2] border border-emerald-200/80 text-[11px] text-[#0f5132] leading-relaxed">
                        Pendaftaran dapat dipantau statusnya lewat menu Cek Status Pendaftaran.
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-3 anim-card anim-delay-2 transition-shadow duration-300 hover:shadow-md"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2.5">Kontak Panitia PSB</h2>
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
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span class="tabular-nums font-medium">{{ $teleponLembaga }}</span>
                        </div>
                    </div>
                    <button type="button"
                            @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="w-full min-h-[42px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white hover:bg-[#eef7f2] text-[#0f5132] border border-emerald-200 font-bold text-xs transition cursor-pointer">
                        Cek Status Pendaftaran
                    </button>
                </div>
            </aside>

            <!-- Panel Kanan: 1 Tab Aktif Sekaligus (Formulir / Cek Status / Panduan Mobile) -->
            <section class="lg:col-span-8 space-y-6">
                <div x-show="activeTab === 'formulir'" {{ $initialTab === 'formulir' ? '' : 'x-cloak' }} class="space-y-6">
                @if(session('psb_sukses'))
                    @php $sukses = session('psb_sukses'); @endphp
                    <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-10 text-center space-y-5"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                         x-data="{
                            copied: false,
                            kode: @js($sukses['kode_pendaftaran'] ?? '-'),
                            copyKode() {
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(this.kode);
                                }
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            }
                         }">
                        <div class="relative w-16 h-16 mx-auto">
                            <span class="absolute inset-0 rounded-full bg-[#157347]/20 anim-ripple"></span>
                            <div class="relative w-16 h-16 rounded-full bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path class="anim-check-path" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        </div>

                        <div class="space-y-1.5 max-w-md mx-auto">
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Pendaftaran Santri Baru Berhasil Dikirim</h2>
                            <p class="text-xs sm:text-sm text-slate-500">Simpan Kode Pendaftaran berikut untuk memantau hasil verifikasi berkas oleh Panitia PSB.</p>
                        </div>

                        <!-- Kode Pendaftaran Besar + Salin -->
                        <div class="max-w-sm mx-auto p-4 rounded-2xl bg-[#eef7f2] border border-emerald-200 space-y-2.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0f5132]">Kode Pendaftaran Anda</div>
                            <div class="text-2xl sm:text-3xl font-mono font-extrabold tracking-wider text-[#0f5132] tabular-nums" x-text="kode"></div>
                            <button type="button" @click="copyKode()"
                                    class="inline-flex items-center gap-1.5 px-4 min-h-[40px] rounded-lg bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs transition cursor-pointer">
                                <span x-text="copied ? 'Kode Tersalin' : 'Salin Kode'"></span>
                            </button>
                        </div>

                        <div class="max-w-md mx-auto bg-slate-50/80 border border-slate-200 rounded-xl p-4 text-xs text-left space-y-2">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Nama Calon Santri:</span>
                                <span class="font-bold text-slate-800 text-right">{{ $sukses['nama_lengkap'] ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Jenjang Pilihan:</span>
                                <span class="font-semibold text-slate-800">{{ $sukses['jenjang'] ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Periode PSB:</span>
                                <span class="font-semibold text-slate-800">{{ $sukses['periode'] ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Waktu Kirim:</span>
                                <span class="font-semibold text-slate-700 tabular-nums">{{ $sukses['waktu'] ?? '-' }} WIB</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Status Saat Ini:</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">Menunggu Verifikasi</span>
                            </div>
                        </div>

                        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                            <a href="{{ route('publik.psb') }}"
                               class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center px-6 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition-all duration-200 hover:-translate-y-0.5">
                                Daftar Calon Santri Lain
                            </a>
                            <button type="button"
                                    @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition cursor-pointer">
                                Pantau Status Pendaftaran
                            </button>
                        </div>
                    </div>

                @elseif(!$sedangBuka)
                    @php
                        $alasanTutup = 'Pendaftaran santri baru secara daring saat ini sedang ditutup.';
                        if ($periodeAktif && $periodeAktif->kuota !== null && $periodeAktif->sisaKuota() === 0) {
                            $alasanTutup = "Kuota pendaftaran pada {$periodeAktif->nama_periode} telah terpenuhi.";
                        }
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-10 text-center space-y-5"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
                        <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center mx-auto">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>

                        <div class="space-y-2 max-w-lg mx-auto">
                            <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">
                                Pendaftaran Ditutup
                            </span>
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Pendaftaran Santri Baru Sedang Ditutup</h2>
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $alasanTutup }}</p>
                        </div>

                        @if($periodeAktif)
                            <div class="max-w-md mx-auto bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs space-y-1.5">
                                <div class="font-bold text-slate-800">{{ $periodeAktif->nama_periode }}</div>
                                <div class="text-slate-600 tabular-nums">
                                    Jadwal: {{ $periodeAktif->tanggal_buka?->format('d-m-Y') ?? '-' }} s.d. {{ $periodeAktif->tanggal_tutup?->format('d-m-Y') ?? '-' }}
                                </div>
                            </div>
                        @endif

                        <div class="pt-1 flex flex-col sm:flex-row items-center justify-center gap-3">
                            @if($waSekretariatUrl)
                                <a href="{{ $waSekretariatUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition">
                                    <span>Hubungi WhatsApp Panitia PSB</span>
                                </a>
                            @endif
                            <button type="button"
                                    @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition cursor-pointer">
                                Cek Status Pendaftaran
                            </button>
                        </div>
                    </div>

                @else
                    <!-- FORMULIR WIZARD 3 LANGKAH -->
                    <div class="bg-white rounded-xl border border-slate-100 p-5 sm:p-7 space-y-6"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                         x-data="{
                            step: {{ $initialStep }},
                            submitting: false,
                            stepError: '',
                            samakanAlamat: false,
                            form: {
                                jenjang: @js(old('jenjang', '')),
                                jenis_kelamin: @js(old('jenis_kelamin', '')),
                                nama_lengkap: @js(old('nama_lengkap', '')),
                                nik: @js($formNikOld),
                                tempat_lahir: @js(old('tempat_lahir', '')),
                                tanggal_lahir: @js(old('tanggal_lahir', '')),
                                alamat: @js(old('alamat', '')),
                                nama_ayah: @js(old('nama_ayah', '')),
                                pekerjaan_ayah: @js(old('pekerjaan_ayah', '')),
                                nama_ibu: @js(old('nama_ibu', '')),
                                pekerjaan_ibu: @js(old('pekerjaan_ibu', '')),
                                no_hp_ortu: @js(old('no_hp_ortu', '')),
                                alamat_orang_tua: @js(old('alamat_orang_tua', ''))
                            },
                            files: {
                                file_nik_kk: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' },
                                file_akta_kelahiran: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' },
                                file_identitas_ortu: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' }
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
                                const next = el.value.toLowerCase().replace(/(^|[\s.,\/-])([^\s.,\/-])/g, (m, sep, ch) => sep + ch.toUpperCase());
                                if (el.value !== next) {
                                    el.value = next;
                                    if (start !== null && end !== null) {
                                        el.setSelectionRange(start, end);
                                    }
                                }
                            },
                            onUpperInput(el, field) {
                                this.formatUpper(el);
                                this.form[field] = el.value;
                            },
                            onTitleInput(el, field) {
                                this.formatTitle(el);
                                this.form[field] = el.value;
                                if (field === 'alamat' && this.samakanAlamat) {
                                    this.form.alamat_orang_tua = el.value;
                                }
                            },
                            onNikInput(el) {
                                const clean = el.value.replace(/\D/g, '').slice(0, 16);
                                if (el.value !== clean) {
                                    el.value = clean;
                                }
                                this.form.nik = clean;
                            },
                            toggleSamakanAlamat() {
                                if (this.samakanAlamat) {
                                    this.form.alamat_orang_tua = this.form.alamat || '';
                                }
                            },
                            validateStep1() {
                                this.stepError = '';
                                if (!this.form.jenjang) {
                                    this.stepError = 'Silakan pilih jenjang pendidikan terlebih dahulu.';
                                    return false;
                                }
                                if (!this.form.jenis_kelamin) {
                                    this.stepError = 'Silakan pilih jenis kelamin calon santri.';
                                    return false;
                                }
                                if (!this.form.nama_lengkap.trim()) {
                                    this.stepError = 'Nama lengkap calon santri wajib diisi.';
                                    return false;
                                }
                                if (!/^\d{16}$/.test(this.form.nik.trim())) {
                                    this.stepError = 'NIK calon santri harus terdiri dari tepat 16 digit angka.';
                                    return false;
                                }
                                if (!this.form.tempat_lahir.trim()) {
                                    this.stepError = 'Tempat lahir calon santri wajib diisi.';
                                    return false;
                                }
                                if (!this.form.tanggal_lahir || this.form.tanggal_lahir > '{{ now()->subDay()->toDateString() }}') {
                                    this.stepError = !this.form.tanggal_lahir
                                        ? 'Tanggal lahir calon santri wajib diisi.'
                                        : 'Tanggal lahir calon santri harus sebelum hari ini.';
                                    return false;
                                }
                                if (!this.form.alamat.trim()) {
                                    this.stepError = 'Alamat lengkap calon santri wajib diisi.';
                                    return false;
                                }
                                return true;
                            },
                            validateStep2() {
                                this.stepError = '';
                                if (!this.form.nama_ayah.trim()) {
                                    this.stepError = 'Nama lengkap ayah wajib diisi.';
                                    return false;
                                }
                                if (!this.form.pekerjaan_ayah.trim()) {
                                    this.stepError = 'Pekerjaan ayah wajib diisi.';
                                    return false;
                                }
                                if (!this.form.nama_ibu.trim()) {
                                    this.stepError = 'Nama lengkap ibu wajib diisi.';
                                    return false;
                                }
                                if (!this.form.pekerjaan_ibu.trim()) {
                                    this.stepError = 'Pekerjaan ibu wajib diisi.';
                                    return false;
                                }
                                if (!/^[0-9+\-\s]{8,20}$/.test(this.form.no_hp_ortu.trim())) {
                                    this.stepError = 'Nomor HP/WhatsApp orang tua harus berisi 8 hingga 20 karakter angka.';
                                    return false;
                                }
                                if (!this.form.alamat_orang_tua.trim()) {
                                    this.stepError = 'Alamat lengkap orang tua wajib diisi.';
                                    return false;
                                }
                                return true;
                            },
                            nextStep() {
                                this.goStep(this.step + 1);
                            },
                            goStep(target) {
                                if (target < this.step) {
                                    this.stepError = '';
                                    this.step = target;
                                    return;
                                }
                                if (target === 2 && this.validateStep1()) {
                                    this.step = 2;
                                    window.scrollTo({ top: 140, behavior: 'smooth' });
                                } else if (target === 3 && this.validateStep1() && this.validateStep2()) {
                                    this.step = 3;
                                    window.scrollTo({ top: 140, behavior: 'smooth' });
                                }
                            },
                            onFileSelected(event, field) {
                                const input = event.target;
                                const file = input.files && input.files[0] ? input.files[0] : null;
                                this.files[field].error = '';

                                if (this.files[field].previewUrl) {
                                    URL.revokeObjectURL(this.files[field].previewUrl);
                                    this.files[field].previewUrl = '';
                                }

                                if (!file) {
                                    this.files[field] = { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' };
                                    return;
                                }

                                const ext = (file.name.split('.').pop() || '').toLowerCase();
                                const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
                                if (!allowedExt.includes(ext)) {
                                    input.value = '';
                                    this.files[field] = {
                                        name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '',
                                        error: 'Format berkas harus JPG, JPEG, PNG, WEBP, atau PDF.'
                                    };
                                    return;
                                }

                                const maxBytes = 5 * 1024 * 1024;
                                if (file.size > maxBytes) {
                                    input.value = '';
                                    this.files[field] = {
                                        name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '',
                                        error: 'Ukuran berkas melebihi batas maksimal 5 MB.'
                                    };
                                    return;
                                }

                                const isPdf = ext === 'pdf' || file.type === 'application/pdf';
                                const sizeLabel = file.size >= 1048576
                                    ? (file.size / 1048576).toFixed(2) + ' MB'
                                    : Math.max(1, Math.round(file.size / 1024)) + ' KB';

                                this.files[field] = {
                                    name: file.name,
                                    sizeLabel: sizeLabel,
                                    isImage: !isPdf,
                                    isPdf: isPdf,
                                    previewUrl: !isPdf ? URL.createObjectURL(file) : '',
                                    error: ''
                                };
                            },
                            submitForm(e) {
                                this.stepError = '';
                                if (!this.files.file_nik_kk.name || !this.files.file_akta_kelahiran.name || !this.files.file_identitas_ortu.name) {
                                    e.preventDefault();
                                    this.stepError = 'Ketiga dokumen persyaratan wajib diunggah sebelum mengirim pendaftaran.';
                                    return;
                                }
                                this.submitting = true;
                            }
                         }">

                        <!-- Stepper 3 Langkah -->
                        <div class="flex items-center justify-between gap-1.5 sm:gap-2 pb-4 border-b border-slate-100">
                            <button type="button" @click="goStep(1)" class="flex items-center gap-1.5 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step >= 1 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-600'">
                                    <template x-if="step > 1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </template>
                                    <template x-if="step <= 1"><span>1</span></template>
                                </span>
                                <span class="text-[11px] sm:text-xs font-bold transition-colors whitespace-nowrap"
                                      :class="step >= 1 ? 'text-[#0f5132]' : 'text-slate-400'">
                                    <span class="hidden sm:inline">Data Calon Santri</span>
                                    <span class="sm:hidden">Santri</span>
                                </span>
                            </button>

                            <div class="flex-1 min-w-[16px] h-0.5 transition-colors" :class="step >= 2 ? 'bg-[#157347]' : 'bg-slate-200'"></div>

                            <button type="button" @click="goStep(2)" class="flex items-center gap-1.5 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step >= 2 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-500'">
                                    <template x-if="step > 2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </template>
                                    <template x-if="step <= 2"><span>2</span></template>
                                </span>
                                <span class="text-[11px] sm:text-xs font-bold transition-colors whitespace-nowrap"
                                      :class="step >= 2 ? 'text-[#0f5132]' : 'text-slate-400'">
                                    <span class="hidden sm:inline">Data Orang Tua</span>
                                    <span class="sm:hidden">Orang Tua</span>
                                </span>
                            </button>

                            <div class="flex-1 min-w-[16px] h-0.5 transition-colors" :class="step >= 3 ? 'bg-[#157347]' : 'bg-slate-200'"></div>

                            <button type="button" @click="goStep(3)" class="flex items-center gap-1.5 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step === 3 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-500'">3</span>
                                <span class="text-[11px] sm:text-xs font-bold transition-colors whitespace-nowrap"
                                      :class="step === 3 ? 'text-[#0f5132]' : 'text-slate-400'">
                                    <span class="hidden sm:inline">Upload Dokumen</span>
                                    <span class="sm:hidden">Dokumen</span>
                                </span>
                            </button>
                        </div>

                        @if($errors->any() && !$isCekStatusSubmitted)
                            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                                <div class="font-bold">Mohon periksa kembali isian formulir Anda:</div>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div x-show="stepError" x-cloak class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800" x-text="stepError"></div>

                        <form action="{{ route('publik.psb.store') }}" method="POST" enctype="multipart/form-data"
                              @keydown.enter="if (step < 3 && $event.target.tagName !== 'TEXTAREA') { $event.preventDefault(); nextStep(); }"
                              @submit="submitForm($event)" class="space-y-6">
                            @csrf
                            <!-- Honeypot Anti-Spam -->
                            <div class="hidden" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
                            </div>

                            <!-- ==================== STEP 1: DATA CALON SANTRI ==================== -->
                            <div x-show="step === 1" class="space-y-4">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Step 1 &mdash; Data Calon Santri</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Lengkapi identitas diri calon santri sesuai Kartu Keluarga (KK) atau Akta Kelahiran.</p>
                                </div>

                                <!-- Pilihan Jenjang -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-2">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5">
                                        @foreach($jenjangOptions as $j)
                                            <label class="cursor-pointer {{ $j === 'UNIVERSITAS NURUL HUDA' ? 'col-span-2 sm:col-span-1' : '' }}">
                                                <input type="radio" name="jenjang" value="{{ $j }}" x-model="form.jenjang" class="sr-only">
                                                <span class="w-full sm:w-auto flex items-center justify-center min-h-[46px] px-4 py-2 rounded-xl text-[13px] font-bold border transition-all text-center"
                                                      :class="form.jenjang === @js($j)
                                                          ? 'bg-[#157347] text-white border-[#157347] shadow-xs'
                                                          : 'bg-white text-slate-700 border-slate-200 hover:border-[#157347]/60 hover:bg-[#eef7f2]/50'">
                                                    {{ $j }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('jenjang')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <!-- Jenis Kelamin & NIK -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin <span class="text-rose-500">*</span></label>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            @foreach($jenisKelaminOptions as $jk)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="jenis_kelamin" value="{{ $jk }}" x-model="form.jenis_kelamin" class="sr-only">
                                                    <span class="flex items-center justify-center min-h-[46px] px-3 rounded-xl text-[13px] font-bold border transition-all"
                                                          :class="form.jenis_kelamin === @js($jk)
                                                              ? 'bg-[#157347] text-white border-[#157347] shadow-xs'
                                                              : 'bg-white text-slate-700 border-slate-200 hover:border-[#157347]/60'">
                                                        {{ $jk }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('jenis_kelamin')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label for="nik" class="block text-xs font-semibold text-slate-700">NIK (16 Digit) <span class="text-rose-500">*</span></label>
                                            <span class="text-[11px] font-mono font-bold tabular-nums"
                                                  :class="form.nik.length === 16 ? 'text-[#157347]' : 'text-slate-400'"
                                                  x-text="form.nik.length + '/16'"></span>
                                        </div>
                                        <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16"
                                                x-model="form.nik"
                                                @input="onNikInput($el)"
                                                placeholder="Masukkan 16 digit NIK"
                                                class="w-full min-h-[44px] text-base sm:text-sm font-mono rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                        @if(!$isCekStatusSubmitted)
                                            @error('nik')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                        @endif
                                    </div>
                                </div>

                                <!-- Nama Lengkap (ALL CAPS) -->
                                <div>
                                    <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Calon Santri <span class="text-rose-500">*</span></label>
                                    <input type="text" id="nama_lengkap" name="nama_lengkap"
                                           x-model="form.nama_lengkap"
                                           @input="onUpperInput($el, 'nama_lengkap')"
                                           placeholder="MASUKKAN NAMA LENGKAP CALON SANTRI"
                                           class="w-full min-h-[44px] text-base sm:text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                    @error('nama_lengkap')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <!-- Tempat & Tanggal Lahir -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="tempat_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir <span class="text-rose-500">*</span></label>
                                        <input type="text" id="tempat_lahir" name="tempat_lahir"
                                               x-model="form.tempat_lahir"
                                               @input="onTitleInput($el, 'tempat_lahir')"
                                               placeholder="Contoh: Muara Enim"
                                               class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('tempat_lahir')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div class="min-w-0">
                                        <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir <span class="text-rose-500">*</span></label>
                                        <input type="date" id="tanggal_lahir" name="tanggal_lahir"
                                               max="{{ now()->subDay()->toDateString() }}"
                                               x-model="form.tanggal_lahir"
                                               class="block w-full min-w-0 max-w-full appearance-none min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                        @error('tanggal_lahir')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                </div>

                                <!-- Alamat Lengkap (Title Case) -->
                                <div>
                                    <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Calon Santri <span class="text-rose-500">*</span></label>
                                    <textarea id="alamat" name="alamat" rows="2"
                                              x-model="form.alamat"
                                              @input="onTitleInput($el, 'alamat')"
                                              placeholder="Tuliskan Alamat Lengkap (Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kabupaten)"
                                              class="w-full text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors"></textarea>
                                    @error('alamat')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <div class="pt-2 flex justify-end">
                                    <button type="button" @click="goStep(2)"
                                            class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition-all cursor-pointer">
                                        <span>Lanjut ke Data Orang Tua</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            </div>

                            <!-- ==================== STEP 2: DATA ORANG TUA ==================== -->
                            <div x-show="step === 2" x-cloak class="space-y-4">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Step 2 &mdash; Data Orang Tua / Wali</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Isi data ayah, ibu, dan nomor WhatsApp aktif yang dapat dihubungi oleh panitia PSB.</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="nama_ayah" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Ayah <span class="text-rose-500">*</span></label>
                                        <input type="text" id="nama_ayah" name="nama_ayah"
                                               x-model="form.nama_ayah"
                                               @input="onUpperInput($el, 'nama_ayah')"
                                               placeholder="MASUKKAN NAMA LENGKAP AYAH"
                                               class="w-full min-h-[44px] text-base sm:text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('nama_ayah')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label for="pekerjaan_ayah" class="block text-xs font-semibold text-slate-700 mb-1">Pekerjaan Ayah <span class="text-rose-500">*</span></label>
                                        <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah"
                                               x-model="form.pekerjaan_ayah"
                                               @input="onTitleInput($el, 'pekerjaan_ayah')"
                                               placeholder="Contoh: Wiraswasta / Petani"
                                               class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('pekerjaan_ayah')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label for="nama_ibu" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Ibu <span class="text-rose-500">*</span></label>
                                        <input type="text" id="nama_ibu" name="nama_ibu"
                                               x-model="form.nama_ibu"
                                               @input="onUpperInput($el, 'nama_ibu')"
                                               placeholder="MASUKKAN NAMA LENGKAP IBU"
                                               class="w-full min-h-[44px] text-base sm:text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('nama_ibu')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label for="pekerjaan_ibu" class="block text-xs font-semibold text-slate-700 mb-1">Pekerjaan Ibu <span class="text-rose-500">*</span></label>
                                        <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu"
                                               x-model="form.pekerjaan_ibu"
                                               @input="onTitleInput($el, 'pekerjaan_ibu')"
                                               placeholder="Contoh: Ibu Rumah Tangga"
                                               class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('pekerjaan_ibu')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                </div>

                                <div>
                                    <label for="no_hp_ortu" class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp Orang Tua <span class="text-rose-500">*</span></label>
                                    <input type="tel" id="no_hp_ortu" name="no_hp_ortu" inputmode="tel"
                                           x-model="form.no_hp_ortu"
                                           placeholder="Contoh: 081234567890"
                                           class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                    @error('no_hp_ortu')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <div class="space-y-2">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                                        <label for="alamat_orang_tua" class="block text-xs font-semibold text-slate-700">Alamat Orang Tua <span class="text-rose-500">*</span></label>
                                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#0f5132] cursor-pointer">
                                            <input type="checkbox" x-model="samakanAlamat" @change="toggleSamakanAlamat()"
                                                   class="w-4 h-4 rounded text-[#157347] border-slate-300 focus:ring-[#157347]">
                                            <span>Samakan dengan alamat calon santri</span>
                                        </label>
                                    </div>
                                    <textarea id="alamat_orang_tua" name="alamat_orang_tua" rows="2"
                                              x-model="form.alamat_orang_tua"
                                              @input="samakanAlamat = false; onTitleInput($el, 'alamat_orang_tua')"
                                              placeholder="Tuliskan Alamat Lengkap Orang Tua"
                                              class="w-full text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors"></textarea>
                                    @error('alamat_orang_tua')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <div class="pt-2 flex flex-col-reverse sm:flex-row items-center justify-between gap-3">
                                    <button type="button" @click="goStep(1)"
                                            class="w-full sm:w-auto min-h-[48px] px-5 py-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-sm rounded-xl transition cursor-pointer">
                                        Kembali
                                    </button>
                                    <button type="button" @click="goStep(3)"
                                            class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-sm transition-all cursor-pointer">
                                        <span>Lanjut ke Upload Dokumen</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            </div>

                            <!-- ==================== STEP 3: UPLOAD DOKUMEN ==================== -->
                            <div x-show="step === 3" x-cloak class="space-y-4">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Step 3 &mdash; Upload Dokumen Pendukung (Maks 5 MB)</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Unggah foto atau pindaian dokumen yang jelas dalam format JPG, PNG, WEBP, atau PDF (maksimal 5 MB per berkas).</p>
                                </div>

                                @php
                                    $dokumenFields = [
                                        ['name' => 'file_nik_kk', 'label' => 'Foto / Scan KK atau KIA / KTP (Unggah NIK)'],
                                        ['name' => 'file_akta_kelahiran', 'label' => 'Akta Kelahiran Calon Santri'],
                                        ['name' => 'file_identitas_ortu', 'label' => 'Kartu Identitas Orang Tua (KTP Ayah/Ibu)'],
                                    ];
                                @endphp

                                @foreach($dokumenFields as $df)
                                    @php $fname = $df['name']; @endphp
                                    <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/50 p-4 space-y-2.5 transition-colors"
                                         :class="files.{{ $fname }}.name ? 'border-[#157347]/60 bg-[#eef7f2]/30' : ''">
                                        <div class="text-xs font-bold text-slate-800">
                                            {{ $df['label'] }} <span class="text-rose-500">*</span>
                                        </div>

                                        <input type="file" id="{{ $fname }}" name="{{ $fname }}"
                                               accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                               class="hidden"
                                               @change="onFileSelected($event, '{{ $fname }}')">

                                        <!-- Keadaan Sudah Pilih File -->
                                        <template x-if="files.{{ $fname }}.name">
                                            <div class="bg-white rounded-xl border border-slate-200 p-3 flex items-center justify-between gap-3">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <template x-if="files.{{ $fname }}.isImage && files.{{ $fname }}.previewUrl">
                                                        <img :src="files.{{ $fname }}.previewUrl" alt="Pratinjau"
                                                             class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0">
                                                    </template>
                                                    <template x-if="files.{{ $fname }}.isPdf">
                                                        <div class="w-12 h-12 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-extrabold text-[11px] flex items-center justify-center shrink-0">
                                                            PDF
                                                        </div>
                                                    </template>
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-bold text-slate-800 truncate" x-text="files.{{ $fname }}.name"></div>
                                                        <div class="text-[11px] font-semibold text-[#157347] tabular-nums mt-0.5"
                                                             x-text="files.{{ $fname }}.sizeLabel + ' • Siap Dikirim'"></div>
                                                    </div>
                                                </div>
                                                <label for="{{ $fname }}"
                                                       class="shrink-0 min-h-[44px] inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] font-bold text-xs cursor-pointer transition">
                                                    Ganti File
                                                </label>
                                            </div>
                                        </template>

                                        <!-- Keadaan Belum Pilih File -->
                                        <template x-if="!files.{{ $fname }}.name">
                                            <div class="py-3 text-center space-y-2.5">
                                                <p class="text-xs text-slate-500">Format JPG, PNG, WEBP, atau PDF maksimal 5 MB</p>
                                                <label for="{{ $fname }}"
                                                       class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 font-bold text-xs shadow-2xs cursor-pointer transition">
                                                    Pilih Berkas / Kamera
                                                </label>
                                            </div>
                                        </template>

                                        <p x-show="files.{{ $fname }}.error" x-cloak class="text-xs font-semibold text-rose-600" x-text="files.{{ $fname }}.error"></p>
                                        @error($fname)<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach

                                <div class="pt-2 flex flex-col-reverse sm:flex-row items-center justify-between gap-3">
                                    <button type="button" @click="goStep(2)"
                                            class="w-full sm:w-auto min-h-[48px] px-5 py-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-sm rounded-xl transition cursor-pointer">
                                        Kembali
                                    </button>
                                    <button type="submit" :disabled="submitting"
                                            class="w-full sm:flex-1 min-h-[48px] py-3.5 px-6 bg-[#157347] hover:bg-[#115e3a] disabled:opacity-60 text-white font-semibold text-sm rounded-xl shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
                                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span x-text="submitting ? 'Mengirim Pendaftaran...' : 'Kirim Pendaftaran PSB'"></span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
                </div>

                <!-- BAGIAN CEK STATUS PENDAFTARAN (#cek-status) -->
                <div id="cek-status"
                     x-show="activeTab === 'status'"
                     {{ $initialTab === 'status' ? '' : 'x-cloak' }}
                     class="bg-white rounded-xl border border-slate-100 p-5 sm:p-7 space-y-4"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                     x-data="{
                        cekKode: @js((string) old('kode_pendaftaran', '')),
                        cekNik: @js((string) ($isCekStatusSubmitted ? old('nik', '') : '')),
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
                            this.cekKode = el.value;
                        },
                        onCekNikInput(el) {
                            const clean = el.value.replace(/\D/g, '').slice(0, 16);
                            if (el.value !== clean) {
                                el.value = clean;
                            }
                            this.cekNik = clean;
                        }
                     }">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Cek Status Pendaftaran PSB</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan Kode Pendaftaran dan 16 digit NIK calon santri untuk memantau hasil verifikasi.</p>
                    </div>

                    <form action="{{ route('publik.psb.cek') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-start">
                        @csrf
                        <div class="sm:col-span-6">
                            <label for="cek_kode_pendaftaran" class="block text-xs font-semibold text-slate-700 mb-1">Kode Pendaftaran</label>
                            <input type="text" id="cek_kode_pendaftaran" name="kode_pendaftaran" required
                                   x-model="cekKode"
                                   @input="formatUpper($el)"
                                   placeholder="Contoh: PSB-{{ date('Y') }}-0001"
                                   class="w-full min-h-[44px] text-base sm:text-sm font-mono uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                            @error('kode_pendaftaran')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-6">
                            <div class="flex items-center justify-between mb-1">
                                <label for="cek_nik" class="block text-xs font-semibold text-slate-700">NIK (16 Digit)</label>
                                <span class="text-[11px] font-mono font-bold tabular-nums"
                                      :class="cekNik.length === 16 ? 'text-[#157347]' : 'text-slate-400'"
                                      x-text="cekNik.length + '/16'"></span>
                            </div>
                            <input type="text" id="cek_nik" name="nik" required inputmode="numeric" maxlength="16"
                                   x-model="cekNik"
                                   @input="onCekNikInput($el)"
                                   placeholder="16 digit NIK"
                                   class="w-full min-h-[44px] text-base sm:text-sm font-mono rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                            @if($isCekStatusSubmitted)
                                @error('nik')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div class="sm:col-span-12">
                            <button type="submit"
                                    class="w-full min-h-[48px] px-5 py-3 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm rounded-xl shadow-xs transition cursor-pointer">
                                Periksa Status Pendaftaran
                            </button>
                        </div>
                    </form>

                    @if($cekStatusError)
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            {{ $cekStatusError }}
                        </div>
                    @endif

                    @if($cekStatusResult)
                        <div class="p-4 sm:p-5 rounded-xl bg-[#eef7f2]/70 border border-emerald-200 space-y-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-200/70 pb-3">
                                <div>
                                    <div class="text-[11px] text-slate-500">Kode Pendaftaran</div>
                                    <div class="text-base font-mono font-extrabold text-[#0f5132]">{{ $cekStatusResult['kode_pendaftaran'] }}</div>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $cekStatusResult['status_badge_class'] ?? '' }}">
                                    {{ $cekStatusResult['status_label'] }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Nama Calon Santri</span>
                                    <span class="font-bold text-slate-900">{{ $cekStatusResult['nama_lengkap'] }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Jenjang &amp; Periode</span>
                                    <span class="font-semibold text-slate-800">{{ $cekStatusResult['jenjang'] }} &bull; {{ $cekStatusResult['periode'] }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Tanggal Daftar</span>
                                    <span class="font-semibold text-slate-700 tabular-nums">{{ $cekStatusResult['tanggal_daftar'] ?? '-' }} WIB</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 block text-[11px]">Waktu Verifikasi</span>
                                    <span class="font-semibold text-slate-700 tabular-nums">{{ $cekStatusResult['diverifikasi_at'] ? $cekStatusResult['diverifikasi_at'] . ' WIB' : 'Belum diverifikasi' }}</span>
                                </div>
                            </div>

                            @if(!empty($cekStatusResult['catatan_verifikasi']))
                                <div class="p-3 rounded-lg bg-white border border-emerald-200 text-slate-700">
                                    <span class="font-bold text-slate-800">Catatan Panitia PSB:</span>
                                    <span>{{ $cekStatusResult['catatan_verifikasi'] }}</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- TAB PANDUAN & KONTAK PANITIA (MOBILE & TABLET) -->
                <div x-show="activeTab === 'panduan'" x-cloak class="lg:hidden space-y-5">
                    <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-4"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                            <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <h2 class="text-base font-bold text-slate-800">Panduan Pendaftaran 3 Langkah</h2>
                        </div>

                        <div class="relative space-y-4 before:absolute before:left-3 before:top-3 before:bottom-3 before:w-0.5 before:bg-emerald-100">
                            <div class="relative flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">1</span>
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Data Calon Santri</div>
                                    <p class="text-xs text-slate-500 mt-0.5">Pilih jenjang, jenis kelamin, NIK 16 digit, dan biodata lengkap.</p>
                                </div>
                            </div>
                            <div class="relative flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">2</span>
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Data Orang Tua</div>
                                    <p class="text-xs text-slate-500 mt-0.5">Isi nama ayah/ibu, pekerjaan, nomor WhatsApp aktif, dan alamat.</p>
                                </div>
                            </div>
                            <div class="relative flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-[#157347] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums ring-4 ring-white">3</span>
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Upload Dokumen</div>
                                    <p class="text-xs text-slate-500 mt-0.5">Unggah KK/KIA, Akta Kelahiran, dan KTP Orang Tua (maks 5 MB).</p>
                                </div>
                            </div>
                        </div>

                        <button type="button"
                                @click="activeTab = 'formulir'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                class="w-full min-h-[48px] inline-flex items-center justify-center px-5 py-3 rounded-xl bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-sm transition cursor-pointer">
                            Isi Formulir Pendaftaran
                        </button>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-100 p-5 space-y-3.5"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
                        <h2 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2.5">Kontak Panitia PSB</h2>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                                <span class="tabular-nums font-medium">{{ $teleponLembaga }}</span>
                            </div>
                        </div>

                        <div class="pt-1 space-y-2.5">
                            @if($waSekretariatUrl)
                                <a href="{{ $waSekretariatUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full min-h-[48px] inline-flex items-center justify-center px-5 py-3 rounded-xl bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] border border-emerald-200 font-semibold text-sm transition">
                                    Hubungi WhatsApp Panitia PSB
                                </a>
                            @endif
                            <button type="button"
                                    @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    class="w-full min-h-[48px] inline-flex items-center justify-center px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold text-sm transition cursor-pointer">
                                Cek Status Pendaftaran
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-8">
            &copy; {{ date('Y') }} {{ $namaLembaga }} &mdash; Panitia Penerimaan Santri Baru
        </p>
    </main>
    </div>
</body>
</html>
