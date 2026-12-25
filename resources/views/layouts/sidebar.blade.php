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
        'lg:w-[74px]': sidebarCollapsed,
        'lg:w-64': !sidebarCollapsed
    }"
    @keydown.window.escape="sidebarOpen = false"
    class="fixed inset-y-0 left-0 z-50 w-64 max-w-[85vw] -translate-x-full lg:translate-x-0 bg-white text-slate-800 transition-all duration-200 ease-in-out lg:sticky lg:top-14 lg:h-[calc(100vh-3.5rem)] flex flex-col justify-between overflow-hidden flex-shrink-0 border-r border-slate-200/70"
    style="box-shadow: 4px 0 24px rgba(15, 23, 42, 0.05);"
>
    <!-- Header Sidebar Berwarna Selaras Header (Tidak Polos) -->
    <div class="px-4 py-3 flex items-center justify-between flex-shrink-0 border-b border-emerald-900/10"
         style="background: linear-gradient(135deg, #e7f4ec 0%, #f3faf6 100%);">
        <div x-show="!sidebarCollapsed" class="flex items-center gap-2 min-w-0">
            <span class="w-2 h-2 rounded-full bg-[#157347] shrink-0"></span>
            <span class="text-[13px] font-bold text-[#0f5132] truncate tracking-tight">
                Sekretariat Putra
            </span>
        </div>
        <button @click="toggleSidebarCollapse()"
                class="hidden lg:inline-flex p-1.5 rounded-lg bg-white/80 text-[#157347] hover:bg-[#157347] hover:text-white border border-emerald-200/70 shadow-2xs transition-colors focus:outline-none"
                :class="sidebarCollapsed ? 'mx-auto' : ''"
                title="Lipat / Perluas Menu">
            <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5M18 17l-5-5 5-5" />
            </svg>
        </button>
        <button @click="sidebarOpen = false"
                class="lg:hidden p-1.5 rounded-lg bg-white/80 text-slate-700 hover:bg-slate-200 transition-colors focus:outline-none"
                title="Tutup Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Menu Navigasi dengan Ikon Duotone Premium & Tebal -->
    <nav class="flex-1 py-2.5 space-y-1 text-[13px] overflow-y-auto custom-scrollbar min-h-0 select-none">

        <!-- Dashboard -->
        <a href="{{ route('dashboard') }}"
           title="Dashboard"
           class="group flex items-center gap-3 px-3.5 py-2 mx-2 rounded-xl transition-all duration-150 {{ request()->routeIs('dashboard') ? 'bg-[#e7f4ec] text-[#0f5132] font-bold shadow-2xs' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                    <path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1v-9.5z" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                </svg>
            </span>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>

        <!-- Grup 1: Persuratan -->
        <div class="mx-2 rounded-xl transition-colors" :class="openGroup === 'persuratan' ? 'bg-[#eef7f2] pb-1.5' : ''">
            <button type="button"
                    @click="toggleGroup('persuratan')"
                    title="Persuratan"
                    class="group w-full flex items-center justify-between px-3.5 py-2 rounded-xl transition-colors focus:outline-none"
                    :class="[
                        openGroup === 'persuratan' ? 'text-[#0f5132] font-bold' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold',
                        sidebarCollapsed ? 'justify-center px-2' : ''
                    ]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                          :class="openGroup === 'persuratan' ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]'">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="14" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                            <path d="M4 7l8 5.5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span x-show="!sidebarCollapsed" class="truncate">Persuratan</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-4 h-4 transition-transform duration-150 shrink-0" :class="openGroup === 'persuratan' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'persuratan' && !sidebarCollapsed" x-cloak class="space-y-0.5 mt-0.5">
                <a href="{{ route('admin.surat-masuk.index') }}"
                   class="flex items-center justify-between pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-masuk.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    <span class="truncate">Surat Masuk</span>
                    @if ($badgeSuratMasukBaru > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#157347] text-white tabular-nums">{{ $badgeSuratMasukBaru }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.surat-keluar.index') }}"
                   class="flex items-center justify-between pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-keluar.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    <span class="truncate">Surat Keluar</span>
                </a>
                <a href="{{ route('admin.surat-uks.index') }}"
                   class="flex items-center justify-between pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.surat-uks.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    <span class="truncate">Surat Izin UKS</span>
                    <span id="sidebar-badge-surat-uks"
                          class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#157347] text-white tabular-nums {{ $badgeUksAktif > 0 ? '' : 'hidden' }}"
                          style="{{ $badgeUksAktif > 0 ? '' : 'display: none;' }}"
                          title="{{ $badgeUksAktif }} santri sedang izin">
                        {{ $badgeUksAktif }}
                    </span>
                </a>
            </div>
        </div>

        <!-- Grup 2: Kesantrian -->
        <div class="mx-2 rounded-xl transition-colors" :class="openGroup === 'kesantrian' ? 'bg-[#eef7f2] pb-1.5' : ''">
            <button type="button"
                    @click="toggleGroup('kesantrian')"
                    title="Kesantrian"
                    class="group w-full flex items-center justify-between px-3.5 py-2 rounded-xl transition-colors focus:outline-none"
                    :class="[
                        openGroup === 'kesantrian' ? 'text-[#0f5132] font-bold' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold',
                        sidebarCollapsed ? 'justify-center px-2' : ''
                    ]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                          :class="openGroup === 'kesantrian' ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]'">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <circle cx="9.5" cy="8" r="3.5" fill="currentColor" fill-opacity="0.24" stroke="currentColor" stroke-width="2" />
                            <path d="M3.5 19c0-3 2.7-5 6-5s6 2 6 5" fill="currentColor" fill-opacity="0.18" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <circle cx="17" cy="9" r="2.5" stroke="currentColor" stroke-width="2" />
                            <path d="M17.5 14.5c2 .4 3.5 1.8 3.5 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span x-show="!sidebarCollapsed" class="truncate">Kesantrian</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-4 h-4 transition-transform duration-150 shrink-0" :class="openGroup === 'kesantrian' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'kesantrian' && !sidebarCollapsed" x-cloak class="space-y-0.5 mt-0.5">
                <a href="{{ route('admin.santri.index') }}"
                   class="block pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.santri.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    Data Santri
                </a>
                <a href="{{ route('admin.pengurus.index') }}"
                   class="block pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.pengurus.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    Data Pengurus
                </a>
            </div>
        </div>

        <!-- Grup 3: Agenda & Arsip -->
        <div class="mx-2 rounded-xl transition-colors" :class="openGroup === 'kegiatan' ? 'bg-[#eef7f2] pb-1.5' : ''">
            <button type="button"
                    @click="toggleGroup('kegiatan')"
                    title="Agenda & Arsip"
                    class="group w-full flex items-center justify-between px-3.5 py-2 rounded-xl transition-colors focus:outline-none"
                    :class="[
                        openGroup === 'kegiatan' ? 'text-[#0f5132] font-bold' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold',
                        sidebarCollapsed ? 'justify-center px-2' : ''
                    ]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                          :class="openGroup === 'kegiatan' ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]'">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="16" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                            <path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span x-show="!sidebarCollapsed" class="truncate">Agenda &amp; Arsip</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-4 h-4 transition-transform duration-150 shrink-0" :class="openGroup === 'kegiatan' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'kegiatan' && !sidebarCollapsed" x-cloak class="space-y-0.5 mt-0.5">
                <a href="{{ route('admin.agenda.index') }}"
                   class="flex items-center justify-between pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.agenda.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    <span class="truncate">Agenda Kegiatan</span>
                    @if ($badgeAgendaMendatang > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#157347] text-white tabular-nums">{{ $badgeAgendaMendatang }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.arsip.index') }}"
                   class="block pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.arsip.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    Arsip Dokumen
                </a>
            </div>
        </div>

        <!-- Absensi Korlap -->
        <a href="{{ route('admin.absensi-sholat.index') }}"
           title="Absensi Korlap"
           class="group flex items-center gap-3 px-3.5 py-2 mx-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.absensi-sholat.*') ? 'bg-[#e7f4ec] text-[#0f5132] font-bold shadow-2xs' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ request()->routeIs('admin.absensi-sholat.*') ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                    <rect x="4" y="4" width="16" height="17" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                    <path d="M9 12l2.2 2.2L15.5 10" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span x-show="!sidebarCollapsed" class="truncate">Absensi Korlap</span>
        </a>

        <!-- Bendahara -->
        <a href="{{ route('admin.bendahara.index') }}"
           title="Bendahara"
           class="group flex items-center gap-3 px-3.5 py-2 mx-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.bendahara.*') ? 'bg-[#e7f4ec] text-[#0f5132] font-bold shadow-2xs' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ request()->routeIs('admin.bendahara.*') ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                    <rect x="2.5" y="5.5" width="19" height="13" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                    <path d="M2.5 10.5h19M7 15h3" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </span>
            <span x-show="!sidebarCollapsed" class="truncate">Bendahara</span>
        </a>

        <!-- Grup 4: Publikasi & Web -->
        <div class="mx-2 rounded-xl transition-colors" :class="openGroup === 'publikasi' ? 'bg-[#eef7f2] pb-1.5' : ''">
            <button type="button"
                    @click="toggleGroup('publikasi')"
                    title="Publikasi & Web"
                    class="group w-full flex items-center justify-between px-3.5 py-2 rounded-xl transition-colors focus:outline-none"
                    :class="[
                        openGroup === 'publikasi' ? 'text-[#0f5132] font-bold' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold',
                        sidebarCollapsed ? 'justify-center px-2' : ''
                    ]">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                          :class="openGroup === 'publikasi' ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]'">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="16" rx="2.5" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" />
                            <path d="M7 9h10M7 13h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </span>
                    <span x-show="!sidebarCollapsed" class="truncate">Publikasi &amp; Web</span>
                </div>
                <svg x-show="!sidebarCollapsed" class="w-4 h-4 transition-transform duration-150 shrink-0" :class="openGroup === 'publikasi' ? 'rotate-180 text-[#157347]' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div x-show="openGroup === 'publikasi' && !sidebarCollapsed" x-cloak class="space-y-0.5 mt-0.5">
                <a href="{{ route('admin.halaman.beranda') }}"
                   class="block pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.halaman.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    Editor Beranda
                </a>
                <a href="{{ route('admin.pengumuman.index') }}"
                   class="block pl-14 pr-3.5 py-1.5 rounded-lg text-[12.5px] transition-colors {{ request()->routeIs('admin.pengumuman.*') ? 'text-[#0f5132] font-bold bg-white/70 mx-1.5' : 'text-slate-700 hover:text-[#157347] font-medium mx-1.5' }}">
                    Warta Pengumuman
                </a>
            </div>
        </div>

        <!-- Rekap Laporan -->
        <a href="{{ route('admin.laporan.index') }}"
           title="Rekap Laporan"
           class="group flex items-center gap-3 px-3.5 py-2 mx-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.laporan.*') ? 'bg-[#e7f4ec] text-[#0f5132] font-bold shadow-2xs' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ request()->routeIs('admin.laporan.*') ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                    <path d="M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z" fill="currentColor" fill-opacity="0.22" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                    <path d="M9 17v-3M12.5 17v-5M16 17v-2" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </span>
            <span x-show="!sidebarCollapsed" class="truncate">Rekap Laporan</span>
        </a>

        <!-- Pengaturan Sistem -->
        <a href="{{ route('admin.pengaturan.index') }}"
           title="Pengaturan Sistem"
           class="group flex items-center gap-3 px-3.5 py-2 mx-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.pengaturan.*') ? 'bg-[#e7f4ec] text-[#0f5132] font-bold shadow-2xs' : 'text-slate-800 hover:bg-slate-50 hover:text-[#157347] font-semibold' }}"
           :class="sidebarCollapsed ? 'justify-center px-2' : ''">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ request()->routeIs('admin.pengaturan.*') ? 'bg-[#157347] text-white shadow-xs' : 'bg-slate-100 text-slate-700 group-hover:bg-[#e7f4ec] group-hover:text-[#157347]' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="3" fill="currentColor" fill-opacity="0.28" stroke="currentColor" stroke-width="2" />
                    <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" stroke="currentColor" stroke-width="1.9" />
                </svg>
            </span>
            <span x-show="!sidebarCollapsed" class="truncate">Pengaturan Sistem</span>
        </a>
    </nav>

    <!-- Footer Ringkas Sidebar -->
    <div x-show="!sidebarCollapsed" class="px-4 py-3 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between text-[11px] text-slate-500">
        <a href="{{ url('/') }}" target="_blank" class="inline-flex items-center gap-1.5 text-slate-700 hover:text-[#157347] font-semibold transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
            <span>Web Publik</span>
        </a>
        <span class="font-mono text-[10px] font-semibold text-slate-500">v1.0</span>
    </div>
</aside>
