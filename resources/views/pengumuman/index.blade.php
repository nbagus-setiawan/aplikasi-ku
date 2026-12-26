@extends('layouts.app')

@section('title', 'Kelola Pengumuman')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-1 font-medium">
                <span>Publikasi &amp; Web</span>
                <span>/</span>
                <span class="text-[#157347] font-semibold">Warta Pengumuman</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Pengumuman &amp; Warta Resmi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola informasi, berita, dan pengumuman resmi yang tayang di portal website pesantren.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.pengumuman.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm text-white bg-[#157347] hover:bg-[#115e3a] shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Buat Pengumuman Baru</span>
            </a>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan Pengumuman & Warta -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Total Warta -->
        <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Warta</span>
                <div class="text-2xl sm:text-3xl font-bold text-slate-800 mt-0.5 tabular-nums">{{ $statistik['total'] ?? 0 }}</div>
                <span class="text-[11px] text-slate-500 font-medium">Seluruh warta</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                </svg>
            </div>
        </div>

        <!-- Terbit -->
        <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#157347]">Terbit</span>
                <div class="text-2xl sm:text-3xl font-bold text-slate-800 mt-0.5 tabular-nums">{{ $statistik['terbit'] ?? 0 }}</div>
                <span class="text-[11px] text-slate-500 font-medium">Tayang di publik</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- Draft -->
        <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #d97706;">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Draft</span>
                <div class="text-2xl sm:text-3xl font-bold text-slate-800 mt-0.5 tabular-nums">{{ $statistik['draft'] ?? 0 }}</div>
                <span class="text-[11px] text-slate-500 font-medium">Belum tayang</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
        </div>

        <!-- Disematkan (Pinned) -->
        <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #7c3aed;">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">Disematkan</span>
                <div class="text-2xl sm:text-3xl font-bold text-slate-800 mt-0.5 tabular-nums">{{ $statistik['disematkan'] ?? 0 }}</div>
                <span class="text-[11px] text-slate-500 font-medium">Warta unggulan</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian (Live & Collapsible) -->
    <div x-data="liveFilter({
        hasActiveFilters: {{ request()->hasAny(['kategori', 'status', 'tgl_mulai']) ? 'true' : 'false' }},
        activeCount: {{ (request('kategori') ? 1 : 0) + (request('status') ? 1 : 0) + (request('tgl_mulai') ? 1 : 0) }}
    })" class="space-y-4">
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-100 space-y-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <form x-ref="filterForm" action="{{ route('admin.pengumuman.index') }}" method="GET" @submit.prevent="applyLive()">
                <!-- Baris Utama: Pencarian Global + Filter Lanjutan + Reset -->
                <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                    <div class="relative flex-1">
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="Cari judul pengumuman, ringkasan, atau isi..."
                               @input="applyLive()"
                               class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:border-[#157347] focus:ring-[#157347] pl-10 pr-10 py-2.5">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <div x-show="loading" x-cloak class="absolute right-3.5 top-3">
                            <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- Tombol Toggle Filter Lanjutan -->
                    <button type="button" @click="showFilters = !showFilters"
                            :class="showFilters || activeCount > 0 ? 'bg-emerald-50 text-[#157347] border-emerald-200' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border font-semibold text-xs sm:text-sm transition shrink-0">
                        <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Lanjutan</span>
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
                            title="Bersihkan Semua Filter">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span class="hidden sm:inline">Reset</span>
                    </button>
                </div>

                <!-- Baris Filter Lanjutan (Kategori, Status, Tanggal) -->
                <div x-show="showFilters" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-3 mt-3 border-t border-slate-100">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Kategori</label>
                        <select name="kategori" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-xs focus:border-[#157347] focus:ring-[#157347] py-2">
                            <option value="">Semua Kategori</option>
                            @foreach($kategoriList ?? ['umum', 'santri', 'wali', 'akademik'] as $kat)
                                <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>{{ ucfirst($kat) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status Publikasi</label>
                        <select name="status" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-xs focus:border-[#157347] focus:ring-[#157347] py-2">
                            <option value="">Semua Status</option>
                            <option value="terbit" {{ request('status') == 'terbit' ? 'selected' : '' }}>Terbit (Publik)</option>
                            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                        <input type="date" name="tgl_mulai" value="{{ request('tgl_mulai') }}" @change="applyLive()" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-xs focus:border-[#157347] focus:ring-[#157347] py-2">
                    </div>
                </div>
            </form>
        </div>

        <!-- List Pengumuman (Responsive Mobile Cards & Desktop Table) -->
        <div id="data-container" class="relative bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <!-- Overlay Indikator Saat Memuat Data -->
            <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 backdrop-blur-[1px] flex items-center justify-center transition-opacity rounded-xl">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white shadow-md border border-slate-200 text-xs font-bold text-[#157347]">
                    <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Menyaring pengumuman...</span>
                </div>
            </div>
        <!-- Desktop Table (md:block) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-xs font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-4 px-5">Judul Pengumuman</th>
                        <th class="py-4 px-5">Kategori</th>
                        <th class="py-4 px-5">Tgl Tayang</th>
                        <th class="py-4 px-5 text-center">Status</th>
                        <th class="py-4 px-5 text-center">Pinned</th>
                        <th class="py-4 px-5 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pengumumans as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    @if($item->gambar)
                                        <img src="{{ asset('storage/' . $item->gambar) }}" alt="Thumb" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center font-bold text-sm uppercase shrink-0 border border-emerald-200">
                                            {{ substr($item->kategori, 0, 2) }}
                                        </div>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.pengumuman.show', $item) }}" class="font-bold text-slate-800 hover:text-[#157347] transition line-clamp-1">
                                            {{ $item->judul }}
                                        </a>
                                        <span class="text-xs text-slate-400 block font-medium mt-0.5">{{ $item->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-5 capitalize">
                                <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-[#157347] border border-emerald-200/70">
                                    {{ $item->kategori }}
                                </span>
                            </td>
                            <td class="py-4 px-5">
                                <span class="text-sm font-bold text-slate-800 block tabular-nums">{{ $item->formatted_tgl_tayang }}</span>
                                @if($item->tgl_kedaluwarsa)
                                    <span class="text-xs text-slate-500 block font-medium tabular-nums">s.d. {{ $item->formatted_tgl_kedaluwarsa }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($item->status === 'terbit')
                                    <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-[#157347] border border-emerald-200">
                                        Terbit
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($item->is_pinned)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-50 text-amber-900 border border-amber-200 rounded-lg text-xs font-bold">
                                        <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                                        <span>Ya</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs font-semibold">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.pengumuman.show', $item) }}" class="p-2 text-[#157347] bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition font-bold" title="Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </a>
                                    <a href="{{ route('admin.pengumuman.edit', $item) }}" class="p-2 text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-xl transition shadow-2xs font-bold" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </a>
                                    <form action="{{ route('admin.pengumuman.destroy', $item) }}" method="POST"
                                          data-konfirmasi="Apakah Anda yakin ingin menghapus pengumuman ini?"
                                          data-judul="Hapus Pengumuman"
                                          data-tombol="Ya, Hapus"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 rounded-xl transition shadow-2xs font-bold" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-400">
                                Tidak ada data pengumuman ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View (block md:hidden) -->
        <div class="block md:hidden divide-y divide-slate-100">
            @forelse($pengumumans as $item)
                <div class="p-4 space-y-3 hover:bg-slate-50/50 transition">
                    <div class="flex items-start gap-3">
                        @if($item->gambar)
                            <img src="{{ asset('storage/' . $item->gambar) }}" alt="Thumb" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-14 h-14 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center font-bold text-sm uppercase shrink-0 border border-emerald-200">
                                {{ substr($item->kategori, 0, 2) }}
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-[#157347] border border-emerald-200/70 capitalize">
                                    {{ $item->kategori }}
                                </span>
                                @if($item->status === 'terbit')
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-[#157347] border border-emerald-200">
                                        Terbit
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Draft
                                    </span>
                                @endif
                                @if($item->is_pinned)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                        <svg class="w-3 h-3 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                                        <span>Pinned</span>
                                    </span>
                                @endif
                            </div>
                            <a href="{{ route('admin.pengumuman.show', $item) }}" class="font-bold text-slate-800 hover:text-[#157347] transition line-clamp-2 text-sm leading-snug">
                                {{ $item->judul }}
                            </a>
                            <div class="flex items-center gap-2 mt-1 text-xs text-slate-500 font-medium tabular-nums">
                                <span>Tayang: {{ $item->formatted_tgl_tayang }}</span>
                                @if($item->tgl_kedaluwarsa)
                                    <span>&bull; s.d. {{ $item->formatted_tgl_kedaluwarsa }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                        <a href="{{ route('admin.pengumuman.show', $item) }}" class="py-2 px-2 text-center text-[#157347] bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl font-semibold text-xs flex items-center justify-center gap-1 transition">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            <span>Detail</span>
                        </a>
                        <a href="{{ route('admin.pengumuman.edit', $item) }}" class="py-2 px-2 text-center text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl font-semibold text-xs flex items-center justify-center gap-1 transition">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            <span>Edit</span>
                        </a>
                        <form action="{{ route('admin.pengumuman.destroy', $item) }}" method="POST"
                              data-konfirmasi="Apakah Anda yakin ingin menghapus pengumuman ini?"
                              data-judul="Hapus Pengumuman"
                              data-tombol="Ya, Hapus"
                              class="inline w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-2 px-2 text-center text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl font-semibold text-xs flex items-center justify-center gap-1 transition">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 text-sm">
                    Tidak ada data pengumuman ditemukan.
                </div>
            @endforelse
        </div>

        @if($pengumumans->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $pengumumans->links() }}
            </div>
        @endif
        </div>
    </div>
</div>
@endsection
