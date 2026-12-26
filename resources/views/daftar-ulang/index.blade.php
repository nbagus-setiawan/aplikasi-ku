<x-app-layout>
    @section('title', 'Daftar Ulang Santri')

    @php
        $publicUrl = route('publik.daftar-ulang');
        $waText = rawurlencode("Assalamu'alaikum Wr. Wb.\n\nSilakan mengisi Formulir Daftar Ulang Santri Pondok Pesantren Al Falah Putra melalui tautan berikut:\n{$publicUrl}\n\nTerima kasih.");
    @endphp

    <div class="max-w-7xl mx-auto space-y-6"
         x-data="{
            shareOpen: false,
            copied: false,
            publicUrl: @js($publicUrl),
            copyLink() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(this.publicUrl);
                } else {
                    const el = this.$refs.urlInput;
                    el.select();
                    document.execCommand('copy');
                }
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
            modalOpen: false,
            pengajuan: null,
            santriQuery: '',
            santriResults: [],
            loadingSantri: false,
            selectedSantri: null,
            submitting: false,
            openModal(item) {
                this.pengajuan = item;
                this.selectedSantri = null;
                this.santriQuery = item.nis ? item.nis : item.nama;
                this.modalOpen = true;
                this.fetchSantri();
            },
            async fetchSantri() {
                if (!this.pengajuan) return;
                this.loadingSantri = true;
                try {
                    const params = new URLSearchParams({
                        q: this.santriQuery || '',
                        nis: this.pengajuan.nis || ''
                    });
                    const res = await fetch(`{{ route('admin.daftar-ulang.cari-santri') }}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const json = await res.json();
                    this.santriResults = json.data || [];
                    if (!this.selectedSantri && this.santriResults.length > 0 && this.santriResults[0].cocok_nis) {
                        this.selectedSantri = this.santriResults[0];
                    }
                } catch (e) {
                    this.santriResults = [];
                } finally {
                    this.loadingSantri = false;
                }
            },
            compareRows() {
                if (!this.pengajuan || !this.selectedSantri) return [];
                const map = [
                    { key: 'nis', label: 'NIS', lama: this.selectedSantri.nis, baru: this.pengajuan.nis },
                    { key: 'nama', label: 'Nama Lengkap', lama: this.selectedSantri.nama, baru: this.pengajuan.nama },
                    { key: 'tempat_lahir', label: 'Tempat Lahir', lama: this.selectedSantri.tempat_lahir, baru: this.pengajuan.tempat_lahir },
                    { key: 'tanggal_lahir', label: 'Tanggal Lahir', lama: this.selectedSantri.tanggal_lahir_label, baru: this.pengajuan.tanggal_lahir_label, rawLama: this.selectedSantri.tanggal_lahir, rawBaru: this.pengajuan.tanggal_lahir },
                    { key: 'alamat', label: 'Alamat', lama: this.selectedSantri.alamat, baru: this.pengajuan.alamat },
                    { key: 'nama_wali', label: 'Nama Wali', lama: this.selectedSantri.nama_wali, baru: this.pengajuan.nama_wali },
                    { key: 'hp_wali', label: 'No. HP Wali', lama: this.selectedSantri.hp_wali, baru: this.pengajuan.hp_wali },
                    { key: 'kamar', label: 'Asrama', lama: this.selectedSantri.kamar, baru: this.pengajuan.kamar },
                    { key: 'kelas', label: 'Kelas', lama: this.selectedSantri.kelas, baru: this.pengajuan.kelas },
                    { key: 'tahun_masuk', label: 'Tahun Masuk', lama: this.selectedSantri.tahun_masuk, baru: this.pengajuan.tahun_masuk },
                ];
                return map.filter(r => r.baru !== null && r.baru !== undefined && String(r.baru).trim() !== '').map(r => {
                    const a = r.rawLama !== undefined ? (r.rawLama || '') : (r.lama || '');
                    const b = r.rawBaru !== undefined ? (r.rawBaru || '') : (r.baru || '');
                    return { ...r, berubah: String(a).trim() !== String(b).trim() };
                });
            }
         }">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-400 font-medium">
            <span>Kesantrian</span>
            <span>/</span>
            <span class="text-[#157347] font-semibold">Daftar Ulang</span>
        </nav>

        <!-- Header & Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Antrean Daftar Ulang Santri</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Bagikan tautan formulir ke santri/wali, verifikasi data masuk, lalu terapkan ke database santri.</p>
            </div>

            <!-- Tombol Bagikan Link + Popover -->
            <div class="relative self-start sm:self-auto" @click.outside="shareOpen = false">
                <button type="button" @click="shareOpen = !shareOpen"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                    </svg>
                    <span>Bagikan Link</span>
                </button>

                <div x-show="shareOpen" x-cloak
                     class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl border border-slate-200 p-4 z-30 space-y-3"
                     style="box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12); border-top: 3px solid #157347;">
                    <div>
                        <div class="text-xs font-bold text-slate-800">Tautan Formulir Daftar Ulang</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Bagikan link ini agar santri/wali dapat mengisi pembaruan biodata.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" x-ref="urlInput" readonly value="{{ $publicUrl }}"
                               class="flex-1 text-xs font-mono rounded-lg border-slate-200 bg-slate-50 text-slate-700 focus:border-[#157347] focus:ring-[#157347]">
                        <button type="button" @click="copyLink()"
                                class="px-3 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-lg transition shrink-0 cursor-pointer">
                            <span x-text="copied ? 'Tersalin' : 'Salin'"></span>
                        </button>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <a href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener noreferrer"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-[#157347] border border-emerald-200 font-semibold text-xs rounded-lg transition">
                            <span>Bagikan via WhatsApp</span>
                        </a>
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-lg transition">
                            <span>Buka Form</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3 Kartu Ringkasan -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-100 p-4 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu Verifikasi</div>
                    <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">{{ $totalMenunggu }}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Antrean Aktif</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-100 p-4 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Masuk Hari Ini</div>
                    <div class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">{{ $masukHariIni }}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-[#157347] border border-emerald-200">Hari Ini</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-100 p-4 flex items-center justify-between" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Link Formulir Publik</div>
                    <div class="flex items-center gap-2 mt-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#157347]"></span>
                        <span class="text-sm font-bold text-slate-800">Aktif &amp; Siap Diisi</span>
                    </div>
                </div>
                <button type="button" @click="copyLink()"
                        class="px-3 py-1.5 rounded-lg bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] font-semibold text-xs transition cursor-pointer">
                    <span x-text="copied ? 'Tersalin' : 'Salin URL'"></span>
                </button>
            </div>
        </div>

        <!-- Bar Pencarian -->
        <div class="bg-white rounded-xl border border-slate-100 p-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
            <form action="{{ route('admin.daftar-ulang.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari nama santri, NIS, nama wali, kelas, atau kamar..."
                           class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="px-4 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                        Cari
                    </button>
                    @if(request()->filled('q'))
                        <a href="{{ route('admin.daftar-ulang.index') }}"
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Antrean (Desktop) & Kartu Antrean (Mobile) -->
        <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            @if($daftarUlangs->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="w-12 h-12 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">Belum ada pengajuan daftar ulang yang menunggu verifikasi</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Bagikan tautan formulir daftar ulang ke santri atau wali santri. Setiap data yang dikirim akan tampil di sini untuk diperbarui ke database.</p>
                    <button type="button" @click="shareOpen = true"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-xl transition cursor-pointer">
                        <span>Bagikan Link Formulir</span>
                    </button>
                </div>
            @else
                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50/80 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Tanggal Kirim</th>
                                <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Santri</th>
                                <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">NIS</th>
                                <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Kelas &amp; Asrama</th>
                                <th class="px-4 py-3 text-left font-bold uppercase tracking-wider">Wali Santri</th>
                                <th class="px-4 py-3 text-right font-bold uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($daftarUlangs as $du)
                                @php
                                    $itemPayload = [
                                        'id' => $du->id,
                                        'nis' => $du->nis,
                                        'nama' => $du->nama,
                                        'tempat_lahir' => $du->tempat_lahir,
                                        'tanggal_lahir' => $du->tanggal_lahir ? $du->tanggal_lahir->format('Y-m-d') : null,
                                        'tanggal_lahir_label' => $du->tanggal_lahir ? $du->tanggal_lahir->format('d-m-Y') : null,
                                        'alamat' => $du->alamat,
                                        'nama_wali' => $du->nama_wali,
                                        'hp_wali' => $du->hp_wali,
                                        'kamar' => $du->kamar,
                                        'kelas' => $du->kelas,
                                        'tahun_masuk' => $du->tahun_masuk,
                                        'foto_url' => $du->foto ? asset('storage/' . $du->foto) : null,
                                        'terapkan_url' => route('admin.daftar-ulang.terapkan', $du),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 tabular-nums">
                                        <div class="font-semibold text-slate-800">{{ $du->created_at->format('d-m-Y') }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $du->created_at->format('H:i') }} WIB</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if($du->foto)
                                                <img src="{{ asset('storage/' . $du->foto) }}" alt="{{ $du->nama }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-[#eef7f2] text-[#157347] font-bold flex items-center justify-center shrink-0">
                                                    {{ mb_strtoupper(mb_substr($du->nama, 0, 1)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <div class="font-bold text-slate-800">{{ $du->nama }}</div>
                                                @if($du->tempat_lahir || $du->tanggal_lahir)
                                                    <div class="text-[11px] text-slate-500 tabular-nums">
                                                        {{ $du->tempat_lahir ?: '-' }}{{ $du->tanggal_lahir ? ', ' . $du->tanggal_lahir->format('d-m-Y') : '' }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($du->nis)
                                            <span class="font-mono font-semibold text-slate-800 tabular-nums">{{ $du->nis }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500">Tanpa NIS</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800">{{ $du->kelas ?: '-' }}</div>
                                        <div class="text-[11px] text-slate-500">Kamar: {{ $du->kamar ?: '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-slate-800">{{ $du->nama_wali ?: '-' }}</div>
                                        <div class="text-[11px] text-slate-500 tabular-nums">{{ $du->hp_wali ?: '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                        <button type="button"
                                                @click='openModal(@json($itemPayload))'
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold rounded-lg shadow-xs transition cursor-pointer">
                                            <span>Perbarui Data</span>
                                        </button>

                                        <form action="{{ route('admin.daftar-ulang.destroy', $du) }}" method="POST" class="inline"
                                              data-konfirmasi="Hapus pengajuan daftar ulang atas nama {{ $du->nama }} dari antrean?"
                                              data-judul="Hapus Pengajuan Daftar Ulang"
                                              data-tombol="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div class="md:hidden divide-y divide-slate-100">
                    @foreach($daftarUlangs as $du)
                        @php
                            $itemPayload = [
                                'id' => $du->id,
                                'nis' => $du->nis,
                                'nama' => $du->nama,
                                'tempat_lahir' => $du->tempat_lahir,
                                'tanggal_lahir' => $du->tanggal_lahir ? $du->tanggal_lahir->format('Y-m-d') : null,
                                'tanggal_lahir_label' => $du->tanggal_lahir ? $du->tanggal_lahir->format('d-m-Y') : null,
                                'alamat' => $du->alamat,
                                'nama_wali' => $du->nama_wali,
                                'hp_wali' => $du->hp_wali,
                                'kamar' => $du->kamar,
                                'kelas' => $du->kelas,
                                'tahun_masuk' => $du->tahun_masuk,
                                'foto_url' => $du->foto ? asset('storage/' . $du->foto) : null,
                                'terapkan_url' => route('admin.daftar-ulang.terapkan', $du),
                            ];
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    @if($du->foto)
                                        <img src="{{ asset('storage/' . $du->foto) }}" alt="{{ $du->nama }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#eef7f2] text-[#157347] font-bold flex items-center justify-center shrink-0">
                                            {{ mb_strtoupper(mb_substr($du->nama, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">{{ $du->nama }}</div>
                                        <div class="text-[11px] text-slate-500 tabular-nums">
                                            NIS: {{ $du->nis ?: 'Tanpa NIS' }} &bull; {{ $du->created_at->format('d-m-Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50/70 p-2.5 rounded-lg">
                                <div><span class="text-slate-400">Kelas:</span> <span class="font-semibold text-slate-700">{{ $du->kelas ?: '-' }}</span></div>
                                <div><span class="text-slate-400">Asrama:</span> <span class="font-semibold text-slate-700">{{ $du->kamar ?: '-' }}</span></div>
                                <div><span class="text-slate-400">Wali:</span> <span class="font-semibold text-slate-700">{{ $du->nama_wali ?: '-' }}</span></div>
                                <div><span class="text-slate-400">HP:</span> <span class="font-semibold text-slate-700 tabular-nums">{{ $du->hp_wali ?: '-' }}</span></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click='openModal(@json($itemPayload))'
                                        class="flex-1 py-2 bg-[#157347] hover:bg-[#115e3a] text-white font-semibold text-xs rounded-lg transition cursor-pointer">
                                    Perbarui Data
                                </button>
                                <form action="{{ route('admin.daftar-ulang.destroy', $du) }}" method="POST"
                                      data-konfirmasi="Hapus pengajuan daftar ulang atas nama {{ $du->nama }} dari antrean?"
                                      data-judul="Hapus Pengajuan Daftar Ulang"
                                      data-tombol="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs rounded-lg transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($daftarUlangs->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $daftarUlangs->links() }}
                    </div>
                @endif
            @endif
        </div>

        <!-- MODAL: PERBARUI DATA SANTRI -->
        <div x-show="modalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]"
             @keydown.escape.window="modalOpen = false">
            <div class="bg-white rounded-xl border border-slate-100 w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden"
                 style="box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); border-top: 3px solid #157347;"
                 @click.outside="modalOpen = false">

                <!-- Header Modal -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Perbarui Data Santri</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih data santri di database lalu periksa perbandingan sebelum menerapkan pembaruan.</p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body Modal -->
                <div class="p-6 overflow-y-auto space-y-5 flex-1">
                    <!-- Cari & Pilih Santri -->
                    <div class="space-y-2.5">
                        <label class="block text-xs font-bold text-slate-700">1. Pilih Data Santri di Database</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="santriQuery" @input.debounce.300ms="fetchSantri()"
                                   placeholder="Ketik nama santri atau NIS untuk mencari..."
                                   class="flex-1 text-xs rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            <button type="button" @click="fetchSantri()"
                                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition shrink-0 whitespace-nowrap cursor-pointer">
                                Cari
                            </button>
                        </div>

                        <div x-show="loadingSantri" class="text-xs text-[#157347] font-medium py-2">Mencari data santri...</div>

                        <div x-show="!loadingSantri" class="max-h-40 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100">
                            <template x-for="s in santriResults" :key="s.id">
                                <button type="button" @click="selectedSantri = s"
                                        :class="selectedSantri && selectedSantri.id === s.id ? 'bg-[#eef7f2] ring-1 ring-inset ring-[#157347]' : 'bg-white hover:bg-slate-50'"
                                        class="w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-3 transition cursor-pointer">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 truncate" x-text="s.nama"></div>
                                        <div class="text-[11px] text-slate-500 tabular-nums">
                                            NIS: <span class="font-mono" x-text="s.nis || '-'"></span>
                                            &bull; Kelas: <span x-text="s.kelas || '-'"></span>
                                            &bull; Asrama: <span x-text="s.kamar || '-'"></span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span x-show="s.cocok_nis" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#eef7f2] text-[#0f5132] border border-emerald-200">Cocok NIS</span>
                                        <span x-show="selectedSantri && selectedSantri.id === s.id" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#157347] text-white">Dipilih</span>
                                    </div>
                                </button>
                            </template>
                            <div x-show="santriResults.length === 0" class="px-4 py-4 text-center text-xs text-slate-400">
                                Data santri tidak ditemukan. Coba ketik nama lain.
                            </div>
                        </div>
                    </div>

                    <!-- Perbandingan Data Lama vs Data Baru -->
                    <div x-show="selectedSantri" class="space-y-2.5">
                        <label class="block text-xs font-bold text-slate-700">2. Perbandingan Data Lama vs Data Baru</label>
                        <div class="border border-slate-200 rounded-xl overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-3.5 py-2.5 text-left font-bold whitespace-nowrap w-32">Kolom Data</th>
                                        <th class="px-3.5 py-2.5 text-left font-bold">Data Lama (Database)</th>
                                        <th class="px-3.5 py-2.5 text-left font-bold">Data Baru (Pengajuan)</th>
                                        <th class="px-3.5 py-2.5 text-right font-bold whitespace-nowrap w-20">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="row in compareRows()" :key="row.key">
                                        <tr :class="row.berubah ? 'bg-[#eef7f2]/70' : ''">
                                            <td class="px-3.5 py-2.5 font-semibold text-slate-700 whitespace-nowrap align-top" x-text="row.label"></td>
                                            <td class="px-3.5 py-2.5 text-slate-500 align-top" x-text="row.lama || '-'"></td>
                                            <td class="px-3.5 py-2.5 font-semibold align-top" :class="row.berubah ? 'text-[#0f5132]' : 'text-slate-700'" x-text="row.baru"></td>
                                            <td class="px-3.5 py-2.5 text-right whitespace-nowrap align-top">
                                                <span x-show="row.berubah" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-[#0f5132]">Berubah</span>
                                                <span x-show="!row.berubah" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500">Sama</span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div x-show="pengajuan && pengajuan.foto_url" class="flex items-center gap-4 p-3 rounded-xl bg-[#eef7f2]/60 border border-emerald-200">
                            <div class="text-xs font-semibold text-slate-700">Foto Baru Diunggah:</div>
                            <img :src="pengajuan ? pengajuan.foto_url : ''" alt="Foto Baru" class="w-12 h-12 rounded-lg object-cover border border-slate-200 bg-white">
                        </div>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <span class="text-[11px] text-slate-500">Data santri terpilih akan diperbarui dan antrean ini langsung dihapus.</span>
                    <form :action="pengajuan ? pengajuan.terapkan_url : '#'" method="POST" @submit="submitting = true" class="flex items-center gap-2.5 justify-end shrink-0">
                        @csrf
                        <input type="hidden" name="santri_id" :value="selectedSantri ? selectedSantri.id : ''">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs rounded-xl transition whitespace-nowrap cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="!selectedSantri || submitting"
                                :class="selectedSantri && !submitting ? 'bg-[#157347] hover:bg-[#115e3a] text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="px-4 py-2 font-semibold text-xs rounded-xl shadow-sm transition whitespace-nowrap">
                            <span x-text="submitting ? 'Memproses...' : 'Terapkan Pembaruan'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
