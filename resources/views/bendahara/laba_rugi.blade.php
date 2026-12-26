@extends('layouts.app')

@section('title', 'Laporan Laba Rugi - Bendahara Al-Falah Putra')

@section('content')
<div class="space-y-6" x-data="labaRugiApp()">

    <!-- ========================================================================= -->
    <!-- HEADER & AKSI UTAMA                                                       -->
    <!-- ========================================================================= -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1">
                <span>Bendahara</span>
                <span>/</span>
                <span class="text-[#157347] font-semibold">Laporan Laba Rugi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Laporan Laba Rugi (Surplus / Defisit)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Ikhtisar komprehensif penerimaan, pengeluaran, dan hasil bersih kas operasional periode
                <strong class="text-slate-700 font-semibold">{{ $labelPeriode }}</strong>.
            </p>
        </div>

        <!-- Tombol Aksi Header: Unduh PDF -->
        <div class="flex items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('admin.bendahara.laba-rugi.cetak', request()->query()) }}"
               target="_blank"
               class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs sm:text-sm shadow-sm transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Unduh Laporan PDF</span>
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PANEL FILTER PERIODE LAPORAN (RESPONSIF MOBILE & DESKTOP BEBAS BENTROK)    -->
    <!-- ========================================================================= -->
    <div class="bg-white p-3 sm:p-4 rounded-xl border border-slate-100" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
        <form method="GET" action="{{ route('admin.bendahara.laba-rugi') }}">
            <!-- KHUSUS LAYAR MOBILE (sm:hidden): RINGKAS & TANGGAL RAPI -->
            <div class="sm:hidden">
                @if($filterTipe === 'kustom')
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <select name="filter_tipe" onchange="this.form.submit()" class="w-28 text-xs font-semibold rounded-xl border-slate-200 py-2 px-2.5 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] text-slate-800 shrink-0">
                                <option value="bulan" {{ $filterTipe === 'bulan' ? 'selected' : '' }}>Bulanan</option>
                                <option value="tahun" {{ $filterTipe === 'tahun' ? 'selected' : '' }}>Tahunan</option>
                                <option value="kustom" {{ $filterTipe === 'kustom' ? 'selected' : '' }}>Bebas</option>
                                <option value="semua" {{ $filterTipe === 'semua' ? 'selected' : '' }}>Semua</option>
                            </select>
                            <span class="text-xs text-slate-500 font-medium truncate">Tentukan rentang tanggal:</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <input type="date" name="dari_tanggal" value="{{ $dari }}" class="flex-1 min-w-0 text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] py-2 px-2.5">
                            <span class="text-xs text-slate-400 shrink-0">s/d</span>
                            <input type="date" name="sampai_tanggal" value="{{ $sampai }}" class="flex-1 min-w-0 text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] py-2 px-2.5">
                            <button type="submit" class="py-2 px-3 rounded-xl bg-[#157347] text-white font-semibold text-xs shrink-0 hover:bg-[#115e3a] transition">OK</button>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2">
                        <!-- Dropdown Pilihan Tipe Filter -->
                        <select name="filter_tipe" onchange="this.form.submit()" class="w-28 text-xs font-semibold rounded-xl border-slate-200 py-2 px-2.5 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] text-slate-800 shrink-0">
                            <option value="bulan" {{ $filterTipe === 'bulan' ? 'selected' : '' }}>Bulanan</option>
                            <option value="tahun" {{ $filterTipe === 'tahun' ? 'selected' : '' }}>Tahunan</option>
                            <option value="kustom" {{ $filterTipe === 'kustom' ? 'selected' : '' }}>Bebas</option>
                            <option value="semua" {{ $filterTipe === 'semua' ? 'selected' : '' }}>Semua</option>
                        </select>

                        <!-- Dropdown Pilihan Nilai Sejajar (Bulanan / Tahunan / Semua) -->
                        <div class="flex-1 min-w-0">
                            @if($filterTipe === 'bulan')
                                <select name="filter_bulan" onchange="this.form.submit()" class="w-full text-xs font-semibold rounded-xl border-slate-200 py-2 px-2.5 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] text-slate-800 truncate">
                                    @foreach($bulanTersedia as $b)
                                        <option value="{{ $b['ym'] }}" {{ $filterBulan === $b['ym'] ? 'selected' : '' }}>
                                            {{ $b['nama_bulan'] }}
                                        </option>
                                    @endforeach
                                </select>
                            @elseif($filterTipe === 'tahun')
                                <select name="filter_tahun" onchange="this.form.submit()" class="w-full text-xs font-semibold rounded-xl border-slate-200 py-2 px-2.5 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] text-slate-800">
                                    @foreach($tahunTersedia as $t)
                                        <option value="{{ $t['tahun'] }}" {{ $filterTahun == $t['tahun'] ? 'selected' : '' }}>
                                            {{ $t['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <span class="text-xs text-slate-500 italic block truncate py-2 px-2.5 bg-slate-50/70 rounded-xl border border-slate-200">Semua Pembukuan</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- KHUSUS LAYAR DESKTOP / TABLET (hidden sm:flex) -->
            <div class="hidden sm:flex sm:items-center justify-between gap-3">
                <!-- Mode Filter Cepat: Bulanan, Tahunan, Rentang Bebas, Semua -->
                <div class="inline-flex rounded-xl p-1 bg-slate-100/80 border border-slate-200/80 shrink-0">
                    <button type="submit" name="filter_tipe" value="bulan"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition text-center {{ $filterTipe === 'bulan' ? 'bg-white text-[#157347] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Bulanan
                    </button>
                    <button type="submit" name="filter_tipe" value="tahun"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition text-center {{ $filterTipe === 'tahun' ? 'bg-white text-[#157347] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Tahunan
                    </button>
                    <button type="submit" name="filter_tipe" value="kustom"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition text-center {{ $filterTipe === 'kustom' ? 'bg-white text-[#157347] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Rentang Bebas
                    </button>
                    <button type="submit" name="filter_tipe" value="semua"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition text-center {{ $filterTipe === 'semua' ? 'bg-white text-[#157347] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Semua
                    </button>
                </div>

                <!-- Kontrol Dropdown / Tanggal Sejajar Desktop -->
                <div class="flex items-center gap-2 justify-end">
                    @if($filterTipe === 'bulan')
                        <select name="filter_bulan" onchange="this.form.submit()" class="w-60 text-xs sm:text-sm font-semibold rounded-xl border-slate-200 py-2 px-3 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            @foreach($bulanTersedia as $b)
                                <option value="{{ $b['ym'] }}" {{ $filterBulan === $b['ym'] ? 'selected' : '' }}>
                                    {{ $b['nama_bulan'] }}
                                </option>
                            @endforeach
                        </select>
                    @elseif($filterTipe === 'tahun')
                        <select name="filter_tahun" onchange="this.form.submit()" class="w-48 text-xs sm:text-sm font-semibold rounded-xl border-slate-200 py-2 px-3 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            @foreach($tahunTersedia as $t)
                                <option value="{{ $t['tahun'] }}" {{ $filterTahun == $t['tahun'] ? 'selected' : '' }}>
                                    {{ $t['label'] }}
                                </option>
                            @endforeach
                        </select>
                    @elseif($filterTipe === 'kustom')
                        <div class="flex items-center gap-1.5">
                            <input type="date" name="dari_tanggal" value="{{ $dari }}" class="text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] py-2 px-2.5">
                            <span class="text-xs text-slate-400">s/d</span>
                            <input type="date" name="sampai_tanggal" value="{{ $sampai }}" class="text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] py-2 px-2.5">
                            <button type="submit" class="py-2 px-3.5 rounded-xl bg-[#157347] text-white font-semibold text-xs hover:bg-[#115e3a] transition shrink-0">
                                OK
                            </button>
                        </div>
                    @else
                        <span class="text-xs text-slate-500 py-1 px-2 italic">Akumulasi seluruh data pembukuan</span>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================================================= -->
    <!-- METRIK UTAMA: MOBILE OVERVIEW CARD (md:hidden) & DESKTOP 3-CARD (hidden md:grid) -->
    <!-- ========================================================================= -->

    <!-- 1. TAMPILAN KHUSUS MOBILE: SMART FINANCIAL OVERVIEW CARD -->
    <div class="md:hidden bg-white rounded-xl p-4 sm:p-5 border border-slate-100 space-y-3" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid {{ $isSurplus ? '#157347' : '#e11d48' }};">
        <!-- Status & Nominal Bersih Utama -->
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs font-bold uppercase tracking-wider {{ $isSurplus ? 'text-[#157347]' : 'text-rose-700' }} block">
                    {{ $isSurplus ? 'Surplus Kas Operasional' : 'Defisit Kas Operasional' }}
                </span>
                <div class="text-lg font-bold font-mono tabular-nums tracking-tight {{ $isSurplus ? 'text-[#157347]' : 'text-rose-800' }} mt-0.5">
                    {{ $isSurplus ? '+' : '' }}Rp {{ number_format($surplusDefisit, 0, ',', '.') }}
                </div>
            </div>
            <div class="px-2.5 py-1 rounded-xl text-xs font-bold tabular-nums shrink-0 {{ $isSurplus ? 'bg-emerald-50 text-[#157347] border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' }}">
                Rasio: {{ $marginSurplusDefisit }}%
            </div>
        </div>

        <!-- 2 Kolom Mini Sejajar: Penerimaan vs Beban -->
        <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-100">
            <div class="p-2.5 sm:p-3 rounded-xl bg-emerald-50/60 border border-emerald-100">
                <span class="text-[11px] font-bold uppercase tracking-wide text-emerald-800 block leading-tight">Total Pendapatan (A)</span>
                <span class="text-xs sm:text-sm font-bold font-mono tabular-nums text-[#157347] block truncate mt-1">
                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                </span>
                <span class="text-[10px] text-emerald-600 block truncate mt-0.5">Termasuk Saldo Lalu</span>
            </div>
            <div class="p-2.5 sm:p-3 rounded-xl bg-rose-50/60 border border-rose-100">
                <span class="text-[11px] font-bold uppercase tracking-wide text-rose-800 block leading-tight">Total Beban (B)</span>
                <span class="text-xs sm:text-sm font-bold font-mono tabular-nums text-rose-700 block truncate mt-1">
                    Rp {{ number_format($totalBeban, 0, ',', '.') }}
                </span>
                <span class="text-[10px] text-rose-600 block truncate mt-0.5 tabular-nums">{{ $bebans->count() }} pos pengeluaran</span>
            </div>
        </div>
    </div>

    <!-- 2. TAMPILAN DESKTOP: 3 KARTU SEJAJAR LENGKAP -->
    <div class="hidden md:grid md:grid-cols-3 gap-4 sm:gap-5">

        <!-- KARTU 1: PENDAPATAN + SALDO PERIODE LALU -->
        <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-100 flex flex-col justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block truncate">Total Pendapatan (Debit)</span>
                    <h3 class="text-lg sm:text-xl font-bold text-[#157347] mt-1 font-mono tabular-nums tracking-tight">
                        Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1 truncate tabular-nums">
                        Termasuk Saldo Lalu (Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }})
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#157347] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                </div>
            </div>
        </div>

        <!-- KARTU 2: BEBAN -->
        <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-100 flex flex-col justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #e11d48;">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block truncate">Total Beban (Kredit)</span>
                    <h3 class="text-lg sm:text-xl font-bold text-rose-700 mt-1 font-mono tabular-nums tracking-tight">
                        Rp {{ number_format($totalBeban, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1 truncate tabular-nums">
                        {{ $bebans->count() }} pos kategori pengeluaran
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                </div>
            </div>
        </div>

        <!-- KARTU 3: SURPLUS / DEFISIT BERSIH -->
        <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-100 flex flex-col justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid {{ $isSurplus ? '#157347' : '#e11d48' }};">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ $isSurplus ? 'text-[#157347]' : 'text-rose-700' }} block truncate">
                        {{ $isSurplus ? 'Surplus Kas Operasional' : 'Defisit Kas Operasional' }}
                    </span>
                    <h3 class="text-lg sm:text-xl font-bold mt-1 font-mono tabular-nums tracking-tight {{ $isSurplus ? 'text-[#157347]' : 'text-rose-800' }}">
                        {{ $isSurplus ? '+' : '' }}Rp {{ number_format($surplusDefisit, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1 truncate tabular-nums">
                        Rasio Sisa Kas: <strong>{{ $marginSurplusDefisit }}%</strong>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $isSurplus ? 'bg-emerald-50 text-[#157347]' : 'bg-rose-50 text-rose-800' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        @if($isSurplus)
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        @endif
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- TABEL RINCIAN PENDAPATAN & BEBAN (DUA SISI / SEBELAH-MENYEBELAH DI DESKTOP) -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 items-stretch">

        <!-- KOLOM KIRI: RINCIAN PENDAPATAN (PENERIMAAN + SALDO PERIODE LALU) -->
        <div class="bg-white rounded-xl border border-slate-100 overflow-hidden flex flex-col justify-between h-full" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div>
                <div class="p-4 sm:p-4.5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="p-1.5 rounded-lg bg-emerald-50 text-[#157347] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800 truncate">I. Pendapatan Kas (Penerimaan)</h2>
                            <p class="text-xs text-slate-500 truncate mt-0.5">Saldo periode lalu + rincian penerimaan</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold tabular-nums px-2.5 py-1 rounded-full bg-emerald-50 text-[#157347] border border-emerald-200 shrink-0">
                        {{ $pendapatans->count() + 1 }} Komponen
                    </span>
                </div>

                <!-- Tampilan Desktop: Tabel Lengkap -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm divide-y divide-slate-100">
                        <thead class="bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-3.5 py-3 text-center w-10">No</th>
                                <th class="px-3.5 py-3">Pos Akun / Kategori</th>
                                <th class="px-3.5 py-3 text-center w-20">Volume</th>
                                <th class="px-3.5 py-3 text-right">Nominal</th>
                                <th class="px-3.5 py-3 text-right w-16">Porsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <!-- Baris 1: Saldo Periode Sebelumnya (Bulan Lalu / Tahun Lalu) -->
                            <tr class="bg-emerald-50/30 hover:bg-emerald-50/60 transition">
                                <td class="px-3.5 py-3.5 text-center text-[#157347] font-bold tabular-nums text-xs">1</td>
                                <td class="px-3.5 py-3.5 font-bold text-slate-800 leading-snug">
                                    {{ $labelSaldoAwal ?? (($filterTipe ?? 'bulan') === 'tahun' ? 'Saldo Kas Periode Sebelumnya (Tahun Lalu)' : 'Saldo Kas Periode Sebelumnya (Bulan Lalu)') }}
                                </td>
                                <td class="px-3 py-3.5 text-center text-xs text-slate-500 whitespace-nowrap">Saldo Awal</td>
                                <td class="px-3.5 py-3.5 text-right font-mono tabular-nums font-bold text-xs sm:text-sm text-[#157347] whitespace-nowrap">
                                    Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-3.5 py-3.5 text-right font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                                    {{ $persentaseSaldoAwal ?? (($totalPendapatan > 0 && ($saldoAwal ?? 0) > 0) ? round((($saldoAwal ?? 0) / $totalPendapatan) * 100, 1) : 0) }}%
                                </td>
                            </tr>

                            <!-- Baris Berikutnya: Penerimaan Kas Periode Ini -->
                            @forelse($pendapatans as $idx => $item)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-3.5 py-3.5 text-center text-slate-400 tabular-nums text-xs">{{ $idx + 2 }}</td>
                                    <td class="px-3.5 py-3.5 font-medium text-slate-800 leading-snug">{{ $item->kategori }}</td>
                                    <td class="px-3 py-3.5 text-center text-xs text-slate-500 tabular-nums whitespace-nowrap">{{ $item->jumlah_transaksi }}x</td>
                                    <td class="px-3.5 py-3.5 text-right font-mono tabular-nums font-bold text-xs sm:text-sm text-[#157347] whitespace-nowrap">
                                        Rp {{ number_format($item->total, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3.5 text-right font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                                        {{ $item->persentase }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-3.5 py-3.5 text-center text-slate-400 text-xs">-</td>
                                    <td colspan="4" class="px-3.5 py-3.5 text-slate-400 text-xs italic">
                                        Tidak ada tambahan penerimaan kas baru pada periode ini (Rp 0).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tampilan Mobile: List Item Finansial Bersih & Jelas -->
                <div class="md:hidden divide-y divide-slate-100 bg-white">
                    <!-- Baris Saldo Periode Sebelumnya -->
                    <div class="p-3.5 sm:p-4 bg-emerald-50/40 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-bold text-slate-900 leading-snug">
                                    {{ $labelSaldoAwal ?? (($filterTipe ?? 'bulan') === 'tahun' ? 'Saldo Kas Periode Sebelumnya (Tahun Lalu)' : 'Saldo Kas Periode Sebelumnya (Bulan Lalu)') }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-[#157347] shrink-0">Saldo Awal</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Porsi Kas: <span class="font-mono tabular-nums font-semibold">{{ $persentaseSaldoAwal ?? (($totalPendapatan > 0 && ($saldoAwal ?? 0) > 0) ? round((($saldoAwal ?? 0) / $totalPendapatan) * 100, 1) : 0) }}%</span>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-mono tabular-nums font-bold text-xs sm:text-sm text-[#157347]">
                                Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Baris Rincian Penerimaan Periode Ini -->
                    @forelse($pendapatans as $idx => $item)
                        <div class="p-3.5 sm:p-4 hover:bg-slate-50/80 transition flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs sm:text-sm font-bold text-slate-900 leading-snug truncate">{{ $item->kategori }}</div>
                                <p class="text-xs text-slate-500 mt-1 tabular-nums">
                                    {{ $item->jumlah_transaksi }}x transaksi &bull; Porsi <span class="font-mono font-semibold">{{ $item->persentase }}%</span>
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono tabular-nums font-bold text-xs sm:text-sm text-[#157347]">
                                    Rp {{ number_format($item->total, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-400 text-xs italic">
                            Tidak ada tambahan penerimaan kas baru pada periode ini (Rp 0).
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Subtotal Pendapatan (Penerimaan + Saldo Periode Lalu) -->
            <div class="p-3.5 sm:p-4 bg-emerald-50/70 border-t border-emerald-200 flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-950 uppercase tracking-wide">Total Pendapatan (A):</span>
                <span class="font-mono tabular-nums font-bold text-sm sm:text-base text-[#157347] whitespace-nowrap">
                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- KOLOM KANAN: RINCIAN BEBAN (PENGELUARAN) -->
        <div class="bg-white rounded-xl border border-slate-100 overflow-hidden flex flex-col justify-between h-full" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #e11d48;">
            <div>
                <div class="p-4 sm:p-4.5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="p-1.5 rounded-lg bg-rose-50 text-rose-700 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800 truncate">II. Beban Kas (Pengeluaran)</h2>
                            <p class="text-xs text-slate-500 truncate mt-0.5">Rincian per pos biaya operasional</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold tabular-nums px-2.5 py-1 rounded-full bg-rose-50 text-rose-800 border border-rose-200 shrink-0">
                        {{ $bebans->count() }} Akun
                    </span>
                </div>

                <!-- Tampilan Desktop: Tabel Lengkap -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm divide-y divide-slate-100">
                        <thead class="bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-3.5 py-3 text-center w-10">No</th>
                                <th class="px-3.5 py-3">Pos Akun / Kategori</th>
                                <th class="px-3.5 py-3 text-center w-20">Volume</th>
                                <th class="px-3.5 py-3 text-right">Nominal</th>
                                <th class="px-3.5 py-3 text-right w-16">Porsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($bebans as $idx => $item)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-3.5 py-3.5 text-center text-slate-400 tabular-nums text-xs">{{ $idx + 1 }}</td>
                                    <td class="px-3.5 py-3.5 font-medium text-slate-800 leading-snug">{{ $item->kategori }}</td>
                                    <td class="px-3 py-3.5 text-center text-xs text-slate-500 tabular-nums whitespace-nowrap">{{ $item->jumlah_transaksi }}x</td>
                                    <td class="px-3.5 py-3.5 text-right font-mono tabular-nums font-bold text-xs sm:text-sm text-rose-700 whitespace-nowrap">
                                        Rp {{ number_format($item->total, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3.5 text-right font-mono tabular-nums text-xs text-slate-500 whitespace-nowrap">
                                        {{ $item->persentase }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3.5 py-4 text-center text-slate-400 text-xs italic">
                                        Tidak ada mutasi pengeluaran kas pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tampilan Mobile: List Item Finansial Bersih & Jelas -->
                <div class="md:hidden divide-y divide-slate-100 bg-white">
                    @forelse($bebans as $idx => $item)
                        <div class="p-3.5 sm:p-4 hover:bg-slate-50/80 transition flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs sm:text-sm font-bold text-slate-900 leading-snug truncate">{{ $item->kategori }}</div>
                                <p class="text-xs text-slate-500 mt-1 tabular-nums">
                                    {{ $item->jumlah_transaksi }}x transaksi &bull; Porsi <span class="font-mono font-semibold">{{ $item->persentase }}%</span>
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono tabular-nums font-bold text-xs sm:text-sm text-rose-700">
                                    Rp {{ number_format($item->total, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-400 text-xs italic">
                            Tidak ada mutasi pengeluaran kas pada periode ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Subtotal Beban -->
            <div class="p-3.5 sm:p-4 bg-rose-50/70 border-t border-rose-200 flex items-center justify-between">
                <span class="text-xs font-bold text-rose-900 uppercase tracking-wide">Total Beban (B):</span>
                <span class="font-mono tabular-nums font-bold text-sm sm:text-base text-rose-800 whitespace-nowrap">
                    Rp {{ number_format($totalBeban, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- KESIMPULAN REKAPITULASI HASIL BERSIH (A - B = SURPLUS / DEFISIT)           -->
    <!-- ========================================================================= -->
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-100" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid {{ $isSurplus ? '#157347' : '#e11d48' }};">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-xl {{ $isSurplus ? 'bg-emerald-50/60 border border-emerald-200' : 'bg-rose-50/60 border border-rose-200' }}">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold uppercase tracking-wider {{ $isSurplus ? 'text-[#157347]' : 'text-rose-800' }} block">
                    Hasil Akhir Pembukuan (A - B):
                </span>
                <h3 class="text-sm sm:text-base font-bold {{ $isSurplus ? 'text-emerald-950' : 'text-rose-950' }} mt-0.5">
                    {{ $isSurplus ? 'SURPLUS KAS OPERASIONAL' : 'DEFISIT KAS OPERASIONAL' }}
                </h3>
                <p class="text-xs {{ $isSurplus ? 'text-emerald-800' : 'text-rose-700' }} mt-1 leading-relaxed tabular-nums">
                    Pendapatan Kas (Rp {{ number_format($totalPendapatanPeriode ?? 0, 0, ',', '.') }}) + Saldo Periode Lalu (Rp {{ number_format($saldoAwal ?? 0, 0, ',', '.') }}) dikurangi Beban Kas (Rp {{ number_format($totalBeban, 0, ',', '.') }}) menghasilkan <strong>{{ $isSurplus ? 'Surplus Kas' : 'Defisit Kas' }} sebesar Rp {{ number_format(abs($surplusDefisit), 0, ',', '.') }}</strong> (Sinkron Buku Kas &amp; Neraca).
                </p>
            </div>

            <div class="text-left sm:text-right shrink-0">
                <span class="text-xs uppercase font-bold text-slate-500 block sm:hidden mb-0.5">Saldo Akhir:</span>
                <div class="text-base sm:text-lg font-bold font-mono tabular-nums tracking-tight {{ $isSurplus ? 'text-[#157347]' : 'text-rose-800' }}">
                    {{ $isSurplus ? '+' : '' }}Rp {{ number_format($surplusDefisit, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function labaRugiApp() {
    return {
        // Alpine logic placeholder jika diperlukan interaksi client-side
    };
}
</script>
@endsection
