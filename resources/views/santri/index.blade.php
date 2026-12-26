<x-app-layout>
    @section('title', 'Data Santri')

    <div class="space-y-5 pb-10" x-data="{ modalImpor: false }">
        <!-- Header Judul & Tombol Aksi -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Kesantrian</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Data Santri</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Data Santri Pondok Pesantren</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kelola data induk santri, filter jenjang kelas/kamar asrama, cetak rekapitulasi, dan impor berkas.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.santri.export', request()->query()) }}"
                   class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 hover:border-[#157347]/40 shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh CSV</span>
                </a>

                <button type="button" @click="modalImpor = true"
                        class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-[#eef7f2] text-slate-700 hover:text-[#0f5132] text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 hover:border-[#157347]/40 shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4 text-[#157347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Impor Data</span>
                </button>

                <a href="{{ route('admin.santri.create') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Santri</span>
                </a>
            </div>
        </div>

        <!-- Laporan Hasil Impor (Jika Baru Selesai Impor) -->
        @if (session('import_result'))
            @php $res = session('import_result'); @endphp
            <div class="bg-white rounded-xl p-5 space-y-3"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#157347]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Laporan Hasil Impor File</span>
                    </h3>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 bg-[#eef7f2] text-[#0f5132] font-semibold rounded-full">
                            Sukses: {{ $res['sukses'] }}
                        </span>
                        <span class="px-2.5 py-1 bg-rose-50 text-rose-700 font-semibold rounded-full border border-rose-200">
                            Gagal: {{ $res['gagal'] }}
                        </span>
                    </div>
                </div>

                @if (!empty($res['gagal_list']))
                    <div>
                        <p class="text-xs font-semibold text-rose-700 mb-2">Daftar Baris yang Gagal Diproses:</p>
                        <div class="overflow-x-auto max-h-48 border border-rose-100 rounded-xl">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-rose-50 text-rose-900 font-semibold">
                                    <tr>
                                        <th class="py-2.5 px-3">Baris</th>
                                        <th class="py-2.5 px-3">NIS</th>
                                        <th class="py-2.5 px-3">Nama</th>
                                        <th class="py-2.5 px-3">Alasan Gagal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rose-100 text-slate-700">
                                    @foreach ($res['gagal_list'] as $gagal)
                                        <tr class="hover:bg-rose-50/50">
                                            <td class="py-2 px-3 font-mono font-bold">{{ $gagal['baris'] }}</td>
                                            <td class="py-2 px-3 font-mono">{{ $gagal['nis'] }}</td>
                                            <td class="py-2 px-3">{{ $gagal['nama'] }}</td>
                                            <td class="py-2 px-3 text-rose-600 font-medium">{{ $gagal['alasan'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Filter & Pencarian Santri (Live & Collapsible) -->
        <div x-data="liveFilter({
            hasActiveFilters: {{ request()->hasAny(['status', 'kelas', 'kamar']) ? 'true' : 'false' }},
            activeCount: {{ (request('status') ? 1 : 0) + (request('kelas') ? 1 : 0) + (request('kamar') ? 1 : 0) }}
        })" class="space-y-4">

            <div class="bg-white rounded-xl p-4 sm:p-5 space-y-4"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <form x-ref="filterForm" method="GET" action="{{ route('admin.santri.index') }}" @submit.prevent="applyLive()">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <div class="relative flex-1">
                            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari santri berdasarkan nama lengkap atau NIS..."
                                   @input="applyLive()"
                                   class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 pl-10 pr-10 py-2.5 transition">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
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
                         class="pt-3.5 mt-3.5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status Santri</label>
                            <select name="status" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 font-medium">
                                <option value="">Semua Status</option>
                                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="lulus" {{ request('status') == 'lulus' ? 'selected' : '' }}>Lulus</option>
                                <option value="keluar" {{ request('status') == 'keluar' ? 'selected' : '' }}>Keluar</option>
                                <option value="pindah" {{ request('status') == 'pindah' ? 'selected' : '' }}>Pindah</option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kelas</label>
                            <select name="kelas" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 font-medium">
                                <option value="">Semua Kelas</option>
                                @foreach ($listKelas as $k)
                                    <option value="{{ $k }}" {{ request('kelas') == $k ? 'selected' : '' }}>{{ $k }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kamar Asrama</label>
                            <select name="kamar" @change="applyLive()" class="w-full text-xs rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 font-medium">
                                <option value="">Semua Kamar</option>
                                @foreach ($listKamar as $km)
                                    <option value="{{ $km }}" {{ request('kamar') == $km ? 'selected' : '' }}>{{ $km }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Santri (Desktop) & Tampilan Kartu (Mobile) -->
            <div id="data-container" class="relative bg-white rounded-xl overflow-hidden"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div x-show="loading" x-cloak class="absolute inset-0 bg-white/60 z-10 backdrop-blur-[1px] flex items-center justify-center transition-opacity">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white shadow-md border border-slate-200 text-xs font-semibold text-[#0f5132]">
                        <svg class="animate-spin w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Menyaring data...</span>
                    </div>
                </div>

                <!-- 1. Tampilan Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-semibold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="py-3.5 px-5">Santri</th>
                                <th class="py-3.5 px-5">NIS</th>
                                <th class="py-3.5 px-5">Kelas &amp; Kamar</th>
                                <th class="py-3.5 px-5">Tahun Masuk</th>
                                <th class="py-3.5 px-5">Wali Santri</th>
                                <th class="py-3.5 px-5 text-center">Status</th>
                                <th class="py-3.5 px-5 text-center w-36">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($santris as $santri)
                                <tr class="hover:bg-[#eef7f2]/45 transition-colors">
                                    <td class="py-4 px-5">
                                        <div class="flex items-center gap-3">
                                            @if ($santri->foto && Storage::disk('public')->exists($santri->foto))
                                                <img src="{{ asset('storage/' . $santri->foto) }}" alt="{{ $santri->nama }}"
                                                     class="w-10 h-10 rounded-full object-cover border border-[#157347]/30 shadow-2xs shrink-0">
                                            @else
                                                <div class="w-10 h-10 rounded-full bg-[#eef7f2] text-[#0f5132] flex items-center justify-center font-bold text-sm shrink-0">
                                                    {{ strtoupper(substr($santri->nama, 0, 1)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <a href="{{ route('admin.santri.show', $santri->id) }}" class="font-bold text-slate-900 hover:text-[#157347] transition">
                                                    {{ $santri->nama }}
                                                </a>
                                                <span class="block text-xs text-slate-500 font-normal mt-0.5">
                                                    {{ $santri->tempat_lahir ? $santri->tempat_lahir . ', ' : '' }}{{ $santri->tanggal_lahir_formatted ?: '-' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-5 font-mono font-semibold text-slate-800 tabular-nums">{{ $santri->nis }}</td>
                                    <td class="py-4 px-5">
                                        <span class="block font-semibold text-slate-900">{{ $santri->kelas ?: '-' }}</span>
                                        <span class="block text-xs text-slate-500 font-normal">Kamar: {{ $santri->kamar ?: '-' }}</span>
                                    </td>
                                    <td class="py-4 px-5 font-semibold text-slate-800 tabular-nums">{{ $santri->tahun_masuk ?: '-' }}</td>
                                    <td class="py-4 px-5">
                                        <span class="block font-semibold text-slate-900">{{ $santri->nama_wali ?: '-' }}</span>
                                        <span class="block text-xs text-slate-500 font-normal">{{ $santri->hp_wali ?: '-' }}</span>
                                    </td>
                                    <td class="py-4 px-5 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $santri->status_badge }}">
                                            {{ ucfirst($santri->status) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('admin.santri.biodata', $santri->id) }}" target="_blank"
                                               class="p-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" title="Cetak Kartu Biodata">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                </svg>
                                            </a>

                                            <a href="{{ route('admin.santri.show', ['santri' => $santri->id, 'return_url' => request()->fullUrl()]) }}"
                                               class="p-2 text-[#157347] bg-[#eef7f2] hover:bg-[#d8eee2] rounded-lg transition" title="Lihat Detail">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>

                                            <a href="{{ route('admin.santri.edit', ['santri' => $santri->id, 'return_url' => request()->fullUrl()]) }}"
                                               class="p-2 text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg transition" title="Ubah Data">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </a>

                                            <form action="{{ route('admin.santri.destroy', $santri->id) }}" method="POST" class="inline"
                                                  data-konfirmasi="Apakah Anda yakin ingin menghapus data santri ini secara permanen?"
                                                  data-judul="Hapus Data Santri"
                                                  data-tombol="Ya, Hapus Data">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition" title="Hapus Santri">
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
                                    <td colspan="7" class="py-12 text-center text-slate-400 text-sm">
                                        Tidak ada data santri ditemukan. Silakan tambahkan santri baru atau lakukan impor berkas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- 2. Tampilan Mobile Cards -->
                <div class="block md:hidden divide-y divide-slate-100">
                    @forelse ($santris as $santri)
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    @if ($santri->foto && Storage::disk('public')->exists($santri->foto))
                                        <img src="{{ asset('storage/' . $santri->foto) }}" alt="{{ $santri->nama }}"
                                             class="w-11 h-11 rounded-full object-cover border border-[#157347]/30 shadow-2xs shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-full bg-[#eef7f2] text-[#0f5132] flex items-center justify-center font-bold text-sm shrink-0">
                                            {{ strtoupper(substr($santri->nama, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.santri.show', $santri->id) }}" class="font-bold text-slate-900 text-sm hover:text-[#157347]">
                                            {{ $santri->nama }}
                                        </a>
                                        <span class="block text-xs font-mono text-slate-500">NIS: {{ $santri->nis }}</span>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $santri->status_badge }}">
                                    {{ ucfirst($santri->status) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/80 p-3 rounded-xl text-slate-600">
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Kelas &amp; Kamar</span>
                                    <span class="font-semibold text-slate-800">{{ $santri->kelas ?: '-' }} / {{ $santri->kamar ?: '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Wali Santri</span>
                                    <span class="font-semibold text-slate-800 truncate block">{{ $santri->nama_wali ?: '-' }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-1.5 pt-1 flex-wrap">
                                <a href="{{ route('admin.santri.biodata', $santri->id) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg text-xs font-semibold transition" title="Cetak Biodata PDF">
                                    <span>PDF</span>
                                </a>
                                <a href="{{ route('admin.santri.show', ['santri' => $santri->id, 'return_url' => request()->fullUrl()]) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-[#157347] bg-[#eef7f2] hover:bg-[#d8eee2] rounded-lg text-xs font-semibold transition" title="Lihat Detail">
                                    <span>Detail</span>
                                </a>
                                <a href="{{ route('admin.santri.edit', ['santri' => $santri->id, 'return_url' => request()->fullUrl()]) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-amber-800 bg-amber-50 hover:bg-amber-100 rounded-lg text-xs font-semibold transition" title="Ubah Data">
                                    <span>Edit</span>
                                </a>
                                <form action="{{ route('admin.santri.destroy', $santri->id) }}" method="POST" class="inline"
                                      data-konfirmasi="Apakah Anda yakin ingin menghapus data santri ini secara permanen?"
                                      data-judul="Hapus Santri"
                                      data-tombol="Ya, Hapus Data">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg text-xs font-semibold transition" title="Hapus Santri">
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Tidak ada data santri ditemukan.
                        </div>
                    @endforelse
                </div>

                @if ($santris->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $santris->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Modal Impor Santri (CSV / Excel) -->
        <div x-show="modalImpor" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="modalImpor" @click="modalImpor = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="modalImpor" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl border border-slate-100 transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                            </span>
                            <span>Impor Data Santri</span>
                        </h3>
                        <button type="button" @click="modalImpor = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div class="p-3.5 bg-[#eef7f2] rounded-xl border border-[#157347]/15 text-xs text-[#0f5132] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <div>
                                <p class="font-bold">Gunakan Template Standar</p>
                                <p class="text-[11px] text-[#157347] mt-0.5">Kolom: NIS, nama, tempat lahir, tanggal lahir, alamat, nama wali, no. HP, kamar, kelas, tahun, status.</p>
                            </div>
                            <a href="{{ route('admin.santri.template') }}"
                               class="px-3 py-1.5 bg-[#157347] hover:bg-[#0f5132] text-white font-semibold text-[11px] rounded-lg shadow-xs whitespace-nowrap transition">
                                Unduh Template
                            </a>
                        </div>

                        <form action="{{ route('admin.santri.impor') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Pilih File CSV (.csv) <span class="text-rose-500">*</span></label>
                                <input type="file" name="file" accept=".csv,text/csv" required
                                       class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#eef7f2] file:text-[#0f5132] hover:file:bg-[#d8eee2] cursor-pointer border border-slate-200 rounded-xl bg-slate-50/70">
                                <p class="text-[11px] text-slate-400">Ukuran berkas maksimal 5 MB. Format CSV dengan pemisah koma (,).</p>
                            </div>

                            <div class="mt-5 pt-3 border-t border-slate-100 flex justify-end gap-2">
                                <button type="button" @click="modalImpor = false"
                                        class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl transition">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-4 py-2 text-xs font-semibold text-white bg-[#157347] hover:bg-[#0f5132] rounded-xl shadow-xs transition">
                                    Mulai Impor
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
