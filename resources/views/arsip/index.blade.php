<x-app-layout>
    @section('title', 'Arsip Dokumen')

    <div class="space-y-6 pb-12">
        <!-- Header Judul & Tombol Aksi -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1.5 font-medium">
                    <span>Agenda & Arsip</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Arsip Dokumen</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Arsip Digital Dokumen Pesantren</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Penyimpanan terpusat dokumen resmi, SK, piagam, berkas legalitas, dan tautan surat dinas.</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.arsip.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm active:scale-[0.98] transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah Dokumen Arsip</span>
                </a>
            </div>
        </div>

        <!-- 4 Kartu Ringkasan Arsip Dokumen -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Total Dokumen -->
            <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Arsip</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-0.5 tabular-nums">{{ $statistik['total'] ?? 0 }}</div>
                    <span class="text-[11px] text-slate-500 font-medium">Dokumen digital</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#157347] border border-emerald-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                    </svg>
                </div>
            </div>

            <!-- Kategori -->
            <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #7c3aed;">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-violet-700">Kategori</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-0.5 tabular-nums">{{ $statistik['kategori'] ?? 0 }}</div>
                    <span class="text-[11px] text-slate-500 font-medium">Klasifikasi arsip</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-700 border border-violet-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </div>
            </div>

            <!-- Tahun Ini -->
            <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #d97706;">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Tahun Ini</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-0.5 tabular-nums">{{ $statistik['tahun_ini'] ?? 0 }}</div>
                    <span class="text-[11px] text-slate-500 font-medium tabular-nums">Tahun {{ date('Y') }}</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>

            <!-- Tertaut Surat -->
            <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #0284c7;">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Tertaut Surat</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-0.5 tabular-nums">{{ $statistik['tertaut'] ?? 0 }}</div>
                    <span class="text-[11px] text-slate-500 font-medium">Surat masuk / keluar</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-700 border border-sky-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Filter & Pencarian (Live & Collapsible) -->
        <div x-data="liveFilter({
            hasActiveFilters: {{ request()->hasAny(['kategori', 'tahun']) ? 'true' : 'false' }},
            activeCount: {{ (request('kategori') ? 1 : 0) + (request('tahun') ? 1 : 0) }}
        })" class="space-y-4">
            <div class="bg-white rounded-xl border border-slate-100 p-4 sm:p-5 space-y-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <form x-ref="filterForm" method="GET" action="{{ route('admin.arsip.index') }}" @submit.prevent="applyLive()">
                    <!-- Baris Utama: Pencarian Global + Filter Lanjutan + Reset -->
                    <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                        <div class="relative flex-1">
                            <input type="text" name="q" value="{{ request('q') }}"
                                   placeholder="Cari judul berkas, nama dokumen, kategori, atau nomor surat..."
                                   @input="applyLive()"
                                   class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] pl-10 pr-10 py-2.5 shadow-2xs transition" />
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
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border font-semibold text-xs sm:text-sm shadow-2xs transition shrink-0">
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
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 hover:border-rose-200 font-semibold text-xs sm:text-sm shadow-2xs transition shrink-0"
                                title="Bersihkan Semua Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="hidden sm:inline">Reset</span>
                        </button>
                    </div>

                    <!-- Baris Filter Lanjutan (Kategori & Tahun) -->
                    <div x-show="showFilters" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-3 mt-3 border-t border-slate-100">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kategori Dokumen</label>
                            <select name="kategori" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] py-2">
                                <option value="">Semua Kategori</option>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>
                                        {{ $kat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tahun Dokumen</label>
                            <select name="tahun" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] py-2 font-mono tabular-nums">
                                <option value="">Semua Tahun</option>
                                @foreach ($tahunList as $th)
                                    <option value="{{ $th }}" {{ request('tahun') == $th ? 'selected' : '' }}>
                                        {{ $th }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            <div id="data-container" class="relative space-y-4">
                <!-- Overlay Indikator Saat Memuat Data -->
                <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 backdrop-blur-[1px] flex items-center justify-center transition-opacity rounded-xl">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white shadow-md border border-slate-200 text-xs font-bold text-[#157347]">
                        <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Menyaring dokumen arsip...</span>
                    </div>
                </div>

        <!-- TAMPILAN DESKTOP: TABEL ARSIP -->
        <div class="hidden md:block bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-600 font-bold uppercase text-[11px] tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5">Judul Dokumen</th>
                            <th class="px-5 py-3.5">Kategori & Tahun</th>
                            <th class="px-5 py-3.5">Tautan Surat Terkait</th>
                            <th class="px-5 py-3.5 text-center">Tipe Berkas</th>
                            <th class="px-5 py-3.5 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($arsips as $item)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.arsip.show', $item) }}" class="font-bold text-slate-900 hover:text-[#157347] transition">
                                        {{ $item->judul }}
                                    </a>
                                    @if ($item->keterangan)
                                        <p class="text-xs text-slate-500 truncate max-w-sm mt-0.5 font-normal">{{ $item->keterangan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 bg-emerald-50 text-[#157347] border border-emerald-200/70 font-bold rounded-lg text-xs">
                                        {{ $item->kategori }}
                                    </span>
                                    <span class="text-slate-500 ml-1.5 font-mono font-bold text-xs tabular-nums">({{ $item->tahun }})</span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($item->suratMasuk)
                                        <div class="text-xs">
                                            <span class="text-[#157347] font-bold">[Surat Masuk]</span>
                                            <a href="{{ route('admin.surat-masuk.show', $item->suratMasuk) }}" class="underline font-semibold text-slate-800 ml-1 hover:text-[#157347]" target="_blank">
                                                #{{ $item->suratMasuk->no_agenda }} ({{ $item->suratMasuk->no_surat }})
                                            </a>
                                        </div>
                                    @elseif ($item->suratKeluar)
                                        <div class="text-xs">
                                            <span class="text-sky-700 font-bold">[Surat Keluar]</span>
                                            <a href="{{ route('admin.surat-keluar.show', $item->suratKeluar) }}" class="underline font-semibold text-slate-800 ml-1 hover:text-sky-700" target="_blank">
                                                {{ $item->suratKeluar->no_surat }}
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs font-medium">- Tidak Ditautkan -</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                    <span class="uppercase px-2.5 py-1 rounded-lg text-xs font-bold tracking-wider {{ $item->is_pdf ? 'bg-rose-50 text-rose-700 border border-rose-200/80' : ($item->is_image ? 'bg-sky-50 text-sky-700 border border-sky-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80') }}">
                                        {{ $item->file_extension }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Lihat Detail -->
                                        <a href="{{ route('admin.arsip.show', $item) }}" title="Lihat Detail & Pratinjau"
                                           class="p-2 text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200/80 rounded-xl transition shadow-2xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>

                                        <!-- Unduh File -->
                                        <a href="{{ route('admin.arsip.unduh', $item) }}" title="Unduh Berkas"
                                           class="p-2 text-[#157347] bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 rounded-xl transition shadow-2xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>

                                        <!-- Ubah -->
                                        <a href="{{ route('admin.arsip.edit', $item) }}" title="Ubah Data"
                                           class="p-2 text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200/80 rounded-xl transition shadow-2xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>

                                        <!-- Hapus -->
                                        <form method="POST" action="{{ route('admin.arsip.destroy', $item) }}"
                                              data-konfirmasi="Apakah Anda yakin ingin menghapus arsip dokumen ini secara permanen?"
                                              data-judul="Hapus Arsip Dokumen"
                                              data-tombol="Ya, Hapus Arsip"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus"
                                                    class="p-2 text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-xl transition shadow-2xs">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-10 h-10 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                        </svg>
                                        <p class="font-medium text-sm text-slate-500">Tidak ada dokumen arsip yang ditemukan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAMPILAN MOBILE: CARDS -->
        <div class="block md:hidden space-y-3">
            @forelse ($arsips as $item)
                <div class="bg-white rounded-xl border border-slate-100 p-4 space-y-3" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="px-2 py-0.5 bg-emerald-50 text-[#157347] border border-emerald-200/70 font-bold rounded-lg text-[10px]">
                                    {{ $item->kategori }}
                                </span>
                                <span class="text-[10px] text-slate-500 font-mono font-bold tabular-nums">{{ $item->tahun }}</span>
                            </div>
                            <a href="{{ route('admin.arsip.show', $item) }}" class="font-bold text-sm text-slate-900 block leading-tight">
                                {{ $item->judul }}
                            </a>
                        </div>
                        <span class="uppercase px-2 py-0.5 rounded-lg text-[10px] font-bold tracking-wider shrink-0 {{ $item->is_pdf ? 'bg-rose-50 text-rose-700 border border-rose-200/80' : ($item->is_image ? 'bg-sky-50 text-sky-700 border border-sky-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80') }}">
                            {{ $item->file_extension }}
                        </span>
                    </div>

                    @if ($item->suratMasuk || $item->suratKeluar)
                        <div class="bg-slate-50/70 p-2.5 rounded-xl border border-slate-100 text-xs">
                            <span class="text-slate-400 text-[10px] uppercase font-bold block mb-0.5">Tautan Surat:</span>
                            @if ($item->suratMasuk)
                                <a href="{{ route('admin.surat-masuk.show', $item->suratMasuk) }}" class="text-[#157347] font-bold hover:underline" target="_blank">
                                    [Surat Masuk] #{{ $item->suratMasuk->no_agenda }} - {{ $item->suratMasuk->no_surat }}
                                </a>
                            @elseif ($item->suratKeluar)
                                <a href="{{ route('admin.surat-keluar.show', $item->suratKeluar) }}" class="text-sky-700 font-bold hover:underline" target="_blank">
                                    [Surat Keluar] {{ $item->suratKeluar->no_surat }}
                                </a>
                            @endif
                        </div>
                    @endif

                    <!-- Tombol Aksi Mobile -->
                    <div class="grid grid-cols-2 xs:grid-cols-4 gap-2 pt-2 border-t border-slate-100">
                        <a href="{{ route('admin.arsip.show', $item) }}"
                           class="inline-flex items-center justify-center gap-1 px-2.5 py-2 text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 rounded-xl hover:bg-sky-100 shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <span>Detail</span>
                        </a>
                        <a href="{{ route('admin.arsip.unduh', $item) }}"
                           class="inline-flex items-center justify-center gap-1 px-2.5 py-2 text-xs font-bold text-[#157347] bg-emerald-50 border border-emerald-200/80 rounded-xl hover:bg-emerald-100 shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh</span>
                        </a>
                        <a href="{{ route('admin.arsip.edit', $item) }}"
                           class="inline-flex items-center justify-center gap-1 px-2.5 py-2 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200/80 rounded-xl hover:bg-amber-100 shadow-2xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <span>Ubah</span>
                        </a>
                        <form method="POST" action="{{ route('admin.arsip.destroy', $item) }}"
                              data-konfirmasi="Apakah Anda yakin ingin menghapus arsip dokumen ini secara permanen?"
                              data-judul="Hapus Arsip Dokumen"
                              data-tombol="Ya, Hapus Arsip"
                              class="inline-block">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1 px-2.5 py-2 text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200/80 rounded-xl hover:bg-rose-100 shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-100 p-8 text-center text-slate-400" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                    <p class="font-medium text-sm text-slate-500">Tidak ada dokumen arsip yang ditemukan.</p>
                </div>
            @endforelse
        </div>

        @if ($arsips->hasPages())
            <div class="p-4 bg-white rounded-xl border border-slate-100" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                {{ $arsips->links() }}
            </div>
        @endif
            </div>
        </div>
    </div>
</x-app-layout>
