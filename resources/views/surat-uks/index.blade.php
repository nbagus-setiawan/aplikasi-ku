<x-app-layout>
    @section('title', 'Surat Izin UKS - SAP Al-Falah Putra')

    <div class="space-y-6">
        <!-- Header & Navigasi Aksi -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-3-3v6m-7 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span>Surat Izin UKS (Pulang & Sakit)</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Pencatatan pengeluaran surat izin santri, unduh & upload template spreadsheet/CSV, cetak PDF, dan pencatatan kas bendahara otomatis (Rp 5.000/lembar lunas).
                </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:flex lg:items-center gap-2 w-full lg:w-auto">
                <!-- 1. Tombol Unduh Template Spreadsheet / CSV -->
                <div class="relative w-full inline-block" x-data="{ open: false }">
                    <button type="button"
                            @click="open = !open"
                            @click.outside="open = false"
                            class="w-full h-10 px-3 sm:px-4 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition active:scale-95 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Unduh Template</span>
                        <svg class="w-3.5 h-3.5 shrink-0 opacity-70 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                         class="absolute right-0 sm:left-0 mt-2 w-72 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 z-40 text-xs divide-y divide-slate-100"
                         style="display: none;">
                        <div class="p-2">
                            <div class="px-2 py-1 bg-emerald-50 text-[10px] font-bold text-emerald-800 uppercase tracking-wider rounded-lg mb-1 flex items-center justify-between">
                                <span>Excel 2 Lembar (.xls)</span>
                                <span class="text-[9px] font-semibold text-emerald-600">Disarankan</span>
                            </div>
                            <a href="{{ route('admin.surat-uks.unduh-template', ['format' => 'xls']) }}"
                               @click="open = false"
                               class="flex items-start gap-2.5 px-2.5 py-2 rounded-lg text-slate-700 hover:bg-emerald-50 hover:text-emerald-900 transition">
                                <span class="w-2 h-2 rounded-full bg-emerald-600 mt-1.5 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-xs">Template Excel 2 Lembar</div>
                                    <div class="text-[10px] text-slate-500">Lembar 1: Catatan Santri &bull; Lembar 2: Rekap Bulanan (Rumus Otomatis)</div>
                                </div>
                            </a>
                        </div>
                        <div class="p-2">
                            <div class="px-2 py-1 bg-slate-50 text-[10px] font-bold text-slate-700 uppercase tracking-wider rounded-lg mb-1">
                                <span>Format CSV (.csv)</span>
                            </div>
                            <a href="{{ route('admin.surat-uks.unduh-template', ['format' => 'csv']) }}"
                               @click="open = false"
                               class="flex items-start gap-2.5 px-2.5 py-2 rounded-lg text-slate-700 hover:bg-slate-100 transition">
                                <span class="w-2 h-2 rounded-full bg-slate-400 mt-1.5 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-xs">Template File CSV</div>
                                    <div class="text-[10px] text-slate-500">Kolom standar Lembar 1 dengan separator koma (UTF-8)</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 2. Tombol Upload Berkas Template -->
                <button type="button"
                        onclick="openModalUpload()"
                        class="h-10 px-3 sm:px-4 bg-emerald-800 hover:bg-emerald-900 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition active:scale-95 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span>Upload Berkas</span>
                </button>

                <!-- 3. Tombol Tambah Manual Langsung dari Sistem -->
                <button type="button"
                        onclick="openModalTambahManual()"
                        class="h-10 px-3 sm:px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition active:scale-95 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Catat Manual</span>
                </button>

                <!-- 4. Tombol Sinkron Kas ke Bendahara -->
                <form action="{{ route('admin.surat-uks.sync-kas') }}" method="POST" class="w-full inline-block"
                      data-konfirmasi="Sinkronkan seluruh akumulasi kas bulanan surat UKS (khusus status Lunas) ke Buku Kas Bendahara sekarang?"
                      data-judul="Konfirmasi Sinkronisasi Kas"
                      data-tombol="Ya, Sinkronkan">
                    @csrf
                    <button type="submit"
                            title="Sinkronkan akumulasi kas bulanan ke Bendahara"
                            class="w-full h-10 px-3 sm:px-4 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold rounded-xl border border-slate-300 shadow-2xs transition active:scale-95 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sinkron Kas</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- 3 KARTU LAPORAN PENGELUARAN SURAT UKS -->
        <div>
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Statistik Pengeluaran Surat UKS</span>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200/90 rounded-full px-2.5 py-0.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Biaya Rp 5.000 / Lembar</span>
                </span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- 1. Total Surat Keluar -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">1. Surat Terdaftar / Keluar</span>
                        <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="mt-3">
                        <div class="flex items-baseline gap-2">
                            <h3 id="stat-total-tercetak" class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums">{{ number_format($totalSurat) }}</h3>
                            <span class="text-xs text-slate-500 font-medium">lembar total</span>
                        </div>
                        <div class="mt-2.5 pt-2.5 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs">
                            <span class="text-slate-600 truncate">Pulang: <strong id="stat-cetak-pulang" class="text-emerald-700 tabular-nums">{{ number_format($totalCetakPulang) }}</strong></span>
                            <span class="text-slate-600 truncate text-right">Sakit: <strong id="stat-cetak-sakit" class="text-blue-700 tabular-nums">{{ number_format($totalCetakSakit) }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- 2. Kas Masuk Bendahara (Khusus Lunas) -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-emerald-300 shadow-xs flex flex-col justify-between relative overflow-hidden bg-gradient-to-br from-white to-emerald-50/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">2. Kas Masuk (Lunas Rp 5.000)</span>
                            <span class="block text-[10px] text-emerald-600 font-medium">Otomatis Tercatat di Bendahara</span>
                        </div>
                        <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="mt-3">
                        <div class="flex items-baseline gap-2">
                            <h3 id="stat-total-kas" class="text-2xl sm:text-3xl font-black text-emerald-700 tabular-nums">Rp {{ number_format($totalKasLunas, 0, ',', '.') }}</h3>
                            <span id="stat-jumlah-terjual" class="text-xs text-emerald-600 font-semibold tabular-nums">({{ number_format($totalLunas) }} lbr)</span>
                        </div>
                        <div class="mt-2.5 pt-2.5 border-t border-emerald-100 grid grid-cols-2 gap-2 text-[11px]">
                            <span class="text-slate-600 truncate">SIP Lunas: <strong id="stat-kas-pulang" class="text-emerald-700 tabular-nums">Rp {{ number_format($kasMasukPulang, 0, ',', '.') }}</strong></span>
                            <span class="text-slate-600 truncate text-right">SIS Lunas: <strong id="stat-kas-sakit" class="text-blue-700 tabular-nums">Rp {{ number_format($kasMasukSakit, 0, ',', '.') }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- 3. Bon Masih di UKS (Belum Lunas) -->
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-amber-300 shadow-xs flex flex-col justify-between relative overflow-hidden bg-gradient-to-br from-white to-amber-50/30">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">3. Bon UKS / Sisa Stok Tersedia</span>
                            <span class="block text-[10px] text-amber-600 font-medium">Tanggungan Santri di UKS</span>
                        </div>
                        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="mt-3">
                        <div class="flex items-baseline gap-2">
                            <h3 id="stat-total-bon" class="text-2xl sm:text-3xl font-black text-amber-700 tabular-nums">Rp {{ number_format($totalKasBon, 0, ',', '.') }}</h3>
                            <span id="stat-jumlah-bon" class="text-xs text-amber-600 font-semibold tabular-nums">({{ number_format($totalBon) }} lbr)</span>
                        </div>
                        <div class="mt-2.5 pt-2.5 border-t border-amber-100 flex items-center justify-between text-xs text-slate-600">
                            <span>Status: <strong class="text-amber-800 font-bold">Tanggungan Santri</strong></span>
                            <span class="text-[11px] text-slate-500">Klik "Lunasi" saat dibayar</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Tab Pencarian -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <!-- Filter Tab Status Pembayaran & Jenis -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
                    <a href="{{ route('admin.surat-uks.index') }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ !request('status_pembayaran') && !request('jenis') ? 'bg-emerald-700 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua Surat
                    </a>
                    <a href="{{ route('admin.surat-uks.index', array_merge(request()->except('page'), ['status_pembayaran' => 'lunas'])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status_pembayaran') === 'lunas' ? 'bg-emerald-700 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Lunas (<span id="tab-count-lunas">{{ $totalLunas }}</span>)
                    </a>
                    <a href="{{ route('admin.surat-uks.index', array_merge(request()->except('page'), ['status_pembayaran' => 'bon'])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status_pembayaran') === 'bon' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Bon di UKS (<span id="tab-count-bon">{{ $totalBon }}</span>)
                    </a>
                    <a href="{{ route('admin.surat-uks.index', array_merge(request()->except('page'), ['jenis' => 'pulang'])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('jenis') === 'pulang' ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Izin Pulang
                    </a>
                    <a href="{{ route('admin.surat-uks.index', array_merge(request()->except('page'), ['jenis' => 'sakit'])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('jenis') === 'sakit' ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Izin Sakit
                    </a>
                </div>

                <!-- Form Filter Bulan & Search -->
                <form action="{{ route('admin.surat-uks.index') }}" method="GET" class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                    @if (request('jenis')) <input type="hidden" name="jenis" value="{{ request('jenis') }}"> @endif
                    @if (request('status_pembayaran')) <input type="hidden" name="status_pembayaran" value="{{ request('status_pembayaran') }}"> @endif
                    
                    <div class="relative">
                        <input type="month"
                               name="bulan"
                               value="{{ request('bulan') }}"
                               title="Filter Bulan & Tahun"
                               class="text-xs rounded-xl border-slate-200 py-2 px-3 focus:ring-emerald-500 focus:border-emerald-500 text-slate-700">
                    </div>

                    <div class="relative flex-1 md:w-60">
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari nama santri/kamar..."
                               class="w-full text-xs rounded-xl border-slate-200 pl-8 pr-3 py-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <button type="submit" class="px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                        Filter
                    </button>
                    @if (request('search') || request('jenis') || request('status_pembayaran') || request('bulan'))
                        <a href="{{ route('admin.surat-uks.index') }}" class="px-2 py-2 text-slate-500 hover:text-slate-800 text-xs font-medium shrink-0">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <!-- 1. TAMPILAN TABEL PENGELUARAN SURAT (DESKTOP) -->
        <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Nama Santri</th>
                            <th class="py-3 px-4">Kelas & Kamar</th>
                            <th class="py-3 px-4">Jenis Surat</th>
                            <th class="py-3 px-4">Batas Surat</th>
                            <th class="py-3 px-4">Status Pembayaran</th>
                            <th class="py-3 px-4">Berkas Fisik</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($suratUks as $index => $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4 text-center font-medium text-slate-400">
                                    {{ $suratUks->firstItem() + $index }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="font-semibold text-slate-800">
                                        {{ $item->tanggal_pembelian ? $item->tanggal_pembelian->format('d-m-Y') : ($item->tanggal_cetak ? $item->tanggal_cetak->format('d-m-Y') : '-') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($item->nama_santri)
                                        <div class="font-bold text-slate-900 text-xs">{{ $item->nama_santri }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">Kode: {{ $item->kode_verifikasi }}</div>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">(Belum Terjual)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-600 font-medium">
                                    @if ($item->kelas || $item->asrama)
                                        <span>{{ $item->kelas ?: '-' }} &bull; {{ $item->asrama ?: '-' }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-md border {{ $item->jenis === 'sakit' ? 'text-blue-700 bg-blue-50 border-blue-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200' }}">
                                        {{ $item->jenis_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($item->batas_surat)
                                        <span class="font-semibold text-slate-700">{{ $item->batas_surat->format('d-m-Y') }}</span>
                                    @else
                                        <span class="text-slate-400 italic">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($item->status_pembayaran === 'bon')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Bon (di UKS)</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Lunas (+Rp 5.000)</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($item->file_surat)
                                        <a href="{{ $item->file_url }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-700 hover:text-blue-900 bg-blue-50 hover:bg-blue-100 border border-blue-200 px-2 py-1 rounded-lg transition">
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Berkas</span>
                                        </a>
                                    @elseif ($item->file_bukti_terjual)
                                        <a href="{{ $item->file_bukti_url }}" target="_blank"
                                           class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:text-emerald-900 bg-emerald-50 border border-emerald-200 px-2 py-1 rounded-lg transition">
                                            <span>Lihat Bukti</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Tombol Lunasi Bon (Hanya tampil jika berstatus Bon) -->
                                        @if ($item->status_pembayaran === 'bon')
                                            <form action="{{ route('admin.surat-uks.lunasi', $item) }}" method="POST" class="inline"
                                                  data-konfirmasi="Lunasi pembayaran surat izin a.n {{ $item->nama_santri }} sebesar Rp 5.000? Status akan berubah menjadi Lunas dan kas masuk otomatis tercatat di Bendahara."
                                                  data-judul="Konfirmasi Lunasi Bon"
                                                  data-tombol="Ya, Lunasi Sekarang">
                                                @csrf
                                                <button type="submit"
                                                        class="h-8 px-2.5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded-lg font-bold text-[11px] shadow-2xs transition active:scale-95 inline-flex items-center gap-1 whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Lunasi Bon</span>
                                                </button>
                                            </form>
                                        @endif

                                        <!-- Tombol Unduh / Cetak PDF -->
                                        <a href="{{ route('admin.surat-uks.cetak', $item) }}" target="_blank"
                                           title="Unduh & Cetak PDF Surat"
                                           class="w-8 h-8 text-slate-600 hover:text-emerald-700 bg-white hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 rounded-lg transition shadow-2xs inline-flex items-center justify-center active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                            </svg>
                                        </a>

                                        <!-- Tombol Edit -->
                                        <button type="button"
                                                onclick='openModalEdit(@json($item))'
                                                title="Edit Data Surat"
                                                class="w-8 h-8 text-slate-600 hover:text-amber-700 bg-white hover:bg-amber-50 border border-slate-200 hover:border-amber-200 rounded-lg transition shadow-2xs inline-flex items-center justify-center active:scale-95">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <!-- Tombol Hapus -->
                                        <form action="{{ route('admin.surat-uks.destroy', $item) }}"
                                              method="POST"
                                              class="inline"
                                              data-konfirmasi="Apakah Anda yakin ingin menghapus surat pengeluaran a.n {{ $item->nama_santri }}? Jika surat berstatus lunas, kas bendahara bulan terkait akan disesuaikan otomatis."
                                              data-judul="Konfirmasi Hapus Surat"
                                              data-tombol="Ya, Hapus Surat">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Hapus Surat"
                                                    class="w-8 h-8 text-slate-400 hover:text-rose-600 bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 rounded-lg transition shadow-2xs inline-flex items-center justify-center active:scale-95">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-state-row">
                                <td colspan="9" class="py-12 text-center text-slate-400 text-xs">
                                    Belum ada catatan pengeluaran surat UKS. Silakan klik tombol <strong>"+ Catat Manual"</strong> atau <strong>"Upload Berkas"</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($suratUks->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $suratUks->links() }}
                </div>
            @endif
        </div>

        <!-- 2. TAMPILAN KARTU RAPI KHUSUS MOBILE / SMARTPHONE -->
        <div class="block md:hidden space-y-3">
            @forelse ($suratUks as $index => $item)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs space-y-3">
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2.5">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-950 font-mono text-xs font-black">
                                    {{ $item->kode_verifikasi }}
                                </span>
                                <span class="text-[10px] font-bold {{ $item->jenis === 'sakit' ? 'text-blue-700 bg-blue-50 border-blue-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200' }} px-2 py-0.5 rounded-md border">
                                    {{ $item->jenis_label }}
                                </span>
                            </div>
                        </div>

                        <!-- Badge Pembayaran -->
                        <div>
                            @if ($item->status_pembayaran === 'bon')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                    Bon di UKS
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                    Lunas (+Rp 5.000)
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Informasi Santri & Detail Surat -->
                    <div class="bg-slate-50/80 rounded-xl p-3 border border-slate-100 space-y-1.5 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 font-medium w-16 shrink-0">Santri</span>
                            <span class="text-slate-900 font-bold">: {{ $item->nama_santri ?: '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 font-medium w-16 shrink-0">Kelas/Kamar</span>
                            <span class="text-slate-700 font-semibold">: {{ $item->kelas ?: '-' }} &bull; {{ $item->asrama ?: '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 font-medium w-16 shrink-0">Tanggal</span>
                            <span class="text-slate-700 font-semibold">: {{ $item->tanggal_pembelian ? $item->tanggal_pembelian->format('d-m-Y') : ($item->tanggal_cetak ? $item->tanggal_cetak->format('d-m-Y') : '-') }}</span>
                        </div>
                        @if ($item->batas_surat)
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400 font-medium w-16 shrink-0">Batas Izin</span>
                                <span class="text-amber-800 font-bold">: {{ $item->batas_surat->format('d-m-Y') }}</span>
                            </div>
                        @endif

                        @if ($item->file_surat)
                            <div class="pt-1 border-t border-slate-200/50 flex items-center justify-between">
                                <span class="text-slate-500 text-[11px]">Berkas Fisik:</span>
                                <a href="{{ $item->file_url }}" target="_blank" class="text-blue-600 font-bold text-[11px] hover:underline flex items-center gap-1">
                                    <span>Lihat File</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    <!-- Tombol Aksi Mobile -->
                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                        <div class="flex items-center gap-1.5 flex-1">
                            @if ($item->status_pembayaran === 'bon')
                                <form action="{{ route('admin.surat-uks.lunasi', $item) }}" method="POST" class="flex-1"
                                      data-konfirmasi="Lunasi pembayaran surat izin santri ini sebesar Rp 5.000?"
                                      data-judul="Konfirmasi Lunasi Bon"
                                      data-tombol="Ya, Lunasi">
                                    @csrf
                                    <button type="submit"
                                            class="w-full h-9 px-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs shadow-xs transition active:scale-95 flex items-center justify-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Lunasi</span>
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('admin.surat-uks.cetak', $item) }}" target="_blank"
                               class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition active:scale-95 flex items-center justify-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>PDF</span>
                            </a>

                            <button type="button"
                                    onclick='openModalEdit(@json($item))'
                                    class="h-9 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition active:scale-95 flex items-center justify-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit</span>
                            </button>
                        </div>

                        <form action="{{ route('admin.surat-uks.destroy', $item) }}" method="POST"
                              data-konfirmasi="Hapus surat a.n {{ $item->nama_santri }}?"
                              data-judul="Hapus Surat"
                              data-tombol="Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-9 h-9 text-rose-600 bg-rose-50 rounded-xl flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-8 text-center text-slate-400 text-xs border border-slate-200">
                    Belum ada catatan pengeluaran surat UKS.
                </div>
            @endforelse

            @if ($suratUks->hasPages())
                <div class="pt-2">
                    {{ $suratUks->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- MODAL 1: UPLOAD BERKAS TEMPLATE -->
    <div id="modal-upload"
         onclick="if (event.target === this) closeModalUpload()"
         class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </span>
                    <span>Upload Template Pengeluaran Surat</span>
                </h3>
                <button type="button" onclick="closeModalUpload()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.surat-uks.upload-template') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-3 text-xs text-emerald-950 space-y-1.5 leading-relaxed">
                    <div class="font-bold flex items-center gap-1.5 text-emerald-900">
                        <svg class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Aturan Pengisian Template:</span>
                    </div>
                    <ul class="list-disc list-inside text-[11px] text-emerald-800 space-y-0.5">
                        <li>Gunakan template resmi hasil unduh sistem (.xls atau .csv).</li>
                        <li>Kolom data: Tanggal, Nama Santri, Kelas, Kamar, Jenis Surat, Batas Surat, Status Pembayaran.</li>
                        <li>Status <strong>Lunas</strong> otomatis menambah kas masuk ke Bendahara (+ Rp 5.000).</li>
                        <li>Status <strong>Bon</strong> tercatat sebagai hutang di UKS.</li>
                    </ul>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Berkas Template (.xls / .xlsx / .csv) *</label>
                    <input type="file" name="file_template" required accept=".xls,.xlsx,.csv,.txt"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-800 hover:file:bg-emerald-100 cursor-pointer border border-slate-300 rounded-xl p-1.5">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 pt-2 border-t border-slate-100">
                    <a href="{{ route('admin.surat-uks.unduh-template', ['format' => 'xls']) }}" class="text-emerald-700 font-semibold hover:underline flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Template (.xls)</span>
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeModalUpload()" class="px-3.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl transition shadow-xs">
                            Unggah & Proses
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CATAT MANUAL LANGSUNG DARI SISTEM -->
    <div id="modal-tambah-manual"
         onclick="if (event.target === this) closeModalTambahManual()"
         class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </span>
                    <span>Catat Manual Surat Keluar UKS</span>
                </h3>
                <button type="button" onclick="closeModalTambahManual()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.surat-uks.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tanggal Surat *</label>
                        <input type="date" name="tanggal_pembelian" value="{{ date('Y-m-d') }}" required
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jenis Surat *</label>
                        <select name="jenis" required class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="pulang">Surat Izin Pulang (SIP)</option>
                            <option value="sakit">Surat Izin Sakit (SIS)</option>
                        </select>
                    </div>
                </div>

                <!-- Input Nama Santri dengan Auto-suggest -->
                <div class="relative">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Nama Santri *</label>
                        <span class="text-[10.5px] text-emerald-700 font-medium flex items-center gap-1">
                            <span>Saran santri otomatis</span>
                        </span>
                    </div>
                    <input type="text" id="manual-nama-santri" name="nama_santri" required autocomplete="off" placeholder="Ketik nama santri..."
                           class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    <div id="manual-dropdown-santri" class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-44 overflow-y-auto z-50 divide-y divide-slate-100 text-xs"></div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kelas *</label>
                        <input type="text" id="manual-kelas" name="kelas" required placeholder="Contoh: 3 Tsanawiyah"
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kamar / Asrama *</label>
                        <input type="text" id="manual-asrama" name="asrama" required placeholder="Contoh: Kamar A-01"
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Batas Izin Surat (Opsional)</label>
                        <input type="date" name="batas_surat"
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Pembayaran *</label>
                        <select name="status_pembayaran" required class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-bold">
                            <option value="lunas" class="text-emerald-700 font-bold">Lunas (+ Rp 5.000 ke Bendahara)</option>
                            <option value="bon" class="text-amber-700 font-bold">Bon (Tanggungan di UKS)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Upload Berkas Fisik / Foto Surat (Opsional)</label>
                    <input type="file" name="file_surat" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                           class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Maksimal 15 MB (Format: PDF, Word, atau Foto).</span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeModalTambahManual()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Simpan Surat
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: EDIT DATA SURAT KELUAR UKS -->
    <div id="modal-edit"
         onclick="if (event.target === this) closeModalEdit()"
         class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </span>
                    <span>Edit Surat Keluar UKS</span>
                </h3>
                <button type="button" onclick="closeModalEdit()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="form-edit-surat" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tanggal Surat *</label>
                        <input type="date" id="edit-tanggal" name="tanggal_pembelian" required
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jenis Surat *</label>
                        <select id="edit-jenis" name="jenis" required class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="pulang">Surat Izin Pulang (SIP)</option>
                            <option value="sakit">Surat Izin Sakit (SIS)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Santri *</label>
                    <input type="text" id="edit-nama" name="nama_santri" required
                           class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kelas *</label>
                        <input type="text" id="edit-kelas" name="kelas" required
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kamar / Asrama *</label>
                        <input type="text" id="edit-asrama" name="asrama" required
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Batas Izin Surat (Opsional)</label>
                        <input type="date" id="edit-batas" name="batas_surat"
                               class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Pembayaran *</label>
                        <select id="edit-status-pembayaran" name="status_pembayaran" required class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-bold">
                            <option value="lunas">Lunas (+ Rp 5.000 ke Bendahara)</option>
                            <option value="bon">Bon (Tanggungan di UKS)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Ganti Berkas Fisik (Opsional)</label>
                    <input type="file" name="file_surat" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                           class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeModalEdit()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition shadow-xs">
                        Perbarui Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        const santriList = {!! json_encode($santriJson ?? []) !!};

        function setupSantriAutocomplete(inputId, dropdownId, kelasId, asramaId) {
            const inputNama = document.getElementById(inputId);
            const dropdown = document.getElementById(dropdownId);
            const inputKelas = document.getElementById(kelasId);
            const inputAsrama = document.getElementById(asramaId);

            if (!inputNama || !dropdown) return;

            function renderSuggestions(query) {
                const q = query.trim().toLowerCase();
                if (q.length < 1) {
                    dropdown.innerHTML = '';
                    dropdown.classList.add('hidden');
                    return;
                }

                const matches = santriList.filter(s => s.nama.toLowerCase().includes(q)).slice(0, 8);
                if (matches.length === 0) {
                    dropdown.innerHTML = `
                        <div class="px-3 py-2 text-slate-400 italic">
                            Nama santri tidak ditemukan di master data (bisa tetap diketik manual).
                        </div>
                    `;
                    dropdown.classList.remove('hidden');
                    return;
                }

                dropdown.innerHTML = matches.map(s => `
                    <button type="button" class="w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-950 transition flex items-center justify-between group cursor-pointer"
                            onclick="pilihSantri('${escapeJs(s.nama)}', '${escapeJs(s.kelas)}', '${escapeJs(s.asrama)}', '${inputId}', '${dropdownId}', '${kelasId}', '${asramaId}')">
                        <div>
                            <div class="font-bold text-slate-800 group-hover:text-emerald-800">${s.nama}</div>
                            <div class="text-[11px] text-slate-500">${s.kelas ? 'Kelas ' + s.kelas : '-'} &bull; ${s.asrama ? s.asrama : '-'}</div>
                        </div>
                        <span class="text-[10px] text-emerald-700 bg-emerald-100 group-hover:bg-emerald-200 px-1.5 py-0.5 rounded font-semibold">Pilih</span>
                    </button>
                `).join('');
                dropdown.classList.remove('hidden');
            }

            inputNama.addEventListener('input', function() {
                renderSuggestions(this.value);
                const exact = santriList.find(s => s.nama.toLowerCase() === this.value.trim().toLowerCase());
                if (exact) {
                    if (inputKelas) inputKelas.value = exact.kelas;
                    if (inputAsrama) inputAsrama.value = exact.asrama;
                }
            });

            inputNama.addEventListener('focus', function() {
                if (this.value.trim().length >= 1) {
                    renderSuggestions(this.value);
                }
            });

            document.addEventListener('click', function(e) {
                if (!inputNama.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        }

        function escapeJs(str) {
            return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        }

        function pilihSantri(nama, kelas, asrama, inputId, dropdownId, kelasId, asramaId) {
            const inputNama = document.getElementById(inputId);
            const dropdown = document.getElementById(dropdownId);
            const inputKelas = document.getElementById(kelasId);
            const inputAsrama = document.getElementById(asramaId);

            if (inputNama) inputNama.value = nama;
            if (inputKelas) inputKelas.value = kelas;
            if (inputAsrama) inputAsrama.value = asrama;
            if (dropdown) dropdown.classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', function() {
            setupSantriAutocomplete('manual-nama-santri', 'manual-dropdown-santri', 'manual-kelas', 'manual-asrama');
        });

        // Modal Controls
        function openModalUpload() {
            document.getElementById('modal-upload').classList.remove('hidden');
        }
        function closeModalUpload() {
            document.getElementById('modal-upload').classList.add('hidden');
        }

        function openModalTambahManual() {
            document.getElementById('modal-tambah-manual').classList.remove('hidden');
            const inputNama = document.getElementById('manual-nama-santri');
            if (inputNama) setTimeout(() => inputNama.focus(), 100);
        }
        function closeModalTambahManual() {
            document.getElementById('modal-tambah-manual').classList.add('hidden');
        }

        function openModalEdit(item) {
            const form = document.getElementById('form-edit-surat');
            form.action = '/admin/surat-uks/' + item.id;

            const tgl = item.tanggal_pembelian ? item.tanggal_pembelian.substring(0, 10) : (item.tanggal_cetak ? item.tanggal_cetak.substring(0, 10) : '');
            const batas = item.batas_surat ? item.batas_surat.substring(0, 10) : '';

            document.getElementById('edit-tanggal').value = tgl;
            document.getElementById('edit-jenis').value = item.jenis || 'pulang';
            document.getElementById('edit-nama').value = item.nama_santri || '';
            document.getElementById('edit-kelas').value = item.kelas || '';
            document.getElementById('edit-asrama').value = item.asrama || '';
            document.getElementById('edit-batas').value = batas;
            document.getElementById('edit-status-pembayaran').value = item.status_pembayaran || 'lunas';

            document.getElementById('modal-edit').classList.remove('hidden');
        }
        function closeModalEdit() {
            document.getElementById('modal-edit').classList.add('hidden');
        }

        // Tutup semua modal dengan tombol Escape pada keyboard
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModalUpload();
                closeModalTambahManual();
                closeModalEdit();
            }
        });

        // Realtime Stats Synchronizer
        function refreshSuratUksStats() {
            fetch('{{ route('admin.surat-uks.stats') }}', {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(d => {
                // 1. Total Surat Keluar
                const elTotal = document.getElementById('stat-total-tercetak');
                if (elTotal) elTotal.textContent = Number(d.total_surat ?? d.total_tercetak ?? 0).toLocaleString('id-ID');

                const elPulang = document.getElementById('stat-cetak-pulang');
                if (elPulang) elPulang.textContent = Number(d.total_cetak_pulang || 0).toLocaleString('id-ID');

                const elSakit = document.getElementById('stat-cetak-sakit');
                if (elSakit) elSakit.textContent = Number(d.total_cetak_sakit || 0).toLocaleString('id-ID');

                // 2. Kas Masuk (Lunas)
                const elKas = document.getElementById('stat-total-kas');
                if (elKas) elKas.textContent = 'Rp ' + Number(d.total_kas_masuk || 0).toLocaleString('id-ID');

                const elJmlTerjual = document.getElementById('stat-jumlah-terjual');
                if (elJmlTerjual) elJmlTerjual.textContent = '(' + Number(d.total_lunas || 0).toLocaleString('id-ID') + ' lbr)';

                const elKasPulang = document.getElementById('stat-kas-pulang');
                if (elKasPulang) elKasPulang.textContent = 'Rp ' + Number(d.kas_masuk_pulang || 0).toLocaleString('id-ID');

                const elKasSakit = document.getElementById('stat-kas-sakit');
                if (elKasSakit) elKasSakit.textContent = 'Rp ' + Number(d.kas_masuk_sakit || 0).toLocaleString('id-ID');

                // 3. Bon UKS
                const elBon = document.getElementById('stat-total-bon');
                if (elBon) elBon.textContent = 'Rp ' + Number(d.total_kas_bon || 0).toLocaleString('id-ID');

                const elJmlBon = document.getElementById('stat-jumlah-bon');
                if (elJmlBon) elJmlBon.textContent = '(' + Number(d.total_bon || 0).toLocaleString('id-ID') + ' lbr)';

                // Tab counts
                const tabLunas = document.getElementById('tab-count-lunas');
                if (tabLunas) tabLunas.textContent = d.total_lunas || 0;

                const tabBon = document.getElementById('tab-count-bon');
                if (tabBon) tabBon.textContent = d.total_bon || 0;

                // Sidebar badge
                const badge = document.getElementById('sidebar-badge-surat-uks');
                if (badge) {
                    const count = d.badge_aktif ?? d.jumlah_terjual ?? 0;
                    if (count > 0) {
                        badge.textContent = count;
                        badge.classList.remove('hidden');
                        badge.style.display = '';
                    } else {
                        badge.textContent = '0';
                        badge.classList.add('hidden');
                        badge.style.display = 'none';
                    }
                }
            })
            .catch(err => console.warn('Gagal memuat statistik realtime:', err));
        }

        window.addEventListener('item-deleted', function(e) {
            refreshSuratUksStats();
        });
    </script>
    @endpush
</x-app-layout>
