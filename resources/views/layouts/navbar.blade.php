<header class="h-14 text-white px-4 sm:px-6 flex items-center justify-between sticky top-0 z-40 shadow-md border-b border-emerald-950/15"
        style="background: linear-gradient(90deg, #0f5132 0%, #157347 50%, #198754 100%);">
    <div class="flex items-center gap-3 min-w-0 flex-1">
        <!-- Brand Wordmark + Toggle Sidebar -->
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 group">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Logo SAP"
                     class="w-7 h-7 object-contain shrink-0 drop-shadow-xs transition-transform duration-200 group-hover:scale-105">
                <span class="font-bold text-[18px] tracking-wider text-white">SAP</span>
            </a>

            <!-- Toggle mobile drawer -->
            <button
                @click="sidebarOpen = !sidebarOpen"
                class="lg:hidden p-1.5 rounded-lg text-white/90 hover:text-white hover:bg-white/15 focus:outline-none transition-colors"
                title="Buka Menu Navigasi"
                aria-label="Buka Navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <!-- Toggle desktop collapse -->
            <button
                @click="toggleSidebarCollapse()"
                class="hidden lg:inline-flex p-1.5 rounded-lg text-white/90 hover:text-white hover:bg-white/15 focus:outline-none transition-colors"
                title="Lipat / Perluas Sidebar"
                aria-label="Toggle Sidebar"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <!-- Pencarian Cepat Modul -->
        <div class="hidden md:block relative flex-1 max-w-sm ml-2"
             x-data="{
                 q: '',
                 searchOpen: false,
                 items: [
                     { label: 'Dashboard', sub: 'Ringkasan panel sekretariat', url: '{{ route('dashboard') }}' },
                     { label: 'Data Santri', sub: 'Daftar & biodata santri', url: '{{ route('admin.santri.index') }}' },
                     { label: 'Data Pengurus', sub: 'Struktur & data pengurus', url: '{{ route('admin.pengurus.index') }}' },
                     { label: 'Daftar Ulang', sub: 'Antrean daftar ulang & update santri', url: '{{ route('admin.daftar-ulang.index') }}' },
                     @if(auth()->user()?->isAdminSuper())
                     { label: 'PSB Online', sub: 'Periode, verifikasi & calon santri baru', url: '{{ route('admin.psb.index') }}' },
                     @endif
                     { label: 'Surat Masuk', sub: 'Agenda & disposisi surat masuk', url: '{{ route('admin.surat-masuk.index') }}' },
                     { label: 'Surat Keluar', sub: 'Buat, cetak & TTD surat keluar', url: '{{ route('admin.surat-keluar.index') }}' },
                     { label: 'Surat Izin UKS', sub: 'Pencatatan izin santri UKS', url: '{{ route('admin.surat-uks.index') }}' },
                     { label: 'Agenda Kegiatan', sub: 'Jadwal & kalender pondok', url: '{{ route('admin.agenda.index') }}' },
                     { label: 'Arsip Dokumen', sub: 'Penyimpanan arsip digital', url: '{{ route('admin.arsip.index') }}' },
                     { label: 'Absensi Korlap', sub: 'Presensi sholat jamaah 5 waktu', url: '{{ route('admin.absensi-sholat.index') }}' },
                     { label: 'Bendahara & Kas', sub: 'Buku kas, laba rugi & neraca', url: '{{ route('admin.bendahara.index') }}' },
                     { label: 'Editor Beranda', sub: 'Kelola tampilan web publik', url: '{{ route('admin.halaman.beranda') }}' },
                     { label: 'Warta Pengumuman', sub: 'Kelola pengumuman publik', url: '{{ route('admin.pengumuman.index') }}' },
                     { label: 'Rekap Laporan', sub: 'Laporan periode PDF', url: '{{ route('admin.laporan.index') }}' },
                     { label: 'Pengaturan Sistem', sub: 'Identitas, kop & kode surat', url: '{{ route('admin.pengaturan.index') }}' }
                 ],
                 get filtered() {
                     const s = this.q.trim().toLowerCase();
                     if (!s) return this.items.slice(0, 6);
                     return this.items.filter(i => i.label.toLowerCase().includes(s) || i.sub.toLowerCase().includes(s)).slice(0, 8);
                 }
             }"
             @click.outside="searchOpen = false">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 transition-colors"
                 :class="searchOpen ? 'bg-white/20 ring-1 ring-white/25' : ''">
                <svg class="w-4 h-4 text-white/90 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    x-model="q"
                    @focus="searchOpen = true"
                    @keydown.escape="searchOpen = false"
                    @keydown.enter.prevent="if (filtered.length) window.location.href = filtered[0].url"
                    placeholder="Cari menu, santri, surat, atau agenda..."
                    class="w-full bg-transparent border-0 p-0 text-[12.5px] text-white placeholder-white/85 focus:ring-0 focus:outline-none"
                >
            </div>
            <div x-show="searchOpen" x-cloak
                 class="absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-xl border border-slate-100 py-1.5 z-50 overflow-hidden"
                 style="display: none;">
                <template x-for="item in filtered" :key="item.url">
                    <a :href="item.url" class="flex items-center justify-between px-3.5 py-2 hover:bg-emerald-50/70 transition-colors">
                        <div>
                            <p class="text-xs font-semibold text-slate-800" x-text="item.label"></p>
                            <p class="text-[11px] text-slate-500" x-text="item.sub"></p>
                        </div>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </template>
                <div x-show="filtered.length === 0" class="px-3.5 py-3 text-xs text-slate-500 text-center">
                    Menu tidak ditemukan
                </div>
            </div>
        </div>
    </div>

    <!-- Sisi Kanan Navbar -->
    <div class="flex items-center gap-3 sm:gap-4 shrink-0">
        <!-- Tautan ke Beranda Publik -->
        <a href="{{ url('/') }}" target="_blank"
           class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-white/15 rounded-lg transition-colors"
           title="Buka Website Publik">
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
            <span>Lihat Web</span>
        </a>

        <!-- LONCENG NOTIFIKASI AKTIVITAS PUBLIK (LIKE, KOMENTAR, SHARE) -->
        <div class="relative"
             x-data="{
                notifOpen: false,
                unreadCount: 0,
                notifikasis: [],
                loading: false,

                // Mode Seleksi / Pilih untuk Hapus
                selectMode: false,
                selectedIds: [],
                deleteLoading: false,

                // Modal Pop-Up Pratinjau Pesan
                previewOpen: false,
                activeNotif: null,

                async fetchNotif() {
                    if (document.hidden) return;
                    try {
                        const res = await fetch('{{ route('admin.notifikasi.index') }}');
                        const data = await res.json();
                        if (data.success) {
                            this.unreadCount = data.unread_count;
                            this.notifikasis = data.notifikasis;
                        }
                    } catch (e) {
                        console.error('Gagal mengambil notifikasi:', e);
                    }
                },

                async openPreview(item) {
                    this.activeNotif = item;
                    this.previewOpen = true;
                    this.notifOpen = false;

                    // Tandai dibaca via AJAX jika belum
                    if (!item.is_dibaca) {
                        try {
                            const res = await fetch(`/admin/notifikasi/${item.id}/baca`, {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            });
                            const data = await res.json();
                            if (data.success) {
                                item.is_dibaca = true;
                                this.unreadCount = data.unread_count;
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    }
                },

                async markAllRead() {
                    try {
                        const res = await fetch('{{ route('admin.notifikasi.baca-semua') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.unreadCount = 0;
                            this.notifikasis.forEach(n => n.is_dibaca = true);
                        }
                    } catch (e) {
                        console.error(e);
                    }
                },

                toggleSelect(id) {
                    const idx = this.selectedIds.indexOf(id);
                    if (idx > -1) {
                        this.selectedIds.splice(idx, 1);
                    } else {
                        this.selectedIds.push(id);
                    }
                },

                toggleSelectAll() {
                    if (this.selectedIds.length === this.notifikasis.length) {
                        this.selectedIds = [];
                    } else {
                        this.selectedIds = this.notifikasis.map(n => n.id);
                    }
                },

                deleteSingle(item, event) {
                    if (event) event.stopPropagation();
                    if (window.bukaKonfirmasi) {
                        window.bukaKonfirmasi({
                            judul: 'Hapus Notifikasi',
                            pesan: 'Apakah Anda yakin ingin menghapus notifikasi ini?',
                            tombolTeks: 'Ya, Hapus',
                            onConfirm: () => this.eksekusiDeleteSingle(item)
                        });
                    } else {
                        this.eksekusiDeleteSingle(item);
                    }
                },

                async eksekusiDeleteSingle(item) {
                    this.deleteLoading = true;
                    try {
                        const res = await fetch(`/admin/notifikasi/${item.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.notifikasis = this.notifikasis.filter(n => n.id !== item.id);
                            this.unreadCount = data.unread_count;
                            this.selectedIds = this.selectedIds.filter(id => id !== item.id);
                            if (this.previewOpen && this.activeNotif?.id === item.id) {
                                this.previewOpen = false;
                                this.activeNotif = null;
                            }
                        }
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.deleteLoading = false;
                    }
                },

                deleteBatch() {
                    if (this.selectedIds.length === 0) return;
                    if (window.bukaKonfirmasi) {
                        window.bukaKonfirmasi({
                            judul: 'Hapus Notifikasi Terpilih',
                            pesan: `Apakah Anda yakin ingin menghapus ${this.selectedIds.length} notifikasi yang dipilih?`,
                            tombolTeks: 'Ya, Hapus Semua',
                            onConfirm: () => this.eksekusiDeleteBatch()
                        });
                    } else {
                        this.eksekusiDeleteBatch();
                    }
                },

                async eksekusiDeleteBatch() {
                    this.deleteLoading = true;
                    try {
                        const res = await fetch('{{ route('admin.notifikasi.hapus-banyak') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ ids: this.selectedIds })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.notifikasis = this.notifikasis.filter(n => !this.selectedIds.includes(n.id));
                            this.unreadCount = data.unread_count;
                            this.selectedIds = [];
                            this.selectMode = false;
                        }
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.deleteLoading = false;
                    }
                },

                deleteAll() {
                    if (this.notifikasis.length === 0) return;
                    if (window.bukaKonfirmasi) {
                        window.bukaKonfirmasi({
                            judul: 'Hapus Seluruh Notifikasi',
                            pesan: 'Apakah Anda yakin ingin menghapus seluruh riwayat notifikasi?',
                            tombolTeks: 'Ya, Kosongkan',
                            onConfirm: () => this.eksekusiDeleteAll()
                        });
                    } else {
                        this.eksekusiDeleteAll();
                    }
                },

                async eksekusiDeleteAll() {
                    this.deleteLoading = true;
                    try {
                        const res = await fetch('{{ route('admin.notifikasi.hapus-semua') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.notifikasis = [];
                            this.unreadCount = 0;
                            this.selectedIds = [];
                            this.selectMode = false;
                        }
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.deleteLoading = false;
                    }
                },

                init() {
                    this.fetchNotif();
                    // Polling data notifikasi setiap 25 detik
                    setInterval(() => this.fetchNotif(), 25000);
                }
             }"
             @click.outside="notifOpen = false">

            <!-- Tombol Lonceng dengan Badge Angka -->
            <button
                @click="notifOpen = !notifOpen"
                class="relative p-2 rounded-lg text-white/90 hover:text-white hover:bg-white/10 transition focus:outline-none"
                title="Notifikasi Aktivitas">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>

                <!-- Badge Angka Saja -->
                <span
                    x-show="unreadCount > 0"
                    x-cloak
                    class="absolute top-0.5 right-0.5 flex items-center justify-center min-w-[16px] h-[16px] px-1 text-[9.5px] font-extrabold text-emerald-950 bg-amber-300 rounded-full shadow-xs"
                    x-text="unreadCount > 99 ? '99+' : unreadCount">
                </span>
            </button>

            <!-- Dropdown Ringkasan Notifikasi -->
            <div
                x-show="notifOpen"
                x-cloak
                class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50 overflow-hidden"
                style="display: none;">

                <!-- Header Dropdown -->
                <div class="px-4 py-2.5 border-b border-gray-100 flex items-center justify-between gap-2 bg-gray-50/60">
                    <!-- Tampilan Mode Normal -->
                    <template x-if="!selectMode">
                        <div class="flex items-center justify-between w-full">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-gray-900">Notifikasi Publik</span>
                                <template x-if="unreadCount > 0">
                                    <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-rose-100 text-rose-700"
                                          x-text="unreadCount + ' Baru'"></span>
                                </template>
                            </div>
                            <div class="flex items-center gap-2">
                                <template x-if="unreadCount > 0">
                                    <button
                                        @click="markAllRead()"
                                        class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-900 hover:underline">
                                        Tandai Dibaca
                                    </button>
                                </template>
                                <template x-if="notifikasis.length > 0">
                                    <button
                                        type="button"
                                        @click="selectMode = true; selectedIds = []"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200 transition shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <span>Pilih</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Tampilan Mode Seleksi / Pilih Hapus -->
                    <template x-if="selectMode">
                        <div class="flex items-center justify-between w-full">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                                <input
                                    type="checkbox"
                                    :checked="selectedIds.length === notifikasis.length && notifikasis.length > 0"
                                    @change="toggleSelectAll()"
                                    class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-gray-300">
                                <span>Pilih Semua (<span x-text="selectedIds.length"></span>)</span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="deleteBatch()"
                                    :disabled="selectedIds.length === 0 || deleteLoading"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-40 transition shadow-2xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span x-text="'Hapus (' + selectedIds.length + ')'"></span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectMode = false; selectedIds = []"
                                    class="px-2 py-1 rounded-lg text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition">
                                    Batal
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- List Notifikasi -->
                <div class="max-h-80 overflow-y-auto divide-y divide-gray-50">
                    <template x-if="notifikasis.length === 0">
                        <div class="p-6 text-center text-xs text-gray-400">
                            <svg class="w-8 h-8 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>
                            Belum ada notifikasi aktivitas publik saat ini.
                        </div>
                    </template>

                    <template x-for="item in notifikasis" :key="item.id">
                        <div
                            @click="selectMode ? toggleSelect(item.id) : openPreview(item)"
                            class="p-3 hover:bg-gray-50 transition cursor-pointer flex items-start gap-2.5 relative group"
                            :class="{
                                'bg-emerald-50/40': !item.is_dibaca && !selectedIds.includes(item.id),
                                'bg-rose-50/60 ring-1 ring-inset ring-rose-200': selectMode && selectedIds.includes(item.id)
                            }">

                            <!-- Checkbox Seleksi -->
                            <template x-if="selectMode">
                                <div class="shrink-0 pt-1.5" @click.stop="toggleSelect(item.id)">
                                    <input
                                        type="checkbox"
                                        :value="item.id"
                                        :checked="selectedIds.includes(item.id)"
                                        class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-gray-300 pointer-events-none">
                                </div>
                            </template>

                            <!-- Ikon Tipe -->
                            <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-sm shadow-xs mt-0.5"
                                 :class="{
                                    'bg-rose-100 text-rose-600': item.tipe === 'like',
                                    'bg-emerald-100 text-emerald-800': item.tipe === 'komentar',
                                    'bg-blue-100 text-blue-700': item.tipe === 'share',
                                    'bg-gray-100 text-gray-700': !['like', 'komentar', 'share'].includes(item.tipe)
                                 }">
                                <template x-if="item.tipe === 'like'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </template>
                                <template x-if="item.tipe === 'komentar'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                </template>
                                <template x-if="item.tipe === 'share'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                                </template>
                                <template x-if="!['like', 'komentar', 'share'].includes(item.tipe)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                </template>
                            </div>

                            <!-- Konten Ringkas -->
                            <div class="flex-1 min-w-0 pr-1">
                                <div class="flex items-center justify-between gap-1 mb-0.5">
                                    <h4 class="text-xs font-bold text-gray-900 truncate" x-text="item.judul"></h4>
                                </div>
                                <p class="text-xs text-gray-600 line-clamp-2 leading-relaxed" x-text="item.pesan_singkat"></p>
                                <div class="flex items-center justify-between mt-1.5">
                                    <span class="text-[10px] text-gray-400" x-text="item.waktu"></span>
                                    <template x-if="!selectMode">
                                        <span class="text-[10px] text-emerald-700 font-semibold group-hover:underline">Buka →</span>
                                    </template>
                                </div>
                            </div>

                            <!-- Indikator Belum Dibaca & Tombol Hapus Satuan Cepat -->
                            <template x-if="!selectMode">
                                <div class="shrink-0 flex items-center gap-1 pt-0.5">
                                    <template x-if="!item.is_dibaca">
                                        <span class="w-2 h-2 rounded-full bg-rose-600 block"></span>
                                    </template>
                                    <button
                                        type="button"
                                        @click="deleteSingle(item, $event)"
                                        title="Hapus notifikasi ini"
                                        class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition opacity-80 sm:opacity-0 group-hover:opacity-100">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Footer Dropdown Ringkasan -->
                <template x-if="notifikasis.length > 0 && !selectMode">
                    <div class="px-4 py-2 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between text-[11px]">
                        <span class="text-gray-500">Total: <b x-text="notifikasis.length"></b> notifikasi</span>
                        <button
                            type="button"
                            @click="deleteAll()"
                            class="text-rose-600 hover:text-rose-800 font-semibold hover:underline">
                            Bersihkan Semua
                        </button>
                    </div>
                </template>
            </div>

            <!-- MODAL POP-UP PRATINJAU PESAN LENGKAP -->
            <div x-show="previewOpen"
                 x-cloak
                 class="fixed inset-0 z-50 overflow-y-auto"
                 role="dialog"
                 aria-modal="true"
                 style="display: none;">
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
                     @click="previewOpen = false"></div>

                <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                    <div class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 p-6 sm:p-7 space-y-4"
                         @click.stop>

                        <!-- Header Modal Pratinjau -->
                        <div class="flex items-start justify-between border-b border-gray-100 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl flex items-center justify-center text-lg shadow-xs shrink-0"
                                     :class="{
                                        'bg-rose-100 text-rose-600': activeNotif?.tipe === 'like',
                                        'bg-emerald-100 text-emerald-800': activeNotif?.tipe === 'komentar',
                                        'bg-blue-100 text-blue-700': activeNotif?.tipe === 'share',
                                        'bg-gray-100 text-gray-700': !['like', 'komentar', 'share'].includes(activeNotif?.tipe)
                                     }">
                                    <template x-if="activeNotif?.tipe === 'like'">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                    </template>
                                    <template x-if="activeNotif?.tipe === 'komentar'">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    </template>
                                    <template x-if="activeNotif?.tipe === 'share'">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                                    </template>
                                    <template x-if="!['like', 'komentar', 'share'].includes(activeNotif?.tipe)">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    </template>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md"
                                          :class="{
                                            'bg-rose-100 text-rose-700': activeNotif?.tipe === 'like',
                                            'bg-emerald-100 text-emerald-800': activeNotif?.tipe === 'komentar',
                                            'bg-blue-100 text-blue-700': activeNotif?.tipe === 'share',
                                            'bg-gray-100 text-gray-700': !['like', 'komentar', 'share'].includes(activeNotif?.tipe)
                                          }"
                                          x-text="activeNotif?.tipe === 'like' ? 'Suka Baru' : (activeNotif?.tipe === 'komentar' ? 'Komentar Publik' : (activeNotif?.tipe === 'share' ? 'Berita Dibagikan' : 'Notifikasi'))">
                                    </span>
                                    <h3 class="text-base font-extrabold text-gray-900 mt-1 leading-snug" x-text="activeNotif?.judul"></h3>
                                </div>
                            </div>

                            <button @click="previewOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>

                        <!-- Metadata Pengirim & Waktu -->
                        <div class="grid grid-cols-2 gap-3 p-3 bg-gray-50 rounded-2xl text-xs border border-gray-100">
                            <div>
                                <span class="text-gray-400 block text-[10px] font-semibold uppercase">Pengirim / User</span>
                                <span class="font-bold text-gray-800" x-text="activeNotif?.data_tambahan?.pengirim || activeNotif?.data_tambahan?.nama || 'User Publik'"></span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[10px] font-semibold uppercase">Waktu Masuk</span>
                                <span class="font-semibold text-gray-700" x-text="activeNotif?.waktu_lengkap || activeNotif?.waktu"></span>
                            </div>
                        </div>

                        <!-- Terkait Pengumuman -->
                        <template x-if="activeNotif?.data_tambahan?.pengumuman_judul">
                            <div class="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-2xl text-xs space-y-1">
                                <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wide">Pengumuman / Berita Terkait</span>
                                <p class="font-bold text-emerald-950 text-xs sm:text-sm" x-text="activeNotif?.data_tambahan?.pengumuman_judul"></p>
                            </div>
                        </template>

                        <!-- Kotak Isi Lengkap Pesan -->
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-gray-700">Isi Pesan / Tanggapan Lengkap:</label>
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs sm:text-sm text-gray-800 leading-relaxed whitespace-pre-line shadow-xs font-normal"
                                 x-text="activeNotif?.pesan">
                            </div>
                        </div>

                        <!-- Footer Modal Pratinjau -->
                        <div class="flex items-center justify-between gap-2.5 pt-3 border-t border-gray-100 flex-wrap">
                            <button
                                type="button"
                                @click="deleteSingle(activeNotif)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus</span>
                            </button>

                            <div class="flex items-center gap-2 ml-auto">
                                <template x-if="activeNotif?.link">
                                    <a :href="activeNotif.link"
                                       target="_blank"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                        <span>Buka Halaman</span>
                                    </a>
                                </template>
                                <button
                                    type="button"
                                    @click="previewOpen = false"
                                    class="px-5 py-2 rounded-xl text-xs font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Profil & Logout Dropdown -->
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" class="flex items-center gap-2 text-[13px] text-white hover:bg-white/15 focus:outline-none py-1 px-2 rounded-lg transition-colors">
                <div class="w-7 h-7 rounded-full bg-amber-300 text-emerald-950 flex items-center justify-center font-extrabold text-xs shrink-0 shadow-2xs">
                    {{ strtoupper(substr(Auth::user()->name ?? 'S', 0, 1)) }}
                </div>
                <span class="hidden md:inline font-semibold text-white max-w-[150px] truncate">{{ Auth::user()->name ?? 'Sekretaris' }}</span>
                <svg class="w-3.5 h-3.5 text-white/90 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="open" x-cloak
                 class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1.5 z-50 text-slate-700">
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Profil Saya
                </a>
                <a href="{{ route('admin.pengaturan.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    </svg>
                    Pengaturan
                </a>
                <div class="border-t border-slate-100 my-1"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full text-left flex items-center gap-2 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- Tombol Aksi Cepat (+) -->
        <div class="relative" x-data="{ quickOpen: false }" @click.outside="quickOpen = false">
            <button @click="quickOpen = !quickOpen"
                    class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors focus:outline-none"
                    title="Buat Data Baru">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                </svg>
            </button>
            <div x-show="quickOpen" x-cloak
                 class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-slate-100 py-1.5 z-50 text-slate-700"
                 style="display: none;">
                <p class="px-3.5 py-1 text-[10.5px] font-semibold uppercase tracking-wider text-slate-400">Aksi Cepat</p>
                <a href="{{ route('admin.surat-keluar.create') }}" class="block px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">Buat Surat Keluar</a>
                <a href="{{ route('admin.surat-masuk.create') }}" class="block px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">Catat Surat Masuk</a>
                <a href="{{ route('admin.santri.create') }}" class="block px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">Tambah Data Santri</a>
                <a href="{{ route('admin.agenda.create') }}" class="block px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">Tambah Agenda Kegiatan</a>
                <a href="{{ route('admin.bendahara.index') }}" class="block px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700">Catat Kas Bendahara</a>
            </div>
        </div>
    </div>
</header>
