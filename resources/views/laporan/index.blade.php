@extends('layouts.app')

@section('title', 'Rekapitulasi & Laporan')

@section('content')
<div class="space-y-6">
    @php
        $routeCetak = match($tab) {
            'surat-masuk' => route('admin.laporan.cetak.surat-masuk', request()->query()),
            'surat-keluar' => route('admin.laporan.cetak.surat-keluar', request()->query()),
            'santri' => route('admin.laporan.cetak.santri', request()->query()),
            'agenda' => route('admin.laporan.cetak.agenda', request()->query()),
            default => route('admin.laporan.cetak.surat-masuk', request()->query()),
        };
    @endphp

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium mb-1">
                <span>Utama</span>
                <span>/</span>
                <span class="text-[#157347] font-semibold">Rekapitulasi &amp; Laporan</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Rekapitulasi &amp; Laporan Administrasi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pilih modul data, atur periode dan filter, pratinjau data, lalu unduh berkas laporan PDF ber-kop resmi.
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ $routeCetak }}" target="_blank" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm text-white bg-[#157347] hover:bg-[#115e3a] shadow-sm transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak / Unduh PDF</span>
            </a>
        </div>
    </div>

    <!-- 4 Ringkasan Statistik Data -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('admin.laporan.index', ['tab' => 'surat-masuk']) }}" class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 flex items-center justify-between gap-3 hover:border-emerald-200 transition" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="min-w-0">
                <span class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider block">Surat Masuk</span>
                <span class="text-xl sm:text-2xl font-bold text-slate-800 tabular-nums mt-0.5 block">{{ number_format($statistik['total_surat_masuk'] ?? 0) }}</span>
                <span class="text-[11px] text-slate-500 block mt-0.5 truncate">Total seluruh arsip</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
            </div>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'surat-keluar']) }}" class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 flex items-center justify-between gap-3 hover:border-sky-200 transition" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #0284c7;">
            <div class="min-w-0">
                <span class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider block">Surat Keluar</span>
                <span class="text-xl sm:text-2xl font-bold text-slate-800 tabular-nums mt-0.5 block">{{ number_format($statistik['total_surat_keluar'] ?? 0) }}</span>
                <span class="text-[11px] text-slate-500 block mt-0.5 truncate">Nomor resmi terbit</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
            </div>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'santri']) }}" class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 flex items-center justify-between gap-3 hover:border-emerald-200 transition" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="min-w-0">
                <span class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider block">Santri Aktif</span>
                <span class="text-xl sm:text-2xl font-bold text-slate-800 tabular-nums mt-0.5 block">{{ number_format($statistik['santri_aktif'] ?? 0) }}</span>
                <span class="text-[11px] text-slate-500 block mt-0.5 truncate">Terdaftar di pondok</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'agenda']) }}" class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 flex items-center justify-between gap-3 hover:border-amber-200 transition" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #d97706;">
            <div class="min-w-0">
                <span class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider block">Agenda Bulan Ini</span>
                <span class="text-xl sm:text-2xl font-bold text-slate-800 tabular-nums mt-0.5 block">{{ number_format($statistik['agenda_bulan_ini'] ?? 0) }}</span>
                <span class="text-[11px] text-slate-500 block mt-0.5 truncate">Kegiatan terjadwal</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            </div>
        </a>
    </div>

    <!-- Navigasi Tab Jenis Laporan -->
    <div class="bg-white p-1.5 rounded-xl border border-slate-100 flex items-center gap-1.5 overflow-x-auto no-scrollbar" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
        <a href="{{ route('admin.laporan.index', ['tab' => 'surat-masuk']) }}"
           class="whitespace-nowrap px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold transition flex items-center gap-2 {{ $tab === 'surat-masuk' ? 'bg-[#157347] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
            <span>Surat Masuk</span>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'surat-keluar']) }}"
           class="whitespace-nowrap px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold transition flex items-center gap-2 {{ $tab === 'surat-keluar' ? 'bg-[#157347] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
            <span>Surat Keluar</span>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'santri']) }}"
           class="whitespace-nowrap px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold transition flex items-center gap-2 {{ $tab === 'santri' ? 'bg-[#157347] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            <span>Data Santri</span>
        </a>

        <a href="{{ route('admin.laporan.index', ['tab' => 'agenda']) }}"
           class="whitespace-nowrap px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold transition flex items-center gap-2 {{ $tab === 'agenda' ? 'bg-[#157347] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <span>Agenda Kegiatan</span>
        </a>
    </div>

    <!-- Filter Form & Tombol Cetak PDF (Live & Collapsible) -->
    <div x-data="liveFilter({
        hasActiveFilters: {{ request()->hasAny(['dari_tanggal', 'sampai_tanggal', 'status_disposisi', 'status', 'metode_ttd', 'kelas', 'kamar']) ? 'true' : 'false' }},
        activeCount: {{ (request('dari_tanggal') ? 1 : 0) + (request('sampai_tanggal') ? 1 : 0) + (request('status_disposisi') ? 1 : 0) + (request('status') ? 1 : 0) + (request('metode_ttd') ? 1 : 0) + (request('kelas') ? 1 : 0) + (request('kamar') ? 1 : 0) }}
    })" class="space-y-4">
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 space-y-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <form x-ref="filterForm" action="{{ route('admin.laporan.index') }}" method="GET" @submit.prevent="applyLive()">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <!-- Baris Utama: Info Tab + Tombol Filter Lanjutan + Reset -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="px-3 py-1.5 bg-emerald-50 text-[#157347] border border-emerald-200 rounded-xl text-xs font-bold uppercase tracking-wider">
                            Modul: {{ str_replace('-', ' ', ucfirst($tab)) }}
                        </span>
                        <div x-show="loading" x-cloak class="inline-flex items-center gap-1.5 text-xs text-[#157347] font-semibold">
                            <svg class="animate-spin w-3.5 h-3.5 text-[#157347]" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Memperbarui data...</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Tombol Toggle Filter Lanjutan -->
                        <button type="button" @click="showFilters = !showFilters"
                                :class="showFilters || activeCount > 0 ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border font-semibold text-xs sm:text-sm transition shrink-0">
                            <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span>Saring Periode &amp; Kriteria</span>
                            <template x-if="activeCount > 0">
                                <span class="px-1.5 py-0.5 text-[11px] font-bold rounded-full bg-[#157347] text-white tabular-nums" x-text="activeCount"></span>
                            </template>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="showFilters ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Tombol Reset Filter -->
                        <button type="button" @click="resetFilters()"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-xs sm:text-sm transition shrink-0"
                                title="Reset Saring">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <!-- Panel Filter Lanjutan (Disembunyikan secara default) -->
                <div x-show="showFilters" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pt-4 mt-4 border-t border-slate-100">
                    @if($tab !== 'santri')
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Dari Tanggal</label>
                            <input type="date" name="dari_tanggal" value="{{ $dari }}" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
                            <input type="date" name="sampai_tanggal" value="{{ $sampai }}" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        </div>
                    @endif

                    @if($tab === 'surat-masuk')
                        <div class="md:col-span-6">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Status Disposisi</label>
                            <select name="status_disposisi" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                                <option value="">Semua Status</option>
                                <option value="baru" {{ request('status_disposisi') === 'baru' ? 'selected' : '' }}>Baru</option>
                                <option value="diproses" {{ request('status_disposisi') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                <option value="selesai" {{ request('status_disposisi') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </div>
                    @elseif($tab === 'surat-keluar')
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Status Surat</label>
                            <select name="status" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                                <option value="">Semua Status</option>
                                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="final" {{ request('status') === 'final' ? 'selected' : '' }}>Final</option>
                                <option value="terkirim" {{ request('status') === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Metode TTD</label>
                            <select name="metode_ttd" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                                <option value="">Semua Metode</option>
                                <option value="digital" {{ request('metode_ttd') === 'digital' ? 'selected' : '' }}>Digital</option>
                                <option value="basah" {{ request('metode_ttd') === 'basah' ? 'selected' : '' }}>Basah</option>
                            </select>
                        </div>
                    @elseif($tab === 'santri')
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Status Santri</label>
                            <select name="status" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                                <option value="">Semua Status</option>
                                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="lulus" {{ request('status') === 'lulus' ? 'selected' : '' }}>Lulus</option>
                                <option value="pindah" {{ request('status') === 'pindah' ? 'selected' : '' }}>Pindah</option>
                                <option value="keluar" {{ request('status') === 'keluar' ? 'selected' : '' }}>Keluar</option>
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Kelas</label>
                            <input type="text" name="kelas" value="{{ request('kelas') }}" @input="applyLive()" placeholder="Contoh: 1-A" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Kamar</label>
                            <input type="text" name="kamar" value="{{ request('kamar') }}" @input="applyLive()" placeholder="Contoh: Asrama A" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        </div>
                    @elseif($tab === 'agenda')
                        <div class="md:col-span-6">
                            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Status Kegiatan</label>
                            <select name="status" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                                <option value="">Semua Status</option>
                                <option value="rencana" {{ request('status') === 'rencana' ? 'selected' : '' }}>Rencana</option>
                                <option value="berjalan" {{ request('status') === 'berjalan' ? 'selected' : '' }}>Berjalan</option>
                                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="batal" {{ request('status') === 'batal' ? 'selected' : '' }}>Batal</option>
                            </select>
                        </div>
                    @endif
                </div>
            </form>
        </div>

        <!-- Data Container (Live Swappable) -->
        <div id="data-container" class="relative space-y-4">
            <!-- Overlay Indikator Saat Memuat Data -->
            <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 backdrop-blur-[1px] flex items-center justify-center transition-opacity rounded-xl">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white shadow-md border border-slate-200 text-xs font-bold text-[#157347]">
                    <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Memperbarui data laporan...</span>
                </div>
            </div>

            <!-- Pratinjau Tabel Data (Responsive Mobile Cards & Desktop Table) -->
            <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="px-4 py-3.5 sm:px-5 sm:py-4 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-700">Pratinjau Data Laporan</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-emerald-50 text-[#157347] border border-emerald-200">
                            {{ number_format($total) }} baris
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-slate-400">Format: Kertas A4 Otomatis</span>
                        <a href="{{ $routeCetak }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-[#157347] bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Unduh PDF</span>
                        </a>
                    </div>
                </div>

        @if($tab === 'surat-masuk')
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">No. Agenda</th>
                            <th class="py-3.5 px-4">Nomor Surat</th>
                            <th class="py-3.5 px-4">Pengirim</th>
                            <th class="py-3.5 px-4">Perihal</th>
                            <th class="py-3.5 px-4">Tgl Terima</th>
                            <th class="py-3.5 px-4">Status Disposisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono tabular-nums font-bold text-slate-800">{{ $item->no_agenda }}</td>
                                <td class="py-3.5 px-4 font-mono tabular-nums text-xs">{{ $item->no_surat }}</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $item->pengirim }}</td>
                                <td class="py-3.5 px-4">{{ $item->perihal }}</td>
                                <td class="py-3.5 px-4 tabular-nums whitespace-nowrap">{{ $item->tgl_diterima ? $item->tgl_diterima->format('d-m-Y') : '-' }}</td>
                                <td class="py-3.5 px-4 capitalize">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold border {{ $item->status_disposisi === 'selesai' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : ($item->status_disposisi === 'diproses' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                        {{ $item->status_disposisi }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data untuk periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="block md:hidden divide-y divide-slate-100">
                @forelse($data as $item)
                    <div class="p-4 space-y-2 hover:bg-slate-50/60 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-mono tabular-nums font-bold text-[#157347] bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200">
                                Agenda #{{ $item->no_agenda }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold border {{ $item->status_disposisi === 'selesai' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : ($item->status_disposisi === 'diproses' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                {{ ucfirst($item->status_disposisi) }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-800 text-sm leading-snug">{{ $item->perihal }}</p>
                        <div class="text-xs text-slate-500 space-y-0.5">
                            <div><strong class="text-slate-700">Pengirim:</strong> {{ $item->pengirim }}</div>
                            <div><strong class="text-slate-700">No. Surat:</strong> <span class="font-mono tabular-nums">{{ $item->no_surat }}</span></div>
                            <div><strong class="text-slate-700">Diterima:</strong> <span class="tabular-nums">{{ $item->tgl_diterima ? $item->tgl_diterima->format('d-m-Y') : '-' }}</span></div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400 text-xs">Tidak ada data untuk periode ini.</div>
                @endforelse
            </div>

        @elseif($tab === 'surat-keluar')
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Nomor Surat</th>
                            <th class="py-3.5 px-4">Tujuan</th>
                            <th class="py-3.5 px-4">Perihal</th>
                            <th class="py-3.5 px-4">Tgl Surat</th>
                            <th class="py-3.5 px-4">Metode TTD</th>
                            <th class="py-3.5 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono tabular-nums text-xs font-bold text-[#157347]">{{ $item->no_surat }}</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $item->tujuan }}</td>
                                <td class="py-3.5 px-4">{{ $item->perihal }}</td>
                                <td class="py-3.5 px-4 tabular-nums whitespace-nowrap">{{ $item->tgl_surat ? $item->tgl_surat->format('d-m-Y') : '-' }}</td>
                                <td class="py-3.5 px-4 capitalize">{{ $item->metode_ttd }}</td>
                                <td class="py-3.5 px-4 capitalize">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold border {{ $item->status === 'final' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : ($item->status === 'terkirim' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data untuk periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="block md:hidden divide-y divide-slate-100">
                @forelse($data as $item)
                    <div class="p-4 space-y-2 hover:bg-slate-50/60 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono tabular-nums font-bold text-xs text-[#157347] bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200">
                                {{ $item->no_surat }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold border {{ $item->status === 'final' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : ($item->status === 'terkirim' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-800 text-sm leading-snug">{{ $item->perihal }}</p>
                        <div class="text-xs text-slate-500 space-y-0.5">
                            <div><strong class="text-slate-700">Tujuan:</strong> {{ $item->tujuan }}</div>
                            <div><strong class="text-slate-700">Tgl Surat:</strong> <span class="tabular-nums">{{ $item->tgl_surat ? $item->tgl_surat->format('d-m-Y') : '-' }}</span> &bull; TTD: <span class="capitalize">{{ $item->metode_ttd }}</span></div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400 text-xs">Tidak ada data untuk periode ini.</div>
                @endforelse
            </div>

        @elseif($tab === 'santri')
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">NIS</th>
                            <th class="py-3.5 px-4">Nama Lengkap</th>
                            <th class="py-3.5 px-4">Kelas</th>
                            <th class="py-3.5 px-4">Kamar</th>
                            <th class="py-3.5 px-4">Nama Wali</th>
                            <th class="py-3.5 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono tabular-nums font-bold text-slate-800">{{ $item->nis }}</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $item->nama }}</td>
                                <td class="py-3.5 px-4">{{ $item->kelas ?: '-' }}</td>
                                <td class="py-3.5 px-4">{{ $item->kamar ?: '-' }}</td>
                                <td class="py-3.5 px-4">{{ $item->nama_wali ?: '-' }}</td>
                                <td class="py-3.5 px-4 capitalize">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold border {{ $item->status === 'aktif' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data santri ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="block md:hidden divide-y divide-slate-100">
                @forelse($data as $item)
                    <div class="p-4 space-y-1.5 hover:bg-slate-50/60 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono tabular-nums font-bold text-xs text-slate-800 bg-slate-100 px-2.5 py-0.5 rounded-lg">
                                NIS: {{ $item->nis }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold border {{ $item->status === 'aktif' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-800 text-sm">{{ $item->nama }}</p>
                        <div class="text-xs text-slate-500 space-y-0.5">
                            <div><strong class="text-slate-700">Kelas / Kamar:</strong> {{ $item->kelas ?: '-' }} / {{ $item->kamar ?: '-' }}</div>
                            <div><strong class="text-slate-700">Wali:</strong> {{ $item->nama_wali ?: '-' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400 text-xs">Tidak ada data santri ditemukan.</div>
                @endforelse
            </div>

        @elseif($tab === 'agenda')
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Nama Agenda</th>
                            <th class="py-3.5 px-4">Lokasi</th>
                            <th class="py-3.5 px-4">Waktu Mulai</th>
                            <th class="py-3.5 px-4">Penanggung Jawab</th>
                            <th class="py-3.5 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-bold text-slate-800">{{ $item->judul }}</td>
                                <td class="py-3.5 px-4">{{ $item->lokasi ?: '-' }}</td>
                                <td class="py-3.5 px-4 tabular-nums whitespace-nowrap">{{ $item->mulai ? $item->mulai->format('d-m-Y H:i') : '-' }}</td>
                                <td class="py-3.5 px-4">{{ $item->pj->nama ?? '-' }}</td>
                                <td class="py-3.5 px-4 capitalize">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-semibold border {{ $item->status === 'selesai' ? 'bg-slate-100 text-slate-700 border-slate-200' : ($item->status === 'berjalan' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200') }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-400">Tidak ada data agenda untuk periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="block md:hidden divide-y divide-slate-100">
                @forelse($data as $item)
                    <div class="p-4 space-y-1.5 hover:bg-slate-50/60 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500 font-medium tabular-nums">
                                {{ $item->mulai ? $item->mulai->format('d-m-Y H:i') : '-' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold border {{ $item->status === 'selesai' ? 'bg-slate-100 text-slate-700 border-slate-200' : ($item->status === 'berjalan' ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200') }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <p class="font-bold text-slate-800 text-sm leading-snug">{{ $item->judul }}</p>
                        <div class="text-xs text-slate-500 space-y-0.5">
                            <div><strong class="text-slate-700">Lokasi:</strong> {{ $item->lokasi ?: '-' }}</div>
                            <div><strong class="text-slate-700">PJ:</strong> {{ $item->pj->nama ?? '-' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400 text-xs">Tidak ada data agenda untuk periode ini.</div>
                @endforelse
            </div>
        @endif
            </div>
        </div>
    </div>
</div>
@endsection
