<x-app-layout>
    @section('title', 'Surat Masuk')

    <div class="space-y-5 pb-10">
        <!-- Header Judul & Tombol Aksi -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Surat Masuk</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Buku Agenda Surat Masuk</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kelola arsip surat masuk, disposisi pimpinan, dan berkas asli dokumen pesantren.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.surat-masuk.export', request()->query()) }}"
                   class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 hover:border-[#157347]/40 shadow-xs transition active:scale-[0.98]"
                   title="Unduh Buku Agenda Surat Masuk (CSV)">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh CSV</span>
                </a>

                <a href="{{ route('admin.surat-masuk.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Catat Surat Masuk</span>
                </a>
            </div>
        </div>

        <!-- 4 Kartu Ringkasan Administrasi Surat Masuk -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <!-- Total Surat Masuk -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex items-center justify-between gap-3"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="min-w-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Total Surat</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ number_format($statistik['total'] ?? 0) }}</div>
                    <span class="text-[11px] text-slate-500 font-medium mt-0.5 block">Dokumen terdaftar</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                        <path d="M4 13V7a2 2 0 012-2h12a2 2 0 012 2v6" stroke="currentColor" stroke-width="1.8" />
                        <path d="M4 13h4.5l1.5 2.5h4l1.5-2.5H20v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5z" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>

            <!-- Disposisi Baru -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex items-center justify-between gap-3"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #d97706;">
                <div class="min-w-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-700 block">Disposisi Baru</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ number_format($statistik['baru'] ?? 0) }}</div>
                    <span class="text-[11px] text-slate-500 font-medium mt-0.5 block">Perlu tindak lanjut</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8" />
                        <path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>

            <!-- Sedang Diproses -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex items-center justify-between gap-3"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #64748b;">
                <div class="min-w-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Diproses</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ number_format($statistik['diproses'] ?? 0) }}</div>
                    <span class="text-[11px] text-slate-500 font-medium mt-0.5 block">Dalam penanganan</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                        <rect x="5" y="4" width="14" height="16" rx="2" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-width="1.8" />
                        <path d="M9 9h6M9 13h6M9 17h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </div>
            </div>

            <!-- Selesai -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex items-center justify-between gap-3"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #198754;">
                <div class="min-w-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#157347] block">Selesai</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ number_format($statistik['selesai'] ?? 0) }}</div>
                    <span class="text-[11px] text-slate-500 font-medium mt-0.5 block">Tuntas diarsipkan</span>
                </div>
                <div class="w-11 h-11 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="1.8" />
                        <path d="M8.5 12.5l2.3 2.3 4.7-4.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Filter & Pencarian Lengkap (Live & Collapsible) -->
        <div x-data="liveFilter({
            hasActiveFilters: {{ request()->hasAny(['kategori_id', 'status_disposisi', 'tgl_mulai', 'tgl_selesai']) ? 'true' : 'false' }},
            activeCount: {{ (request('kategori_id') ? 1 : 0) + (request('status_disposisi') ? 1 : 0) + (request('tgl_mulai') ? 1 : 0) + (request('tgl_selesai') ? 1 : 0) }}
        })" class="space-y-4">
            <div class="bg-white rounded-xl p-4 sm:p-5 space-y-4"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <form x-ref="filterForm" method="GET" action="{{ route('admin.surat-masuk.index') }}" @submit.prevent="applyLive()">
                    <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                        <div class="relative flex-1">
                            <input type="text" name="q" value="{{ request('q') }}"
                                   placeholder="Cari perihal, pengirim, nomor surat, atau no. agenda..."
                                   @input="applyLive()"
                                   class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 pl-10 pr-10 py-2.5 transition" />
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

                        <button type="button" @click="showFilters = !showFilters"
                                :class="showFilters || activeCount > 0 ? 'bg-[#eef7f2] text-[#0f5132] border-[#157347]/35' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border font-semibold text-xs sm:text-sm transition shrink-0">
                            <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filter Lanjutan</span>
                            <template x-if="activeCount > 0">
                                <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-[#157347] text-white tabular-nums" x-text="activeCount"></span>
                            </template>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="showFilters ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <button type="button" @click="resetFilters()"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-semibold text-xs sm:text-sm transition shrink-0"
                                title="Bersihkan Semua Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="hidden sm:inline">Reset</span>
                        </button>
                    </div>

                    <div x-show="showFilters" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3.5 mt-3.5 border-t border-slate-100">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status Disposisi</label>
                            <select name="status_disposisi" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 font-medium">
                                <option value="">Semua Status</option>
                                <option value="baru" {{ request('status_disposisi') === 'baru' ? 'selected' : '' }}>Baru (Perlu Tindak Lanjut)</option>
                                <option value="diproses" {{ request('status_disposisi') === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                                <option value="selesai" {{ request('status_disposisi') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Kategori Surat</label>
                            <select name="kategori_id" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 font-medium">
                                <option value="">Semua Kategori</option>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat->id }}" {{ (string) request('kategori_id') === (string) $kat->id ? 'selected' : '' }}>
                                        {{ $kat->nama }} ({{ $kat->kode }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Diterima Mulai</label>
                            <input type="date" name="tgl_mulai" value="{{ request('tgl_mulai') }}" @change="applyLive()"
                                   class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2" />
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Diterima Selesai</label>
                            <input type="date" name="tgl_selesai" value="{{ request('tgl_selesai') }}" @change="applyLive()"
                                   class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2" />
                        </div>
                    </div>
                </form>
            </div>

            <div id="data-container" class="relative space-y-4">
                <!-- Overlay Indikator Saat Memuat Data -->
                <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 backdrop-blur-[1px] flex items-center justify-center transition-opacity rounded-xl">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white shadow-md border border-slate-200 text-xs font-semibold text-[#0f5132]">
                        <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Menyaring surat masuk...</span>
                    </div>
                </div>

                <!-- TAMPILAN DESKTOP: TABEL -->
                <div class="hidden md:block bg-white rounded-xl overflow-hidden"
                     style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-700">
                            <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-semibold uppercase text-[11px] tracking-wider">
                                <tr>
                                    <th class="px-5 py-3.5 w-14 text-center">No</th>
                                    <th class="px-5 py-3.5">Perihal &amp; Pengirim</th>
                                    <th class="px-5 py-3.5">No. Surat &amp; Agenda</th>
                                    <th class="px-5 py-3.5">Lampiran</th>
                                    <th class="px-5 py-3.5 text-center w-40">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($suratMasuks as $idx => $item)
                                    <tr class="hover:bg-[#eef7f2]/45 transition-colors">
                                        <td class="px-5 py-4 text-center font-semibold text-slate-400 tabular-nums">
                                            {{ $suratMasuks->firstItem() + $idx }}
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('admin.surat-masuk.show', $item) }}" class="font-bold text-slate-900 hover:text-[#157347] transition">
                                                    {{ $item->perihal }}
                                                </a>
                                                @if ($item->status_disposisi === 'baru')
                                                    <span class="px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 font-semibold rounded-full text-[10px]">Baru</span>
                                                @elseif ($item->status_disposisi === 'diproses')
                                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-full text-[10px]">Diproses</span>
                                                @else
                                                    <span class="px-2 py-0.5 bg-[#eef7f2] text-[#0f5132] border border-[#157347]/20 font-semibold rounded-full text-[10px]">Selesai</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1">
                                                Pengirim: <span class="font-semibold text-slate-700">{{ $item->pengirim }}</span>
                                                &bull; Tgl: {{ $item->formatted_tgl_surat }} (Diterima: {{ $item->formatted_tgl_diterima }})
                                            </div>
                                            @if ($item->disposisi)
                                                <div class="text-xs text-[#0f5132] truncate mt-1.5 bg-[#eef7f2] px-2.5 py-1 rounded-lg inline-flex items-center gap-1.5 max-w-lg">
                                                    <span class="font-semibold shrink-0">Disposisi:</span>
                                                    <span class="truncate">{{ $item->disposisi }}</span>
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="flex flex-col items-start gap-1">
                                                <span class="font-mono font-semibold text-[#0f5132] bg-[#eef7f2] px-2.5 py-1 rounded-lg text-xs">
                                                    {{ $item->no_surat }}
                                                </span>
                                                <span class="text-[11px] font-medium text-slate-500 tabular-nums">
                                                    Agenda: #{{ $item->no_agenda }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4">
                                            @php
                                                $lampTeks = $item->lampiran_teks ?: '-';
                                                $adaLamp = ($lampTeks !== '-' && $lampTeks !== '') || !empty($item->file_lampiran);
                                            @endphp
                                            @if ($adaLamp)
                                                <div class="flex flex-col items-start gap-1">
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                                        <svg class="w-3.5 h-3.5 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                                        <span>{{ $lampTeks !== '-' ? $lampTeks : '1 Berkas' }}</span>
                                                    </span>
                                                    @if ($item->file_lampiran)
                                                        <a href="{{ asset('storage/' . $item->file_lampiran) }}" target="_blank" class="text-[11px] text-[#157347] hover:underline font-semibold">
                                                            Lihat Lampiran &rarr;
                                                        </a>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-xs text-slate-400">-</span>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <a href="{{ route('admin.surat-masuk.show', $item) }}" title="Lihat Detail & Disposisi"
                                                   class="p-2 text-[#157347] bg-[#eef7f2] hover:bg-[#d8eee2] rounded-lg transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                </a>

                                                @if ($item->file)
                                                    <a href="{{ asset('storage/' . $item->file) }}" target="_blank" title="Lihat Dokumen Surat Masuk Asli"
                                                       class="p-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                                        </svg>
                                                    </a>
                                                @endif

                                                <a href="{{ route('admin.surat-masuk.edit', $item) }}" title="Ubah Data"
                                                   class="p-2 text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>

                                                <form method="POST" action="{{ route('admin.surat-masuk.destroy', $item) }}"
                                                      data-konfirmasi="Apakah Anda yakin ingin menghapus surat masuk ini?"
                                                      data-judul="Hapus Surat Masuk"
                                                      data-tombol="Ya, Hapus Surat"
                                                      class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Hapus"
                                                            class="p-2 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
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
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                                </svg>
                                                <p class="font-medium text-sm text-slate-500">Tidak ada data surat masuk yang ditemukan.</p>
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
                    @forelse ($suratMasuks as $item)
                        <div class="bg-white rounded-xl p-4 space-y-3"
                             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="font-mono text-[10px] font-semibold text-slate-600 bg-slate-100 px-2 py-0.5 rounded tabular-nums">
                                            Agenda #{{ $item->no_agenda }}
                                        </span>
                                        @if ($item->status_disposisi === 'baru')
                                            <span class="px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 font-semibold rounded-full text-[10px]">Baru</span>
                                        @elseif ($item->status_disposisi === 'diproses')
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-full text-[10px]">Diproses</span>
                                        @else
                                            <span class="px-2 py-0.5 bg-[#eef7f2] text-[#0f5132] border border-[#157347]/20 font-semibold rounded-full text-[10px]">Selesai</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('admin.surat-masuk.show', $item) }}" class="font-bold text-sm text-slate-900 hover:text-[#157347] block leading-snug">
                                        {{ $item->perihal }}
                                    </a>
                                </div>
                            </div>

                            <div class="bg-slate-50/80 p-3 rounded-xl space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">No. Surat</span>
                                    <span class="font-mono font-semibold text-[#0f5132] bg-[#eef7f2] px-2 py-0.5 rounded text-[11px] truncate max-w-[200px]">
                                        {{ $item->no_surat }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Pengirim</span>
                                    <span class="font-semibold text-slate-800 text-right truncate max-w-[200px]">{{ $item->pengirim }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Tanggal</span>
                                    <span class="text-slate-600 tabular-nums">{{ $item->formatted_tgl_surat }}</span>
                                </div>
                                @if ($item->lampiran_teks)
                                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/70">
                                        <span class="text-slate-400 text-[10px] uppercase font-semibold">Lampiran</span>
                                        <span class="font-medium text-slate-700 inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                            <span>{{ $item->lampiran_teks }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>

                            @if ($item->disposisi)
                                <div class="bg-[#eef7f2] p-2.5 rounded-xl text-xs text-[#0f5132]">
                                    <span class="font-semibold block text-[10px] uppercase tracking-wider mb-0.5">Disposisi Pimpinan</span>
                                    <p class="text-xs leading-relaxed">{{ $item->disposisi }}</p>
                                </div>
                            @endif

                            <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 flex-wrap">
                                <a href="{{ route('admin.surat-masuk.show', $item) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#157347] bg-[#eef7f2] hover:bg-[#d8eee2] rounded-lg transition">
                                    <span>Detail</span>
                                </a>

                                @if ($item->file)
                                    <a href="{{ asset('storage/' . $item->file) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                        <span>Surat Asli</span>
                                    </a>
                                @endif

                                <a href="{{ route('admin.surat-masuk.edit', $item) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 rounded-lg transition">
                                    <span>Ubah</span>
                                </a>

                                <form method="POST" action="{{ route('admin.surat-masuk.destroy', $item) }}"
                                      data-konfirmasi="Apakah Anda yakin ingin menghapus surat masuk ini?"
                                      data-judul="Hapus Surat Masuk"
                                      data-tombol="Ya, Hapus Surat"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-xl p-8 text-center text-slate-400"
                             style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                            <p class="font-medium text-sm text-slate-500">Tidak ada data surat masuk yang ditemukan.</p>
                        </div>
                    @endforelse
                </div>

                @if ($suratMasuks->hasPages())
                    <div class="p-4 bg-white rounded-xl"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                        {{ $suratMasuks->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
