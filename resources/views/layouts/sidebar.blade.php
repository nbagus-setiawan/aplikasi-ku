@php
    $badgeSuratMasukBaru = \App\Models\SuratMasuk::where('status_disposisi', 'baru')->count();
    $badgeAgendaMendatang = \App\Models\Agenda::whereDate('mulai', '>=', now()->toDateString())
        ->whereDate('mulai', '<=', now()->addDays(2)->toDateString())
        ->where('status', 'terjadwal')
        ->count();
    $badgeUksAktif = \App\Models\SuratUks::where('status', 'terjual')->count();

    $isPersuratan = request()->routeIs('admin.surat-masuk.*', 'admin.surat-keluar.*', 'admin.surat-uks.*');
    $isKesantrian = request()->routeIs('admin.santri.*', 'admin.pengurus.*');
    $isKegiatan = request()->routeIs('admin.agenda.*', 'admin.arsip.*');
    $isPublikasi = request()->routeIs('admin.halaman.*', 'admin.pengumuman.*');

    $defaultGroup = $isPersuratan
        ? 'persuratan'
        : ($isKesantrian
            ? 'kesantrian'
            : ($isKegiatan
                ? 'kegiatan'
                : ($isPublikasi ? 'publikasi' : '')));
@endphp

<aside
    id="sidebar"
    x-data="{
        openGroup: '{{ $defaultGroup }}',
        toggleGroup(name) {
            if (sidebarCollapsed) {
                this.openGroup = name;
                toggleSidebarCollapse();
                return;
            }
            this.openGroup = this.openGroup === name ? '' : name;
        }
    }"
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:w-[72px]': sidebarCollapsed,
        'lg:w-60': !sidebarCollapsed
    }"
    @keydown.window.escape="sidebarOpen = false"
    class="fixed inset-y-0 left-0 z-50 w-64 max-w-[85vw] -translate-x-full lg:translate-x-0 bg-white text-slate-800 transition-all duration-200 ease-in-out lg:sticky lg:top-14 lg:h-[calc(100vh-3.5rem)] flex flex-col justify-between overflow-hidden flex-shrink-0"
    style="box-shadow: 2px 0 18px rgba(15, 23, 42, 0.04);"
>
    <!-- Header Sidebar (Sekretariat Putra + Collapse) -->
    <div class="px-5 pt-4 pb-3 flex items-center justify-between flex-shrink-0">
        <span x-show="!sidebarCollapsed" class="text-[13px] font-semibold text-slate-800 truncate">
            Sekretariat Putra
        </span>
        <button @click="toggleSidebarCollapse()"
                class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-600 hover:text-[#157347] hover:bg-emerald-50 transition-colors focus:outline-none"
                :class="sidebarCollapsed ? 'mx-auto' : ''"
                title="Lipat / Perluas Menu">
            <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5M18 17l-5-5 5-5" />
            </svg>
        </button>
        <button @click="sidebarOpen = false"
                class="lg:hidden p-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors focus:outline-none"
                title="Tutup Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Menu Navigasi Putih Bersih dengan Teks & Ikon Tajam -->
    <nav class="flex-1 py-1 space-y-0.5 text-[13px] overflow-y-auto custom-scrollbar min-h-0 select-none">

        <!-- Dashboard -->
        <a href="{{ route('dashboard') }}"
           title="Dashboard"
           class="flex items-center gap-3.5 px-5 py-2.5 transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#e8f4ee] text-[#157347] font-semibold border-l-[3px] border-[#157347] pl-[17px]' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium' }}">
            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#157347]' : 'text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1v-9.5z" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>

        <!-- Grup 1: Persuratan -->
        <div :class="openGroup === 'persuratan' ? 'bg-[#e8f4ee] border-l-[3px] border-[#157347] my-1 py-1' : ''">
            <button type="button"
                    @click="toggleGroup('persuratan')"
                    title="Persuratan"
                    class="w-full flex items-center justify-between py-2.5 transition-colors focus:outline-none"
                    :class="openGroup === 'persuratan' ? 'px-[17px] pr-5 text-[#157347] font-semibold' : 'px-5 text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium'">
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-[18px] h-[18px] shrink-0" :class="openGroup === 'persuratan' ? 'text-[#157347]' : 'text-slate-600'" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Persuratan</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform duration-150 shrink-0" :class="openGroup === 'persuratan' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'persuratan' && !sidebarCollapsed" x-cloak class="space-y-0.5 pb-1">
                <a href="{{ route('admin.surat-masuk.index') }}"
                   class="flex items-center justify-between pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-masuk.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    <span class="truncate">Surat Masuk</span>
                    @if ($badgeSuratMasukBaru > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#d1fae5] text-[#14532d] tabular-nums">{{ $badgeSuratMasukBaru }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.surat-keluar.index') }}"
                   class="flex items-center justify-between pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-keluar.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    <span class="truncate">Surat Keluar</span>
                </a>
                <a href="{{ route('admin.surat-uks.index') }}"
                   class="flex items-center justify-between pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-uks.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    <span class="truncate">Surat Izin UKS</span>
                    <span id="sidebar-badge-surat-uks"
                          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#d1fae5] text-[#14532d] tabular-nums {{ $badgeUksAktif > 0 ? '' : 'hidden' }}"
                          style="{{ $badgeUksAktif > 0 ? '' : 'display: none;' }}"
                          title="{{ $badgeUksAktif }} santri sedang izin">
                        {{ $badgeUksAktif }}
                    </span>
                </a>
            </div>
        </div>

        <!-- Grup 2: Kesantrian -->
        <div :class="openGroup === 'kesantrian' ? 'bg-[#e8f4ee] border-l-[3px] border-[#157347] my-1 py-1' : ''">
            <button type="button"
                    @click="toggleGroup('kesantrian')"
                    title="Kesantrian"
                    class="w-full flex items-center justify-between py-2.5 transition-colors focus:outline-none"
                    :class="openGroup === 'kesantrian' ? 'px-[17px] pr-5 text-[#157347] font-semibold' : 'px-5 text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium'">
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-[18px] h-[18px] shrink-0" :class="openGroup === 'kesantrian' ? 'text-[#157347]' : 'text-slate-600'" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Kesantrian</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform duration-150 shrink-0" :class="openGroup === 'kesantrian' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'kesantrian' && !sidebarCollapsed" x-cloak class="space-y-0.5 pb-1">
                <a href="{{ route('admin.santri.index') }}"
                   class="block pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.santri.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    Data Santri
                </a>
                <a href="{{ route('admin.pengurus.index') }}"
                   class="block pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.pengurus.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    Data Pengurus
                </a>
            </div>
        </div>

        <!-- Grup 3: Agenda & Arsip -->
        <div :class="openGroup === 'kegiatan' ? 'bg-[#e8f4ee] border-l-[3px] border-[#157347] my-1 py-1' : ''">
            <button type="button"
                    @click="toggleGroup('kegiatan')"
                    title="Agenda & Arsip"
                    class="w-full flex items-center justify-between py-2.5 transition-colors focus:outline-none"
                    :class="openGroup === 'kegiatan' ? 'px-[17px] pr-5 text-[#157347] font-semibold' : 'px-5 text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium'">
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-[18px] h-[18px] shrink-0" :class="openGroup === 'kegiatan' ? 'text-[#157347]' : 'text-slate-600'" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Agenda &amp; Arsip</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform duration-150 shrink-0" :class="openGroup === 'kegiatan' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'kegiatan' && !sidebarCollapsed" x-cloak class="space-y-0.5 pb-1">
                <a href="{{ route('admin.agenda.index') }}"
                   class="flex items-center justify-between pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.agenda.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    <span class="truncate">Agenda Kegiatan</span>
                    @if ($badgeAgendaMendatang > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#d1fae5] text-[#14532d] tabular-nums">{{ $badgeAgendaMendatang }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.arsip.index') }}"
                   class="block pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.arsip.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    Arsip Dokumen
                </a>
            </div>
        </div>

        <!-- Absensi Korlap -->
        <a href="{{ route('admin.absensi-sholat.index') }}"
           title="Absensi Korlap"
           class="flex items-center gap-3.5 px-5 py-2.5 transition-colors {{ request()->routeIs('admin.absensi-sholat.*') ? 'bg-[#e8f4ee] text-[#157347] font-semibold border-l-[3px] border-[#157347] pl-[17px]' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium' }}">
            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('admin.absensi-sholat.*') ? 'text-[#157347]' : 'text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Absensi Korlap</span>
        </a>

        <!-- Bendahara -->
        <a href="{{ route('admin.bendahara.index') }}"
           title="Bendahara"
           class="flex items-center gap-3.5 px-5 py-2.5 transition-colors {{ request()->routeIs('admin.bendahara.*') ? 'bg-[#e8f4ee] text-[#157347] font-semibold border-l-[3px] border-[#157347] pl-[17px]' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium' }}">
            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('admin.bendahara.*') ? 'text-[#157347]' : 'text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Bendahara</span>
        </a>

        <!-- Grup 4: Publikasi & Web -->
        <div :class="openGroup === 'publikasi' ? 'bg-[#e8f4ee] border-l-[3px] border-[#157347] my-1 py-1' : ''">
            <button type="button"
                    @click="toggleGroup('publikasi')"
                    title="Publikasi & Web"
                    class="w-full flex items-center justify-between py-2.5 transition-colors focus:outline-none"
                    :class="openGroup === 'publikasi' ? 'px-[17px] pr-5 text-[#157347] font-semibold' : 'px-5 text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium'">
                <div class="flex items-center gap-3.5 min-w-0">
                    <svg class="w-[18px] h-[18px] shrink-0" :class="openGroup === 'publikasi' ? 'text-[#157347]' : 'text-slate-600'" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Publikasi &amp; Web</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform duration-150 shrink-0" :class="openGroup === 'publikasi' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'publikasi' && !sidebarCollapsed" x-cloak class="space-y-0.5 pb-1">
                <a href="{{ route('admin.halaman.beranda') }}"
                   class="block pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.halaman.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    Editor Beranda
                </a>
                <a href="{{ route('admin.pengumuman.index') }}"
                   class="block pl-12 pr-5 py-1.5 text-[12.5px] transition-colors {{ request()->routeIs('admin.pengumuman.*') ? 'text-[#157347] font-semibold' : 'text-slate-700 hover:text-[#157347] font-medium' }}">
                    Warta Pengumuman
                </a>
            </div>
        </div>

        <!-- Rekap Laporan -->
        <a href="{{ route('admin.laporan.index') }}"
           title="Rekap Laporan"
           class="flex items-center gap-3.5 px-5 py-2.5 transition-colors {{ request()->routeIs('admin.laporan.*') ? 'bg-[#e8f4ee] text-[#157347] font-semibold border-l-[3px] border-[#157347] pl-[17px]' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium' }}">
            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('admin.laporan.*') ? 'text-[#157347]' : 'text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Rekap Laporan</span>
        </a>

        <!-- Pengaturan Sistem -->
        <a href="{{ route('admin.pengaturan.index') }}"
           title="Pengaturan Sistem"
           class="flex items-center gap-3.5 px-5 py-2.5 transition-colors {{ request()->routeIs('admin.pengaturan.*') ? 'bg-[#e8f4ee] text-[#157347] font-semibold border-l-[3px] border-[#157347] pl-[17px]' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-medium' }}">
            <svg class="w-[18px] h-[18px] shrink-0 {{ request()->routeIs('admin.pengaturan.*') ? 'text-[#157347]' : 'text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Pengaturan Sistem</span>
        </a>
    </nav>

    <!-- Footer Ringkas Sidebar -->
    <div x-show="!sidebarCollapsed" class="px-5 py-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
        <a href="{{ url('/') }}" target="_blank" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-[#157347] font-medium transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
            <span>Web Publik</span>
        </a>
        <span class="font-mono text-[10px] text-slate-500">v1.0</span>
    </div>
</aside>
