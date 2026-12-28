<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>PSB Online &mdash; Pondok Pesantren Al-Falah Putak</title>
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
            overflow-x: clip;
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen bg-[#eef3f0]">
    @php
        $logoUrl = (!empty($pengaturans['logo']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturans['logo']))
            ? asset('storage/' . $pengaturans['logo'])
            : asset('images/logo.png');
        $namaLembaga = 'Pondok Pesantren Al-Falah Putak';
        $alamatLembaga = $pengaturans['alamat'] ?? 'Putak, Gelumbang, Muara Enim, Sumatera Selatan';
        $teleponLembaga = $pengaturans['telepon'] ?? '0821-1870-2717';
        $waClean = preg_replace('/[^0-9]/', '', (string) $teleponLembaga);
        if (str_starts_with($waClean, '0')) {
            $waClean = '62' . substr($waClean, 1);
        }
        $waSekretariatUrl = $waClean !== ''
            ? 'https://wa.me/' . $waClean . '?text=' . rawurlencode("Assalamu'alaikum Wr. Wb. Saya ingin bertanya mengenai Pendaftaran Calon Santri Baru (PSB Online) Pondok Pesantren Al-Falah Putak.")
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

    <div x-data="{ activeTab: @js($initialTab), scrolled: false }"
         @scroll.window="scrolled = window.scrollY > 12"
         @resize.window="if (window.innerWidth >= 1024 && activeTab === 'panduan') activeTab = 'formulir'"
         class="min-h-screen flex flex-col">

    <!-- Sticky Header Ramping -->
    <header class="sticky top-0 z-30 w-full text-white border-b border-white/10 transition-all duration-300"
            :class="scrolled ? 'py-2 sm:py-2.5 shadow-[0_10px_28px_-6px_rgba(15,81,50,0.42)]' : 'py-3 sm:py-3.5 shadow-sm'"
            style="background: linear-gradient(110deg, #0f5132 0%, #157347 55%, #198754 100%); transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1);">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex items-center justify-between gap-3">
            <!-- Kiri: Logo + Judul Desktop vs Mobile -->
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ $logoUrl }}"
                     onerror="this.onerror=null;this.src='{{ asset('images/logo.png') }}'"
                     alt="Logo {{ $namaLembaga }}"
                     class="w-9 h-9 sm:w-11 sm:h-11 object-contain shrink-0 transition-transform duration-300 hover:scale-105"
                     style="filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.24));">

                <!-- Desktop -->
                <div class="hidden sm:block min-w-0">
                    <h1 class="text-base lg:text-lg font-extrabold tracking-tight leading-tight">{{ $namaLembaga }}</h1>
                    <p class="text-xs text-emerald-100/95 leading-snug">
                        PSB Online{{ $periodeAktif ? ' - ' . $periodeAktif->nama_periode : '' }}
                    </p>
                </div>

                <!-- Mobile -->
                <div class="sm:hidden min-w-0">
                    <div class="text-[15px] font-extrabold tracking-tight leading-tight">PSB Online</div>
                    <div class="text-[11px] text-emerald-100/95 leading-snug">Ponpes Al-Falah Putak</div>
                </div>
            </div>

            <!-- Kanan Mobile: Pill Emas PANITIA PSB -->
            <div class="md:hidden shrink-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-extrabold tracking-wider uppercase bg-[#f2c14e] text-[#0f3d21] shadow-xs">
                    PANITIA PSB
                </span>
            </div>

            <!-- Kanan Desktop: Pill Switcher -->
            <nav aria-label="Navigasi Tab PSB"
                 class="hidden md:flex items-center gap-1 p-1 rounded-xl bg-white/12 border border-white/20 backdrop-blur-xs shrink-0">
                <button type="button"
                        @click="activeTab = 'formulir'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        :class="activeTab === 'formulir' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 cursor-pointer whitespace-nowrap">
                    Formulir
                </button>
                <button type="button"
                        @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        :class="activeTab === 'status' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 cursor-pointer whitespace-nowrap">
                    Cek Status
                </button>
                <button type="button"
                        @click="activeTab = 'panduan'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        :class="activeTab === 'panduan' ? 'bg-white text-[#0f5132] shadow-xs' : 'text-white/90 hover:text-white hover:bg-white/10'"
                        class="lg:hidden px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 cursor-pointer whitespace-nowrap">
                    Panduan
                </button>
            </nav>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 pt-5 sm:pt-7 pb-8">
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
                <div x-show="activeTab === 'formulir'"
                     {{ $initialTab === 'formulir' ? '' : 'x-cloak' }}
                     x-transition:enter="transition ease-out duration-250"
                     x-transition:enter-start="opacity-0 translate-y-1.5"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-6">
                @if(session('psb_sukses'))
                    @php $sukses = session('psb_sukses'); @endphp
                    <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-10 text-center space-y-5"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                         x-data="{
                            copied: false,
                            kode: @js($sukses['kode_pendaftaran'] ?? '-'),
                            async copyKode() {
                                let success = false;
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    try {
                                        await navigator.clipboard.writeText(this.kode);
                                        success = true;
                                    } catch (e) {
                                        success = false;
                                    }
                                }
                                if (!success) {
                                    try {
                                        const textarea = document.createElement('textarea');
                                        textarea.value = this.kode;
                                        textarea.setAttribute('readonly', '');
                                        textarea.style.position = 'fixed';
                                        textarea.style.opacity = '0';
                                        document.body.appendChild(textarea);
                                        textarea.select();
                                        textarea.setSelectionRange(0, textarea.value.length);
                                        success = document.execCommand('copy');
                                        document.body.removeChild(textarea);
                                    } catch (e) {
                                        success = false;
                                    }
                                }
                                if (success) {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }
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
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Pendaftaran Calon Santri Baru Berhasil Dikirim</h2>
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
                        $alasanTutup = 'Pendaftaran calon santri baru secara daring saat ini sedang ditutup.';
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
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Pendaftaran Calon Santri Baru Sedang Ditutup</h2>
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
                                jenjang: @js((string) old('jenjang', '')),
                                jenis_kelamin: @js((string) old('jenis_kelamin', '')),
                                nama_lengkap: @js((string) old('nama_lengkap', '')),
                                nik: @js((string) $formNikOld),
                                tempat_lahir: @js((string) old('tempat_lahir', '')),
                                tanggal_lahir: @js((string) old('tanggal_lahir', '')),
                                alamat: @js((string) old('alamat', '')),
                                nama_ayah: @js((string) old('nama_ayah', '')),
                                pekerjaan_ayah: @js((string) old('pekerjaan_ayah', '')),
                                nama_ibu: @js((string) old('nama_ibu', '')),
                                pekerjaan_ibu: @js((string) old('pekerjaan_ibu', '')),
                                no_hp_ortu: @js((string) old('no_hp_ortu', '')),
                                alamat_orang_tua: @js((string) old('alamat_orang_tua', ''))
                            },
                            files: {
                                file_nik_kk: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' },
                                file_akta_kelahiran: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' },
                                file_identitas_ortu: { name: '', sizeLabel: '', isImage: false, isPdf: false, previewUrl: '', error: '' }
                            },
                            showStepError(msg) {
                                this.stepError = msg;
                                this.$nextTick(() => this.$refs.stepErrorBox?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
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
                                    this.showStepError('Silakan pilih jenjang pendidikan terlebih dahulu.');
                                    return false;
                                }
                                if (!this.form.jenis_kelamin) {
                                    this.showStepError('Silakan pilih jenis kelamin calon santri.');
                                    return false;
                                }
                                if (!this.form.nama_lengkap.trim()) {
                                    this.showStepError('Nama lengkap calon santri wajib diisi.');
                                    return false;
                                }
                                if (!/^\d{16}$/.test(this.form.nik.trim())) {
                                    this.showStepError('NIK calon santri harus terdiri dari tepat 16 digit angka.');
                                    return false;
                                }
                                if (!this.form.tempat_lahir.trim()) {
                                    this.showStepError('Tempat lahir calon santri wajib diisi.');
                                    return false;
                                }
                                if (!this.form.tanggal_lahir || this.form.tanggal_lahir > '{{ now()->subDay()->toDateString() }}') {
                                    this.showStepError(!this.form.tanggal_lahir
                                        ? 'Tanggal lahir calon santri wajib diisi.'
                                        : 'Tanggal lahir calon santri harus sebelum hari ini.');
                                    return false;
                                }
                                if (!this.form.alamat.trim()) {
                                    this.showStepError('Alamat lengkap calon santri wajib diisi.');
                                    return false;
                                }
                                return true;
                            },
                            validateStep2() {
                                this.stepError = '';
                                if (!this.form.nama_ayah.trim()) {
                                    this.showStepError('Nama lengkap ayah wajib diisi.');
                                    return false;
                                }
                                if (!this.form.pekerjaan_ayah.trim()) {
                                    this.showStepError('Pekerjaan ayah wajib diisi.');
                                    return false;
                                }
                                if (!this.form.nama_ibu.trim()) {
                                    this.showStepError('Nama lengkap ibu wajib diisi.');
                                    return false;
                                }
                                if (!this.form.pekerjaan_ibu.trim()) {
                                    this.showStepError('Pekerjaan ibu wajib diisi.');
                                    return false;
                                }
                                if (!/^[0-9+\-\s]{8,20}$/.test(this.form.no_hp_ortu.trim())) {
                                    this.showStepError('Nomor HP/WhatsApp orang tua harus berisi 8 hingga 20 karakter angka.');
                                    return false;
                                }
                                if (!this.form.alamat_orang_tua.trim()) {
                                    this.showStepError('Alamat lengkap orang tua wajib diisi.');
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
                                if (target === 2) {
                                    if (this.validateStep1()) {
                                        this.step = 2;
                                        window.scrollTo({ top: 140, behavior: 'smooth' });
                                    }
                                    return;
                                }
                                if (target === 3) {
                                    if (!this.validateStep1()) {
                                        return;
                                    }
                                    if (!this.validateStep2()) {
                                        this.step = 2;
                                        return;
                                    }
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
                                    this.showStepError('Ketiga dokumen persyaratan wajib diunggah sebelum mengirim pendaftaran.');
                                    return;
                                }
                                this.submitting = true;
                            }
                         }">

                        <!-- Stepper 3 Langkah -->
                        <div class="flex items-center justify-between gap-1 sm:gap-2 pb-4 border-b border-slate-100">
                            <button type="button" @click="goStep(1)" class="flex items-center gap-1 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step >= 1 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-600'">
                                    <template x-if="step > 1">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </template>
                                    <template x-if="step <= 1"><span>1</span></template>
                                </span>
                                <span class="text-[10.5px] sm:text-xs font-bold transition-colors whitespace-nowrap"
                                      :class="step >= 1 ? 'text-[#0f5132]' : 'text-slate-400'">
                                    <span class="hidden sm:inline">Data Calon Santri</span>
                                    <span class="sm:hidden">Calon Santri</span>
                                </span>
                            </button>

                            <div class="flex-1 min-w-[8px] sm:min-w-[16px] h-0.5 transition-colors" :class="step >= 2 ? 'bg-[#157347]' : 'bg-slate-200'"></div>

                            <button type="button" @click="goStep(2)" class="flex items-center gap-1 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step >= 2 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-500'">
                                    <template x-if="step > 2">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </template>
                                    <template x-if="step <= 2"><span>2</span></template>
                                </span>
                                <span class="text-[10.5px] sm:text-xs font-bold transition-colors whitespace-nowrap"
                                      :class="step >= 2 ? 'text-[#0f5132]' : 'text-slate-400'">
                                    <span class="hidden sm:inline">Data Orang Tua</span>
                                    <span class="sm:hidden">Orang Tua</span>
                                </span>
                            </button>

                            <div class="flex-1 min-w-[8px] sm:min-w-[16px] h-0.5 transition-colors" :class="step >= 3 ? 'bg-[#157347]' : 'bg-slate-200'"></div>

                            <button type="button" @click="goStep(3)" class="flex items-center gap-1 sm:gap-2 text-left cursor-pointer group shrink-0">
                                <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors"
                                      :class="step === 3 ? 'bg-[#157347] text-white' : 'bg-slate-200 text-slate-500'">3</span>
                                <span class="text-[10.5px] sm:text-xs font-bold transition-colors whitespace-nowrap"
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

                        <div x-ref="stepErrorBox" x-show="stepError" x-cloak class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800" x-text="stepError"></div>

                        <form action="{{ route('publik.psb.store') }}" method="POST" enctype="multipart/form-data"
                              autocomplete="off"
                              @keydown.enter="if (step < 3 && $event.target.tagName !== 'TEXTAREA' && $event.target.tagName !== 'BUTTON') { $event.preventDefault(); nextStep(); }"
                              @submit="submitForm($event)" class="space-y-6">
                            @csrf
                            <!-- Honeypot Anti-Spam -->
                            <div class="hidden" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
                            </div>

                            <!-- ==================== STEP 1: DATA CALON SANTRI ==================== -->
                            <div x-show="step === 1"
                                 x-transition:enter="transition ease-out duration-250"
                                 x-transition:enter-start="opacity-0 translate-y-1.5"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="space-y-4">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Step 1 &mdash; Data Calon Santri</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Lengkapi identitas diri calon santri sesuai Kartu Keluarga (KK) atau Akta Kelahiran.</p>
                                </div>

                                <!-- Pilihan Jenjang & Jenis Kelamin Calon Santri -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="jenjang" class="block text-xs font-semibold text-slate-700 mb-1">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                                        <select id="jenjang" name="jenjang" x-model="form.jenjang"
                                                class="w-full min-h-[46px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                            <option value="">-- Pilih Jenjang Pendidikan --</option>
                                            @foreach($jenjangOptions as $j)
                                                <option value="{{ $j }}" @selected((string) old('jenjang', '') === $j)>{{ $j }}</option>
                                            @endforeach
                                        </select>
                                        @error('jenjang')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin Calon Santri <span class="text-rose-500">*</span></label>
                                        <select id="jenis_kelamin" name="jenis_kelamin" x-model="form.jenis_kelamin"
                                                class="w-full min-h-[46px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                            <option value="">-- Pilih Jenis Kelamin --</option>
                                            @foreach($jenisKelaminOptions as $jk)
                                                <option value="{{ $jk }}" @selected((string) old('jenis_kelamin', '') === $jk)>{{ $jk }}</option>
                                            @endforeach
                                        </select>
                                        @error('jenis_kelamin')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                </div>

                                <!-- Nama Lengkap & NIK Calon Santri -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Calon Santri <span class="text-rose-500">*</span></label>
                                        <input type="text" id="nama_lengkap" name="nama_lengkap" autocomplete="off"
                                               x-model="form.nama_lengkap"
                                               @input="onUpperInput($el, 'nama_lengkap')"
                                               placeholder="MASUKKAN NAMA LENGKAP CALON SANTRI"
                                               class="w-full min-h-[44px] text-base sm:text-sm uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('nama_lengkap')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label for="nik" class="block text-xs font-semibold text-slate-700">NIK Calon Santri (16 Digit) <span class="text-rose-500">*</span></label>
                                            <span class="text-[11px] font-mono font-bold tabular-nums"
                                                  :class="form.nik.length === 16 ? 'text-[#157347]' : 'text-slate-400'"
                                                  x-text="form.nik.length + '/16'"></span>
                                        </div>
                                        <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" autocomplete="off"
                                               x-model="form.nik"
                                               @input="onNikInput($el)"
                                               placeholder="Masukkan 16 digit NIK"
                                               class="w-full min-h-[44px] text-base sm:text-sm font-mono rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                        @if(!$isCekStatusSubmitted)
                                            @error('nik')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                        @endif
                                    </div>
                                </div>

                                <!-- Tempat & Tanggal Lahir Calon Santri -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="tempat_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir Calon Santri <span class="text-rose-500">*</span></label>
                                        <input type="text" id="tempat_lahir" name="tempat_lahir" autocomplete="off"
                                               x-model="form.tempat_lahir"
                                               @input="onTitleInput($el, 'tempat_lahir')"
                                               placeholder="Contoh: Muara Enim"
                                               class="w-full min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] transition-colors">
                                        @error('tempat_lahir')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>

                                    <div class="min-w-0">
                                        <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir Calon Santri <span class="text-rose-500">*</span></label>
                                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" autocomplete="off"
                                               max="{{ now()->subDay()->toDateString() }}"
                                               x-model="form.tanggal_lahir"
                                               class="block w-full min-w-0 max-w-full appearance-none min-h-[44px] text-base sm:text-sm rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums transition-colors">
                                        @error('tanggal_lahir')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                </div>

                                <!-- Alamat Lengkap (Title Case) -->
                                <div>
                                    <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Calon Santri <span class="text-rose-500">*</span></label>
                                    <textarea id="alamat" name="alamat" rows="2" autocomplete="off"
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
                            <div x-show="step === 2" x-cloak
                                 x-transition:enter="transition ease-out duration-250"
                                 x-transition:enter-start="opacity-0 translate-y-1.5"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="space-y-4">
                                <div>
                                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Step 2 &mdash; Data Orang Tua / Wali</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Isi data ayah, ibu, dan nomor WhatsApp aktif yang dapat dihubungi oleh panitia PSB.</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="nama_ayah" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Ayah <span class="text-rose-500">*</span></label>
                                        <input type="text" id="nama_ayah" name="nama_ayah" autocomplete="off"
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
                                        <input type="text" id="nama_ibu" name="nama_ibu" autocomplete="off"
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
                                    <input type="tel" id="no_hp_ortu" name="no_hp_ortu" inputmode="tel" autocomplete="off"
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
                                    <textarea id="alamat_orang_tua" name="alamat_orang_tua" rows="2" autocomplete="off"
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
                            <div x-show="step === 3" x-cloak
                                 x-transition:enter="transition ease-out duration-250"
                                 x-transition:enter-start="opacity-0 translate-y-1.5"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="space-y-4">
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

                                <!-- Pengingat Berkas Fisik -->
                                <div class="bg-amber-50/90 border border-amber-200 rounded-xl p-3 sm:p-3.5 flex items-start gap-2.5">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-amber-900">Pengingat Berkas Fisik</div>
                                        <p class="text-[11.5px] sm:text-xs leading-relaxed text-amber-900/90 mt-0.5">
                                            Mohon membawa dokumen fisik yang diunggah di atas saat pengantaran calon santri ke Pondok Pesantren Salafiyah Al-Falah Putak. Terima kasih atas kerja sama Bapak/Ibu.
                                        </p>
                                    </div>
                                </div>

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
                     x-transition:enter="transition ease-out duration-250"
                     x-transition:enter-start="opacity-0 translate-y-1.5"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="scroll-mt-24 bg-white rounded-xl border border-slate-100 p-5 sm:p-7 space-y-4"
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
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Cek Status Pendaftaran Calon Santri</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan Kode Pendaftaran dan 16 digit NIK calon santri untuk memantau hasil verifikasi.</p>
                    </div>

                    <form action="{{ route('publik.psb.cek') }}" method="POST" autocomplete="off" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-start">
                        @csrf
                        <div class="sm:col-span-6">
                            <label for="cek_kode_pendaftaran" class="block text-xs font-semibold text-slate-700 mb-1">Kode Pendaftaran</label>
                            <input type="text" id="cek_kode_pendaftaran" name="kode_pendaftaran" required autocomplete="off"
                                   x-model="cekKode"
                                   @input="formatUpper($el)"
                                   placeholder="Contoh: PSB-{{ date('Y') }}-0001"
                                   class="w-full min-h-[44px] text-base sm:text-sm font-mono uppercase rounded-xl border-slate-200 bg-white focus:border-[#157347] focus:ring-[#157347]">
                            @error('kode_pendaftaran')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-6">
                            <div class="flex items-center justify-between mb-1">
                                <label for="cek_nik" class="block text-xs font-semibold text-slate-700">NIK Calon Santri (16 Digit)</label>
                                <span class="text-[11px] font-mono font-bold tabular-nums"
                                      :class="cekNik.length === 16 ? 'text-[#157347]' : 'text-slate-400'"
                                      x-text="cekNik.length + '/16'"></span>
                            </div>
                            <input type="text" id="cek_nik" name="nik" required inputmode="numeric" maxlength="16" autocomplete="off"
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
                <div x-show="activeTab === 'panduan'" x-cloak
                     x-transition:enter="transition ease-out duration-250"
                     x-transition:enter-start="opacity-0 translate-y-1.5"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="lg:hidden space-y-5">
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
    </main>

    <!-- Footer Sticky di Paling Bawah -->
    <footer class="mt-auto w-full border-t border-emerald-900/10 bg-white/75 backdrop-blur-xs pt-4 pb-24 md:pb-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Pondok Pesantren Salafiyah Al-Falah Putak
        </div>
    </footer>

    <!-- Bottom Navigation Dock ala Android (Mobile Only) -->
    <nav aria-label="Navigasi Bawah PSB"
         class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-6px_24px_rgba(15,23,42,0.08)]"
         style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
        <div class="grid grid-cols-3 gap-1 px-2 pt-1.5">
            <button type="button"
                    @click="activeTab = 'formulir'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                    class="min-h-[52px] flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-all duration-300 cursor-pointer"
                    :class="activeTab === 'formulir' ? 'text-[#157347]' : 'text-slate-500 hover:text-slate-800'">
                <span class="inline-flex items-center justify-center px-4 py-1 rounded-full transition-all duration-300"
                      :class="activeTab === 'formulir' ? 'bg-[#eef7f2] text-[#157347] ring-1 ring-[#157347]/20' : ''">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
                <span class="text-[11px] leading-none transition-all duration-300"
                      :class="activeTab === 'formulir' ? 'font-bold text-[#157347]' : 'font-medium'">Formulir</span>
            </button>

            <button type="button"
                    @click="activeTab = 'status'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                    class="min-h-[52px] flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-all duration-300 cursor-pointer"
                    :class="activeTab === 'status' ? 'text-[#157347]' : 'text-slate-500 hover:text-slate-800'">
                <span class="inline-flex items-center justify-center px-4 py-1 rounded-full transition-all duration-300"
                      :class="activeTab === 'status' ? 'bg-[#eef7f2] text-[#157347] ring-1 ring-[#157347]/20' : ''">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <span class="text-[11px] leading-none transition-all duration-300"
                      :class="activeTab === 'status' ? 'font-bold text-[#157347]' : 'font-medium'">Cek Status</span>
            </button>

            <button type="button"
                    @click="activeTab = 'panduan'; window.scrollTo({ top: 0, behavior: 'smooth' })"
                    class="min-h-[52px] flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-all duration-300 cursor-pointer"
                    :class="activeTab === 'panduan' ? 'text-[#157347]' : 'text-slate-500 hover:text-slate-800'">
                <span class="inline-flex items-center justify-center px-4 py-1 rounded-full transition-all duration-300"
                      :class="activeTab === 'panduan' ? 'bg-[#eef7f2] text-[#157347] ring-1 ring-[#157347]/20' : ''">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <span class="text-[11px] leading-none transition-all duration-300"
                      :class="activeTab === 'panduan' ? 'font-bold text-[#157347]' : 'font-medium'">Panduan</span>
            </button>
        </div>
    </nav>
    </div>
</body>
</html>
