<x-app-layout>
    @section('title', 'Dashboard Sekretariat')

    <div class="space-y-5 sm:space-y-6">
        <!-- 1. Page Header Bersih dengan Sapaan & Pintasan Cepat -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#e8f4ee] text-[#157347] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#157347]"></span>
                        {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="hidden sm:inline text-slate-300">&bull;</span>
                    <span class="hidden sm:inline">Arsip: <strong class="text-slate-700">{{ $totalArsip }} Berkas</strong></span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-800 truncate">
                    Dashboard Sekretariat
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">
                    Ahlan wa Sahlan, <span class="font-semibold text-slate-700">{{ Auth::user()->name ?? 'Sekretaris' }}</span> &mdash; Pusat kendali persuratan, kesantrian, dan agenda pondok.
                </p>
            </div>

            <!-- Pintasan Cepat Ringkas (Selaras Gaya Referensi) -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.surat-keluar.create') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#157347] hover:bg-[#0f5132] text-white text-xs font-semibold shadow-xs transition-all hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                    <span>Buat Surat Keluar</span>
                </a>
                <a href="{{ route('admin.surat-masuk.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#157347] border border-slate-200/80 text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z" />
                    </svg>
                    <span>Surat Masuk</span>
                </a>
                <a href="{{ route('admin.agenda.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#157347] border border-slate-200/80 text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Agenda</span>
                </a>
                <a href="{{ route('admin.arsip.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#157347] border border-slate-200/80 text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah Arsip</span>
                </a>
            </div>
        </div>

        <!-- 2. Peringatan Agenda H-1 (Jika Ada Kegiatan Besok) -->
        @if ($agendasBesok->count() > 0)
            <div class="bg-[#fffbeb] rounded-xl p-4 sm:p-5 space-y-3"
                 style="box-shadow: 0 4px 18px rgba(217, 119, 6, 0.08); border-left: 4px solid #f59e0b;">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 text-amber-950 font-bold text-xs sm:text-sm">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <span>Peringatan Agenda H-1: Terdapat {{ $agendasBesok->count() }} Kegiatan Besok Hari</span>
                    </div>
                    <a href="{{ route('admin.agenda.index', ['view' => 'kalender']) }}" class="text-xs text-[#157347] hover:underline font-bold flex items-center gap-1">
                        <span>Buka Kalender</span>
                        <span>&rarr;</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($agendasBesok as $ab)
                        <div class="p-3.5 bg-white rounded-xl flex items-center justify-between text-xs gap-3 shadow-2xs">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-slate-900 truncate text-sm">{{ $ab->judul }}</h4>
                                <p class="text-slate-500 text-xs mt-0.5">Waktu: {{ $ab->mulai->format('H:i') }} WIB &bull; Lokasi: {{ $ab->lokasi }}</p>
                                <p class="text-xs text-amber-800 font-semibold mt-0.5">PJ: {{ $ab->pj ? $ab->pj->nama : '-' }}</p>
                            </div>
                            <a href="{{ route('admin.agenda.show', $ab) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-[#157347] hover:bg-[#0f5132] text-white font-semibold rounded-lg text-xs transition shrink-0">
                                <span>Detail</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 3. Metrik Operasional Persuratan & Administrasi Bulan Ini (Tenang & Seragam) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-5">
            <!-- Surat Masuk Bulan Ini -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3 transition-all duration-150 hover:-translate-y-0.5"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Surat Masuk</span>
                    <span class="w-9 h-9 rounded-xl bg-[#e8f4ee] text-[#157347] flex items-center justify-center">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="14" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                            <path d="M4 7l8 5.5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums">{{ number_format($suratMasukBulanIni) }}</h3>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1">
                        <span>Bulan Ini</span>
                        <a href="{{ route('admin.surat-masuk.index') }}" class="text-[#157347] font-bold hover:underline">Lihat &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- Surat Keluar Bulan Ini -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3 transition-all duration-150 hover:-translate-y-0.5"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #198754;">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Surat Keluar</span>
                    <span class="w-9 h-9 rounded-xl bg-[#e8f4ee] text-[#157347] flex items-center justify-center">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <path d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums">{{ number_format($suratKeluarBulanIni) }}</h3>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1">
                        <span>Bulan Ini</span>
                        <a href="{{ route('admin.surat-keluar.index') }}" class="text-[#157347] font-bold hover:underline">Lihat &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- Disposisi Baru -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3 transition-all duration-150 hover:-translate-y-0.5"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #f59e0b;">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Disposisi Baru</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="2" />
                            <path d="M12 7.5v4.5l3 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black {{ $suratMasukBelumDisposisi > 0 ? 'text-amber-600' : 'text-slate-900' }} tabular-nums">{{ number_format($suratMasukBelumDisposisi) }}</h3>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1">
                        <span>Menunggu Disposisi</span>
                        <a href="{{ route('admin.surat-masuk.index', ['status_disposisi' => 'baru']) }}" class="text-[#157347] font-bold hover:underline">Proses &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- Agenda Mendatang -->
            <div class="bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-3 transition-all duration-150 hover:-translate-y-0.5"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #0f5132;">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-bold text-slate-500 uppercase tracking-wider">Agenda Kegiatan</span>
                    <span class="w-9 h-9 rounded-xl bg-[#e8f4ee] text-[#157347] flex items-center justify-center">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="16" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                            <path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums">{{ number_format($agendaMendatang) }}</h3>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1">
                        <span>Kegiatan Terjadwal</span>
                        <a href="{{ route('admin.agenda.index') }}" class="text-[#157347] font-bold hover:underline">Kalender &rarr;</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Metrik Statistik Santri (Palet Hijau & Netral yang Tenang) -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 lg:gap-5">
            <a href="{{ route('admin.santri.index') }}"
               class="col-span-2 md:col-span-1 bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-2.5 transition-all duration-150 hover:-translate-y-0.5 group"
               style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Santri Aktif</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#157347] text-white">Total Warga</span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-[#0f5132] tabular-nums">{{ number_format($totalSantriAktif, 0, ',', '.') }}</h3>
                    <p class="text-[11px] text-slate-500 font-medium mt-1">Seluruh Jenjang Pondok</p>
                </div>
            </a>

            <a href="{{ route('admin.santri.index') }}"
               class="col-span-1 bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-2.5 transition-all duration-150 hover:-translate-y-0.5 group"
               style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Santri MTs</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#e8f4ee] text-[#157347]">VII&ndash;IX</span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums group-hover:text-[#157347] transition-colors">{{ number_format($countMts, 0, ',', '.') }}</h3>
                    <p class="text-[11px] text-[#157347] font-semibold mt-1">{{ $pctMts }}% dari total</p>
                </div>
            </a>

            <a href="{{ route('admin.santri.index') }}"
               class="col-span-1 bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-2.5 transition-all duration-150 hover:-translate-y-0.5 group"
               style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Santri MA</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#e8f4ee] text-[#157347]">X&ndash;XII</span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums group-hover:text-[#157347] transition-colors">{{ number_format($countMa, 0, ',', '.') }}</h3>
                    <p class="text-[11px] text-[#157347] font-semibold mt-1">{{ $pctMa }}% dari total</p>
                </div>
            </a>

            <a href="{{ route('admin.santri.index', ['search' => 'Mutakhorijin']) }}"
               class="col-span-1 bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-2.5 transition-all duration-150 hover:-translate-y-0.5 group"
               style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Mutakhorijin</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800">Khidmah</span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums group-hover:text-[#157347] transition-colors">{{ number_format($countMutakhorijin, 0, ',', '.') }}</h3>
                    <p class="text-[11px] text-slate-500 font-semibold mt-1">{{ $pctMutakhorijin }}% dari total</p>
                </div>
            </a>

            <a href="{{ route('admin.santri.index', ['search' => 'Mahasantri']) }}"
               class="col-span-1 bg-white rounded-xl p-4 sm:p-5 flex flex-col justify-between gap-2.5 transition-all duration-150 hover:-translate-y-0.5 group"
               style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Mahasantri</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">Kuliah</span>
                </div>
                <div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums group-hover:text-[#157347] transition-colors">{{ number_format($countMahasantri, 0, ',', '.') }}</h3>
                    <p class="text-[11px] text-slate-500 font-semibold mt-1">{{ $pctMahasantri }}% dari total</p>
                </div>
            </a>
        </div>

        <!-- 5. Komposisi Jenjang Santri & Hunian Asrama -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Sebaran Jenjang -->
            <div class="lg:col-span-6 bg-white rounded-xl p-5 sm:p-6 flex flex-col justify-between"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div>
                    <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-[#e8f4ee] text-[#157347] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 3l9 4.5-9 4.5-9-4.5L12 3z" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                    <path d="M6 10.5v5c0 1.8 2.7 3 6 3s6-1.2 6-3v-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-800">Sebaran Jenjang Santri</h2>
                                <p class="text-xs text-slate-500">Proporsi santri berdasarkan tingkat pendidikan</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#e8f4ee] text-[#157347]">
                            {{ $totalSantriAktif }} Santri
                        </span>
                    </div>

                    <!-- Segmented Bar -->
                    <div class="mt-4 space-y-1.5">
                        <div class="h-3 w-full bg-slate-100 rounded-full flex overflow-hidden p-0.5 gap-0.5">
                            @if ($pctMts > 0)
                                <div style="width: {{ $pctMts }}%; background-color: #0f5132;" class="h-full rounded-l-full transition-all" title="MTs: {{ $countMts }} ({{ $pctMts }}%)"></div>
                            @endif
                            @if ($pctMa > 0)
                                <div style="width: {{ $pctMa }}%; background-color: #198754;" class="h-full transition-all" title="MA: {{ $countMa }} ({{ $pctMa }}%)"></div>
                            @endif
                            @if ($pctMutakhorijin > 0)
                                <div style="width: {{ $pctMutakhorijin }}%; background-color: #f59e0b;" class="h-full transition-all" title="Mutakhorijin: {{ $countMutakhorijin }} ({{ $pctMutakhorijin }}%)"></div>
                            @endif
                            @if ($pctMahasantri > 0)
                                <div style="width: {{ $pctMahasantri }}%; background-color: #64748b;" class="h-full rounded-r-full transition-all" title="Mahasantri: {{ $countMahasantri }} ({{ $pctMahasantri }}%)"></div>
                            @endif
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 font-medium px-0.5">
                            <span>MTs {{ $pctMts }}%</span>
                            <span>MA {{ $pctMa }}%</span>
                            <span>Mutakhorijin {{ $pctMutakhorijin }}%</span>
                            <span>Mahasantri {{ $pctMahasantri }}%</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                        <div class="p-3.5 rounded-xl bg-[#f4faf6] border border-emerald-100/80">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0f5132]">Madrasah Tsanawiyah</span>
                                <span class="text-xs font-black text-[#157347]">{{ $pctMts }}%</span>
                            </div>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-lg font-black text-slate-900 tabular-nums">{{ $countMts }}</span>
                                <span class="text-[11px] text-[#157347]">Santri</span>
                            </div>
                            <div class="mt-1.5 pt-1.5 border-t border-emerald-100 flex items-center gap-1.5 text-[10.5px] text-slate-600 font-semibold">
                                <span>VII: {{ $countMtsVII }}</span>
                                <span>&bull;</span>
                                <span>VIII: {{ $countMtsVIII }}</span>
                                <span>&bull;</span>
                                <span>IX: {{ $countMtsIX }}</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-[#f4faf6] border border-emerald-100/80">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0f5132]">Madrasah Aliyah</span>
                                <span class="text-xs font-black text-[#157347]">{{ $pctMa }}%</span>
                            </div>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-lg font-black text-slate-900 tabular-nums">{{ $countMa }}</span>
                                <span class="text-[11px] text-[#157347]">Santri</span>
                            </div>
                            <div class="mt-1.5 pt-1.5 border-t border-emerald-100 flex items-center gap-1.5 text-[10.5px] text-slate-600 font-semibold">
                                <span>X: {{ $countMaX }}</span>
                                <span>&bull;</span>
                                <span>XI: {{ $countMaXI }}</span>
                                <span>&bull;</span>
                                <span>XII: {{ $countMaXII }}</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/60">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">Mutakhorijin</span>
                                <span class="text-xs font-black text-amber-700">{{ $pctMutakhorijin }}%</span>
                            </div>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-lg font-black text-slate-900 tabular-nums">{{ $countMutakhorijin }}</span>
                                <span class="text-[11px] text-slate-500">Santri</span>
                            </div>
                            <p class="mt-1.5 pt-1.5 border-t border-slate-200/60 text-[10.5px] text-slate-600 font-medium">Tamat Kls 12 &bull; Khidmah 1 Tahun</p>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/60">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">Mahasantri</span>
                                <span class="text-xs font-black text-slate-600">{{ $pctMahasantri }}%</span>
                            </div>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-lg font-black text-slate-900 tabular-nums">{{ $countMahasantri }}</span>
                                <span class="text-[11px] text-slate-500">Santri</span>
                            </div>
                            <p class="mt-1.5 pt-1.5 border-t border-slate-200/60 text-[10.5px] text-slate-600 font-medium">Kuliah &bull; Mukim Pondok</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Data aktif sesuai database santri</span>
                    <a href="{{ route('admin.santri.index') }}" class="text-[#157347] hover:underline font-semibold">
                        Buka Data Santri &rarr;
                    </a>
                </div>
            </div>

            <!-- Statistik Hunian Asrama (Progress Bar Hijau Selaras Tema) -->
            <div class="lg:col-span-6 bg-white rounded-xl p-5 sm:p-6 flex flex-col justify-between"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div>
                    <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-[#e8f4ee] text-[#157347] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                    <path d="M3 21h18M5 21V7l7-4 7 4v14" fill="currentColor" fill-opacity="0.2" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                    <path d="M9 11h2M13 11h2M9 15h2M13 15h2" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-slate-800">Statistik Hunian Asrama</h2>
                                <p class="text-xs text-slate-500">Keterisian kamar berpenghuni santri aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                {{ $totalKamarTerisi }} Kamar
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#e8f4ee] text-[#157347]">
                                {{ $totalSantriBerasrama }} Santri
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2.5 pr-1 custom-scrollbar" style="max-height: 274px; overflow-y: auto;">
                        @forelse ($hunianKamarList as $hk)
                            @php
                                $pctKamar = $maxHunian > 0 ? round(($hk['total'] / $maxHunian) * 100) : 0;
                            @endphp
                            <div class="p-3 rounded-xl bg-[#f8faf9] hover:bg-[#eef7f2]/60 transition">
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold text-slate-800 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#157347]"></span>
                                        {{ $hk['nama'] }}
                                    </span>
                                    <span class="inline-flex items-center font-bold text-[#157347] bg-[#e8f4ee] px-2.5 py-0.5 rounded-full text-[11px] tabular-nums">
                                        {{ $hk['total'] }} Santri
                                    </span>
                                </div>
                                <div class="h-2 w-full bg-slate-200/70 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all" style="width: {{ max($pctKamar, 5) }}%; background: linear-gradient(90deg, #157347, #22a066); min-width: 6px;"></div>
                                </div>
                            </div>
                        @empty
                            <div class="h-40 flex flex-col items-center justify-center text-center p-6 text-slate-400">
                                <p class="text-xs">Belum ada data kamar terisi.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    @if ($totalSantriTanpaKamar > 0)
                        <span class="text-amber-700 font-medium truncate">
                            {{ $totalSantriTanpaKamar }} santri belum ada alokasi kamar
                        </span>
                    @else
                        <span class="text-[#157347] font-medium">Seluruh santri aktif telah memiliki kamar</span>
                    @endif
                    <a href="{{ route('admin.santri.index') }}" class="text-[#157347] hover:underline font-semibold shrink-0">
                        Kelola Kamar &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- 6. Grafik Statistik Persuratan & Status Santri -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8 bg-white rounded-xl p-5 sm:p-6 flex flex-col justify-between"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-800">Tren Persuratan (6 Bulan Terakhir)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Perbandingan volume surat masuk dan keluar</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 text-[#157347]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#157347]"></span>
                            Surat Masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-amber-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            Surat Keluar
                        </span>
                    </div>
                </div>

                <div class="relative w-full h-60 sm:h-64 lg:h-72 pt-3">
                    <canvas id="chartSurat"></canvas>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white rounded-xl p-5 sm:p-6 flex flex-col justify-between"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="pb-3.5 border-b border-slate-100">
                    <h2 class="text-sm sm:text-base font-bold text-slate-800">Distribusi Status Santri</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Total terdaftar: <strong class="text-slate-800">{{ number_format($totalSantriSemua, 0, ',', '.') }} Santri</strong></p>
                </div>

                <div class="relative w-full h-44 sm:h-48 lg:h-52 flex items-center justify-center my-auto py-2">
                    <canvas id="chartSantri"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-2">
                        <span class="text-2xl sm:text-3xl font-extrabold text-slate-800 tabular-nums leading-none">{{ number_format($totalSantriSemua, 0, ',', '.') }}</span>
                        <span class="text-[11px] font-medium text-slate-500 mt-1">Total Santri</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-3 border-t border-slate-100 text-xs">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#eef7f2] text-[#0f5132]">
                        <span class="flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-[#157347]"></span>
                            Aktif
                        </span>
                        <strong class="font-bold tabular-nums">{{ number_format($santriStatusData['aktif']) }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-100 text-slate-800">
                        <span class="flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            Lulus
                        </span>
                        <strong class="font-bold tabular-nums">{{ number_format($santriStatusData['lulus']) }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50 text-amber-950">
                        <span class="flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Mutasi
                        </span>
                        <strong class="font-bold tabular-nums">{{ number_format($santriStatusData['mutasi']) }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-100 text-slate-700">
                        <span class="flex items-center gap-1.5 font-medium">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            Keluar
                        </span>
                        <strong class="font-bold tabular-nums">{{ number_format($santriStatusData['keluar']) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Tiga Kolom Aktivitas Terbaru (Tinggi Sejajar Rapi) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            <!-- Kolom 1: Surat Masuk Terbaru -->
            <div class="bg-white rounded-xl flex flex-col overflow-hidden h-full"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="px-5 py-4 bg-[#f8faf9] border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#e8f4ee] text-[#157347] flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="5" width="18" height="14" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                                <path d="M4 7l8 5.5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800">Surat Masuk Terbaru</h2>
                            <p class="text-[11px] text-slate-500">Catatan surat masuk terakhir</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.surat-masuk.index') }}" class="text-xs text-[#157347] font-bold hover:underline">
                        Semua &rarr;
                    </a>
                </div>
                <div class="divide-y divide-slate-100 flex-1 flex flex-col">
                    @forelse ($suratMasukTerbaru as $sm)
                        <a href="{{ route('admin.surat-masuk.show', $sm) }}" class="p-4 hover:bg-[#f8faf9] transition flex items-start justify-between text-xs gap-3 block group">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-800 group-hover:text-[#157347] transition truncate text-xs sm:text-sm">{{ $sm->perihal }}</p>
                                <p class="text-[11px] sm:text-xs text-slate-500 truncate mt-0.5">Dari: {{ $sm->pengirim }} &bull; {{ $sm->tgl_diterima ? $sm->tgl_diterima->format('d-m-Y') : '-' }}</p>
                                <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded bg-[#eef7f2] text-[#157347] font-mono font-bold text-[11px]">
                                        #{{ $sm->no_agenda }}
                                    </span>
                                    <span class="text-[11px] font-mono text-slate-500 truncate">{{ $sm->no_surat }}</span>
                                </div>
                            </div>
                            <div class="shrink-0">
                                @if ($sm->status_disposisi === 'baru')
                                    <span class="px-2.5 py-0.5 bg-amber-50 text-amber-800 font-bold rounded-full text-[11px]">
                                        Baru
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 bg-[#e8f4ee] text-[#157347] font-bold rounded-full text-[11px]">
                                        {{ ucfirst($sm->status_disposisi) }}
                                    </span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="flex-1 flex flex-col items-center justify-center p-8 text-center text-slate-400 text-xs">
                            <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z" />
                                </svg>
                            </span>
                            <span>Belum ada catatan surat masuk.</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kolom 2: Surat Keluar Terbaru -->
            <div class="bg-white rounded-xl flex flex-col overflow-hidden h-full"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="px-5 py-4 bg-[#f8faf9] border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#e8f4ee] text-[#157347] flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                                <path d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800">Surat Keluar Terbaru</h2>
                            <p class="text-[11px] text-slate-500">Surat keluar terakhir diterbitkan</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.surat-keluar.index') }}" class="text-xs text-[#157347] font-bold hover:underline">
                        Semua &rarr;
                    </a>
                </div>
                <div class="divide-y divide-slate-100 flex-1 flex flex-col">
                    @forelse ($suratKeluarTerbaru as $sk)
                        <a href="{{ route('admin.surat-keluar.show', $sk) }}" class="p-4 hover:bg-[#f8faf9] transition flex items-start justify-between text-xs gap-3 block group">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-800 group-hover:text-[#157347] transition truncate text-xs sm:text-sm">{{ $sk->perihal }}</p>
                                <p class="text-[11px] sm:text-xs text-slate-500 truncate mt-0.5">Kepada: {{ $sk->tujuan }} &bull; {{ $sk->tgl_surat ? $sk->tgl_surat->format('d-m-Y') : '-' }}</p>
                                <span class="inline-block mt-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-semibold text-[11px]">
                                    {{ $sk->no_surat }}
                                </span>
                            </div>
                            <div class="shrink-0">
                                @if ($sk->status === 'draft')
                                    <span class="px-2.5 py-0.5 bg-amber-50 text-amber-800 font-bold rounded-full text-[11px]">Draft</span>
                                @else
                                    <span class="px-2.5 py-0.5 bg-[#e8f4ee] text-[#157347] font-bold rounded-full text-[11px]">{{ ucfirst($sk->status) }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="flex-1 flex flex-col items-center justify-center p-8 text-center text-slate-400 text-xs">
                            <span>Belum ada catatan surat keluar.</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kolom 3: Agenda Terdekat -->
            <div class="bg-white rounded-xl flex flex-col overflow-hidden h-full"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div class="px-5 py-4 bg-[#f8faf9] border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#e8f4ee] text-[#157347] flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                                <rect x="3" y="5" width="18" height="16" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                                <path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800">Agenda Terdekat</h2>
                            <p class="text-[11px] text-slate-500">Jadwal kegiatan mendatang</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.agenda.index') }}" class="text-xs text-[#157347] font-bold hover:underline">
                        Semua &rarr;
                    </a>
                </div>
                <div class="divide-y divide-slate-100 flex-1 flex flex-col">
                    @forelse ($agendasTerdekat as $ag)
                        <a href="{{ route('admin.agenda.show', $ag) }}" class="p-4 hover:bg-[#f8faf9] transition flex items-start justify-between text-xs gap-3 block group">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-800 group-hover:text-[#157347] transition truncate text-xs sm:text-sm">{{ $ag->judul }}</p>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">{{ $ag->mulai->format('d-m-Y H:i') }} WIB</p>
                                <p class="text-[11px] sm:text-xs text-slate-400 truncate mt-0.5">Lokasi: {{ $ag->lokasi }}</p>
                            </div>
                            <div class="shrink-0">
                                <span class="px-2.5 py-0.5 bg-[#e8f4ee] text-[#157347] font-bold rounded-full text-[11px]">
                                    {{ ucfirst($ag->status) }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="flex-1 flex flex-col items-center justify-center p-8 text-center text-slate-400 text-xs">
                            <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <span>Belum ada agenda mendatang.</span>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.Chart === 'undefined') return;

            const ctxSurat = document.getElementById('chartSurat');
            if (ctxSurat) {
                new window.Chart(ctxSurat, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($chartBulanLabels) !!},
                        datasets: [
                            {
                                label: 'Surat Masuk',
                                data: {!! json_encode($chartSuratMasukData) !!},
                                borderColor: '#157347',
                                backgroundColor: 'rgba(21, 115, 71, 0.14)',
                                fill: true,
                                tension: 0.38,
                                borderWidth: 2.5,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#157347',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2
                            },
                            {
                                label: 'Surat Keluar',
                                data: {!! json_encode($chartSuratKeluarData) !!},
                                borderColor: '#f59e0b',
                                backgroundColor: 'rgba(245, 158, 11, 0.12)',
                                fill: true,
                                tension: 0.38,
                                borderWidth: 2.5,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#f59e0b',
                                pointBorderColor: '#ffffff',
                                pointBorderWidth: 2
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f5132',
                                titleFont: { size: 12, weight: 'bold' },
                                bodyFont: { size: 12 },
                                padding: 10,
                                cornerRadius: 8
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { size: 12 } },
                                grid: { color: 'rgba(226, 232, 240, 0.7)' }
                            },
                            x: {
                                ticks: { font: { size: 12 } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            const ctxSantri = document.getElementById('chartSantri');
            if (ctxSantri) {
                new window.Chart(ctxSantri, {
                    type: 'doughnut',
                    data: {
                        labels: ['Aktif', 'Lulus', 'Mutasi', 'Keluar'],
                        datasets: [{
                            data: [
                                {{ $santriStatusData['aktif'] }},
                                {{ $santriStatusData['lulus'] }},
                                {{ $santriStatusData['mutasi'] }},
                                {{ $santriStatusData['keluar'] }}
                            ],
                            backgroundColor: ['#157347', '#34d399', '#f59e0b', '#94a3b8'],
                            borderWidth: 3,
                            borderColor: '#ffffff',
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '72%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { size: 12, weight: 'bold' },
                                bodyFont: { size: 12 },
                                padding: 10,
                                cornerRadius: 8
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>
