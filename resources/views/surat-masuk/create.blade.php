<x-app-layout>
    @section('title', 'Upload & Catat Surat Masuk')

    <div class="space-y-5 pb-10" x-data="suratMasukCreateForm()">
        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1 font-medium">
                    <span>Persuratan</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.surat-masuk.index') }}" class="hover:text-[#157347] transition">Surat Masuk</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Catat Baru</span>
                </nav>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Upload &amp; Catat Surat Masuk Otomatis</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Unggah file surat masuk (<span class="font-semibold text-slate-700">.docx</span>, <span class="font-semibold text-slate-700">.pdf</span>, atau <span class="font-semibold text-slate-700">Foto/Scan</span>). Sistem otomatis mendeteksi rincian surat dan menyimpannya 100% asli.
                </p>
            </div>
            <a href="{{ route('admin.surat-masuk.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-xs transition shrink-0 self-start sm:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                <span>Kembali</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs space-y-1">
                <div class="font-bold">Gagal menyimpan surat masuk:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-show="errorMsg" x-cloak class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs font-semibold flex items-center justify-between">
            <span x-text="errorMsg"></span>
            <button type="button" @click="errorMsg = ''" class="text-rose-600 font-bold">✕</button>
        </div>

        <form method="POST" action="{{ route('admin.surat-masuk.store') }}" enctype="multipart/form-data" id="formUploadSuratMasuk" class="space-y-5">
            @csrf
            <input type="hidden" name="no_surat" :value="inputNomorManual">
            <input type="hidden" name="jenis_surat" :value="detected.jenis_surat">
            <input type="hidden" name="perihal" :value="detected.perihal">
            <input type="hidden" name="lampiran_teks" :value="detected.lampiran_teks">
            <input type="hidden" name="pengirim" :value="detected.pengirim">
            <input type="hidden" name="tgl_surat" :value="detected.tgl_surat">
            <input type="hidden" name="tgl_diterima" :value="detected.tgl_diterima">
            <input type="hidden" name="tempat_surat" :value="detected.tempat_surat">
            <input type="hidden" name="status_disposisi" value="baru">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <!-- KOLOM KIRI / UTAMA (8 KOLOM) -->
                <div class="lg:col-span-8 flex flex-col">
                    <!-- TAHAP 1: UPLOAD FILE SURAT MASUK & BAR PROGRES 1 -->
                    <div class="bg-white rounded-xl p-5 sm:p-6 flex-1 flex flex-col gap-4 transition"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold"
                                      :class="progress1 === 100 ? 'bg-[#157347] text-white' : 'bg-[#eef7f2] text-[#157347]'">
                                    1
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Tahap 1: Upload File Dokumen Surat Masuk</h2>
                                    <p class="text-[11px] text-slate-500">Pilih file surat masuk (.docx, .pdf, atau gambar scan/foto) &mdash; disimpan 100% asli</p>
                                </div>
                            </div>
                            <span x-show="progress1 === 100" x-cloak class="px-2.5 py-1 bg-[#eef7f2] text-[#0f5132] rounded-full text-xs font-semibold">
                                &check; Terbaca Otomatis (100%)
                            </span>
                        </div>

                        <label class="flex-1 flex flex-col items-center justify-center cursor-pointer border-2 border-dashed rounded-xl p-6 sm:p-8 text-center transition"
                               :class="progress1 === 100 ? 'border-[#157347]/40 bg-[#eef7f2]/40' : 'border-slate-200 hover:border-[#157347]/60 bg-slate-50/70 hover:bg-[#eef7f2]/25'">
                            <input type="file" name="file_surat_asli[]" multiple accept=".docx,.doc,.pdf,.jpg,.jpeg,.png" required class="hidden" @change="handleFileSurat($event)">
                            <div class="space-y-2.5 w-full">
                                <div class="w-12 h-12 mx-auto rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                </div>
                                <div x-show="selectedMainFiles.length === 0" class="text-sm font-bold text-slate-800">
                                    Klik untuk memilih berkas Surat Masuk (<span class="text-[#157347]">bisa pilih banyak berkas sekaligus</span>)
                                </div>
                                <p x-show="selectedMainFiles.length === 0" class="text-xs text-slate-500">
                                    Tahan tombol <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px] font-semibold text-slate-700">Ctrl</kbd> atau <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px] font-semibold text-slate-700">Shift</kbd> untuk memilih lebih dari satu berkas.
                                </p>

                                <div x-show="selectedMainFiles.length === 0" class="flex flex-wrap items-center justify-center gap-1.5 pt-1">
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.DOCX</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.PDF</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10.5px] font-semibold text-slate-600">.JPG / .PNG</span>
                                </div>

                                <div x-show="selectedMainFiles.length > 0" x-cloak class="pt-2 text-left max-w-xl mx-auto space-y-2" @click.stop>
                                    <div class="text-xs font-bold text-[#0f5132] flex flex-wrap items-center justify-between gap-1">
                                        <span x-text="selectedMainFiles.length + ' Berkas Dipilih:'"></span>
                                        <span class="text-[11px] text-slate-500 font-normal">Berkas pertama dibaca otomatis, berikutnya jadi lampiran</span>
                                    </div>
                                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                        <template x-for="(item, idx) in selectedMainFiles" :key="idx">
                                            <div class="flex items-center justify-between p-2.5 rounded-xl border text-xs"
                                                 :class="item.isMain ? 'bg-[#eef7f2] border-[#157347]/25 text-[#0f5132] font-semibold' : 'bg-white border-slate-200 text-slate-700 font-medium'">
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase shrink-0"
                                                          :class="item.isMain ? 'bg-[#157347] text-white' : 'bg-slate-600 text-white'"
                                                          x-text="item.isMain ? 'Surat Utama' : 'Lampiran #' + idx"></span>
                                                    <span class="truncate" x-text="item.name"></span>
                                                </div>
                                                <span class="text-[11px] text-slate-500 shrink-0 ml-2 tabular-nums" x-text="item.size"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500" x-show="selectedMainFiles.length <= 1">Sistem otomatis mendeteksi Nomor Surat, Perihal, Lampiran, Pengirim, dan Tanggal Surat.</p>
                            </div>
                        </label>

                        <!-- BAR PROGRES 1 -->
                        <div x-show="progress1 > 0" x-cloak class="space-y-1.5">
                            <div class="flex justify-between text-xs font-semibold">
                                <span class="text-[#0f5132]" x-text="isAnalyzing ? 'Menganalisis & mencatat isi surat masuk...' : 'Pencatatan otomatis selesai'"></span>
                                <span class="text-[#157347] tabular-nums" x-text="progress1 + '%'"></span>
                            </div>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#157347] transition-all duration-300 rounded-full" :style="'width: ' + progress1 + '%'"></div>
                            </div>
                        </div>

                        <!-- HASIL DETEKSI OTOMATIS -->
                        <div x-show="progress1 === 100" x-cloak class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/70 pb-3">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#0f5132]">Hasil Pencatatan Otomatis Sistem</span>
                                    <p class="text-[11px] text-slate-500">Terisi otomatis dari dokumen Anda. Jika kurang tepat, silakan koreksi langsung di bawah.</p>
                                </div>
                                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-2xs">
                                    <div class="text-[11px] font-mono text-slate-700 leading-tight">
                                        <span class="block text-[10px] text-slate-400 font-sans font-semibold uppercase">No. Agenda Otomatis</span>
                                        <strong class="text-[#157347] text-xs">#<span x-text="noAgenda"></span></strong>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="sm:col-span-2 p-3.5 rounded-xl border"
                                     :class="detected.is_nomor_lengkap ? 'bg-white border-slate-200' : 'bg-amber-50 border-amber-200'">
                                    <div class="flex flex-wrap items-center justify-between gap-1 mb-1.5">
                                        <label class="text-slate-600 font-semibold text-[11px] uppercase tracking-wider">Nomor Surat Asal</label>
                                        <span x-show="!detected.is_nomor_lengkap" class="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded inline-flex items-center gap-1">
                                            <span>Nomor surat kosong/belum lengkap &mdash; lengkapi di bawah</span>
                                        </span>
                                        <span x-show="detected.is_nomor_lengkap" class="text-[11px] font-semibold text-[#157347]">
                                            &check; Terdeteksi Otomatis (Dapat dikoreksi)
                                        </span>
                                    </div>

                                    <input type="text" x-model="inputNomorManual"
                                           placeholder="Contoh: B-102/Kk.06.05/PP.00/10/2026"
                                           class="w-full text-sm font-mono font-bold rounded-xl py-2 px-3 bg-white focus:border-[#157347] focus:ring-[#157347]/20"
                                           :class="detected.is_nomor_lengkap ? 'border-slate-200 text-slate-900' : 'border-amber-300 text-slate-900'" />
                                </div>

                                <div class="p-3.5 bg-white rounded-xl border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-slate-500 font-semibold text-[11px] uppercase tracking-wider">Perihal Terdeteksi</label>
                                        <span class="text-[10px] text-[#157347] font-semibold">Otomatis / Edit</span>
                                    </div>
                                    <input type="text" x-model="detected.perihal"
                                           placeholder="Masukkan perihal surat..."
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                </div>

                                <div class="p-3.5 bg-white rounded-xl border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <label class="block text-slate-500 font-semibold text-[11px] uppercase tracking-wider">Lampiran Terdeteksi</label>
                                        <span x-show="detected.ada_lampiran" class="px-2 py-0.5 bg-[#eef7f2] text-[#0f5132] rounded text-[10px] font-semibold">
                                            Wajib Upload Tahap 2
                                        </span>
                                        <span x-show="!detected.ada_lampiran" class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded text-[10px] font-medium">
                                            Tanpa Lampiran
                                        </span>
                                    </div>
                                    <input type="text" x-model="detected.lampiran_teks" @input="evaluasiLampiran()"
                                           placeholder="Contoh: - atau 1 Lembar atau 1 Berkas"
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                    <div class="flex flex-wrap items-center gap-1 pt-0.5">
                                        <span class="text-[10px] text-slate-400 mr-1">Pilih Cepat:</span>
                                        <button type="button" @click="setLampiranCepat('-')"
                                                class="px-2 py-0.5 rounded border text-[10px] font-semibold transition"
                                                :class="!detected.ada_lampiran ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'">
                                            Tanpa (-)
                                        </button>
                                        <button type="button" @click="setLampiranCepat('1 Lembar')"
                                                class="px-2 py-0.5 rounded border text-[10px] font-semibold transition"
                                                :class="detected.lampiran_teks === '1 Lembar' ? 'bg-[#157347] text-white border-[#157347]' : 'bg-[#eef7f2] text-[#0f5132] border-[#157347]/20 hover:bg-[#d8eee2]'">
                                            1 Lembar
                                        </button>
                                        <button type="button" @click="setLampiranCepat('2 Lembar')"
                                                class="px-2 py-0.5 rounded border text-[10px] font-semibold transition"
                                                :class="detected.lampiran_teks === '2 Lembar' ? 'bg-[#157347] text-white border-[#157347]' : 'bg-[#eef7f2] text-[#0f5132] border-[#157347]/20 hover:bg-[#d8eee2]'">
                                            2 Lembar
                                        </button>
                                        <button type="button" @click="setLampiranCepat('1 Berkas')"
                                                class="px-2 py-0.5 rounded border text-[10px] font-semibold transition"
                                                :class="detected.lampiran_teks === '1 Berkas' ? 'bg-[#157347] text-white border-[#157347]' : 'bg-[#eef7f2] text-[#0f5132] border-[#157347]/20 hover:bg-[#d8eee2]'">
                                            1 Berkas
                                        </button>
                                    </div>
                                </div>

                                <div class="p-3.5 bg-white rounded-xl border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-slate-500 font-semibold text-[11px] uppercase tracking-wider">Pengirim / Instansi Asal</label>
                                        <span class="text-[10px] text-[#157347] font-semibold">Otomatis / Edit</span>
                                    </div>
                                    <input type="text" x-model="detected.pengirim"
                                           placeholder="Contoh: Kementerian Agama Kab. Muara Enim..."
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                </div>

                                <div class="p-3.5 bg-white rounded-xl border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-slate-500 font-semibold text-[11px] uppercase tracking-wider">Tempat &amp; Tanggal Surat</label>
                                        <span class="text-[10px] text-[#157347] font-semibold">Otomatis / Edit</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" x-model="detected.tempat_surat"
                                               placeholder="Tempat"
                                               class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                        <input type="date" x-model="detected.tgl_surat"
                                               title="Tanggal Surat"
                                               class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                    </div>
                                    <div class="pt-1 flex items-center justify-between gap-2">
                                        <span class="text-[10px] font-semibold text-slate-500">Tanggal Diterima:</span>
                                        <input type="date" x-model="detected.tgl_diterima"
                                               class="text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-1 px-2" />
                                    </div>
                                </div>

                                <div class="sm:col-span-2 p-3.5 bg-white rounded-xl border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="block text-slate-500 font-semibold text-[11px] uppercase tracking-wider">Jenis Surat</label>
                                        <span class="text-[10px] text-[#157347] font-semibold">Ketik Manual / Rekomendasi</span>
                                    </div>
                                    <input type="text" list="list-jenis-surat-masuk" x-model="detected.jenis_surat"
                                           placeholder="Ketik jenis surat (contoh: Surat Undangan, Surat Pemberitahuan, Surat Permohonan, dll)..."
                                           class="w-full text-xs font-semibold text-slate-900 rounded-xl border-slate-200 focus:border-[#157347] focus:ring-[#157347]/20 py-2 px-2.5" />
                                    <datalist id="list-jenis-surat-masuk">
                                        @foreach($kategoriList as $kat)
                                            <option value="{{ $kat->nama }}">{{ $kat->nama }} ({{ $kat->kode }})</option>
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: PANEL NOMOR AGENDA & PANDUAN (4 KOLOM, SEJAJAR PENUH) -->
                <div class="lg:col-span-4 flex flex-col">
                    <div class="bg-white rounded-xl p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5"
                         style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
                        <div class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between mb-2.5">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-800">Nomor Agenda Masuk</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#eef7f2] text-[#0f5132]">Otomatis</span>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[10.5px] text-slate-400 font-semibold uppercase">Agenda Berikutnya</span>
                                        <span class="block font-mono text-sm font-bold text-[#0f5132] truncate">#<span x-text="noAgenda"></span></span>
                                        <span class="block text-[11px] text-slate-500 mt-0.5">Dicatat otomatis saat disimpan</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-slate-100 space-y-3">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Alur Pencatatan Otomatis</h3>
                                <div class="space-y-3 text-xs">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0"
                                              :class="progress1 === 100 ? 'bg-[#157347] text-white' : 'bg-[#eef7f2] text-[#157347]'">1</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Unggah &amp; Deteksi Berkas</p>
                                            <p class="text-[11px] text-slate-500">Sistem membaca Nomor Surat, Perihal, Pengirim, dan Tanggal otomatis.</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0"
                                              :class="progress1 === 100 ? 'bg-[#eef7f2] text-[#157347]' : 'bg-slate-100 text-slate-500'">2</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Periksa &amp; Koreksi Data</p>
                                            <p class="text-[11px] text-slate-500">Sesuaikan rincian jika perlu dan tambahkan lampiran apabila ada.</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center text-[11px] font-bold shrink-0">3</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Simpan ke Buku Agenda</p>
                                            <p class="text-[11px] text-slate-500">Berkas disimpan 100% asli dan siap diberi disposisi pimpinan.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Keaslian Dokumen</span>
                            <span class="font-semibold text-[#0f5132]">100% Asli Tanpa Ubah</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAHAP 2: UPLOAD BERKAS LAMPIRAN (MULTI-FILE) -->
            <div x-show="progress1 === 100" x-cloak
                 class="bg-white rounded-xl p-5 sm:p-6 space-y-4 transition"
                 :style="progress2 === 100 ? 'box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;' : 'box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #64748b;'">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold"
                              :class="progress2 === 100 ? 'bg-[#157347] text-white' : 'bg-slate-100 text-slate-700'">
                            2
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Tahap 2: Upload Berkas Lampiran Multi-File
                                <span x-show="detected.ada_lampiran" class="text-amber-700" x-text="'(' + detected.lampiran_teks + ' - Wajib)'"></span>
                                <span x-show="!detected.ada_lampiran" class="text-slate-500 text-xs font-normal">(Opsional jika ada berkas tambahan)</span>
                            </h2>
                            <p class="text-[11px] text-slate-500">
                                Bisa pilih banyak berkas sekaligus (PDF, Word, atau Gambar).
                            </p>
                        </div>
                    </div>
                    <span x-show="progress2 === 100" class="px-2.5 py-1 bg-[#eef7f2] text-[#0f5132] rounded-full text-xs font-semibold">
                        &check; Berkas Lampiran Siap
                    </span>
                </div>

                <label class="block cursor-pointer border-2 border-dashed rounded-xl p-5 text-center transition"
                       :class="progress2 === 100 ? 'border-[#157347]/40 bg-[#eef7f2]/40' : 'border-slate-200 hover:border-[#157347]/50 bg-slate-50/70'">
                    <input type="file" name="lampiran_berkas[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="hidden" @change="handleFileLampiran($event)">
                    <div class="space-y-1.5">
                        <div class="text-xs font-semibold text-slate-700 flex items-center justify-center gap-1.5" x-show="!fileLampiranName">
                            <svg class="w-4 h-4 text-[#157347]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                            <span>Klik untuk memilih berkas lampiran (Word / Gambar / PDF)</span>
                        </div>
                        <div class="text-sm font-bold text-[#0f5132]" x-show="fileLampiranName" x-text="fileLampiranName"></div>
                    </div>
                </label>

                <div x-show="progress2 > 0" class="space-y-1.5">
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-[#0f5132]" x-text="progress2 < 100 ? 'Memuat berkas lampiran...' : 'Berkas lampiran siap disertakan'"></span>
                        <span class="text-[#157347] tabular-nums" x-text="progress2 + '%'"></span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-[#157347] transition-all duration-300 rounded-full" :style="'width: ' + progress2 + '%'"></div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL LANJUT SIMPAN -->
            <div x-show="progress1 === 100" x-cloak class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.surat-masuk.index') }}" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold transition">
                    Batal
                </a>
                <button type="button" @click="lanjutKonfirmasi()"
                        class="px-5 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white rounded-xl text-xs sm:text-sm font-semibold shadow-xs transition flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Lanjutkan &amp; Simpan Surat Masuk</span>
                </button>
            </div>
        </form>

        <!-- POP-UP KONFIRMASI PENYIMPANAN DOKUMEN SURAT MASUK -->
        <div x-show="showConfirmModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-5 shadow-2xl border border-slate-100" @click.away="if (!isSubmitting) showConfirmModal = false">
                <div class="text-center space-y-2">
                    <div class="w-12 h-12 mx-auto rounded-xl bg-[#eef7f2] text-[#157347] flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">
                        Simpan dokumen surat masuk ini?
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Dokumen disimpan <strong>100% asli sesuai file yang Anda upload</strong> dan dicatat otomatis ke Buku Agenda Surat Masuk.
                    </p>
                </div>

                <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/70 space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">No. Agenda</span>
                        <span class="font-mono font-bold text-[#157347] text-right">#<span x-text="noAgenda"></span></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">No. Surat Asal</span>
                        <span class="font-mono font-bold text-slate-900 text-right" x-text="inputNomorManual"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Jenis Surat</span>
                        <span class="font-semibold text-[#0f5132] text-right" x-text="detected.jenis_surat"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Perihal</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="detected.perihal"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Lampiran</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="detected.lampiran_teks"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Pengirim</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="detected.pengirim"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tempat, Tgl Surat</span>
                        <span class="font-semibold text-slate-900 text-right" x-text="(detected.tempat_surat || 'Putak') + ', ' + detected.tgl_surat"></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-1">
                    <button type="button" @click="showConfirmModal = false" :disabled="isSubmitting"
                            class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold transition">
                        Periksa / Edit
                    </button>
                    <button type="button" @click="simpanSekarang()" :disabled="isSubmitting"
                            class="px-5 py-2.5 bg-[#157347] hover:bg-[#0f5132] text-white rounded-xl text-xs font-semibold shadow-xs transition flex items-center gap-1.5">
                        <span x-show="!isSubmitting">&check; Ya, Simpan Surat Masuk</span>
                        <span x-show="isSubmitting">Menyimpan Dokumen...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        window.suratMasukCreateForm = function () {
            return {
                step: 1,
                progress1: 0,
                progress2: 0,
                isAnalyzing: false,
                fileSuratName: '',
                selectedMainFiles: [],
                fileLampiranName: '',
                errorMsg: '',
                detected: {
                    no_surat: '',
                    saran_no_surat: '',
                    is_nomor_lengkap: true,
                    kode_jenis: 'SPm.01',
                    jenis_surat: 'Surat Masuk',
                    perihal: '',
                    lampiran_teks: '-',
                    ada_lampiran: false,
                    pengirim: '',
                    tujuan: '',
                    tgl_surat: '{{ date('Y-m-d') }}',
                    tgl_diterima: '{{ date('Y-m-d') }}',
                    tempat_surat: 'Putak'
                },
                inputNomorManual: '',
                noAgenda: '{{ $suggestedAgenda ?? '001/SM/' . date('Y') }}',
                showConfirmModal: false,
                isSubmitting: false,
                evaluasiLampiran() {
                    const raw = (this.detected.lampiran_teks || '').trim().toLowerCase();
                    if (raw === '' || raw === '-' || raw === '0' || raw === 'nihil' || raw.includes('tidak ada') || raw.includes('tanpa lampiran')) {
                        this.detected.ada_lampiran = false;
                    } else {
                        this.detected.ada_lampiran = true;
                    }
                },
                setLampiranCepat(val) {
                    this.detected.lampiran_teks = val;
                    this.evaluasiLampiran();
                },
                async handleFileSurat(event) {
                    const files = Array.from(event.target.files || []);
                    if (files.length === 0) return;
                    const file = files[0];
                    this.errorMsg = '';
                    this.selectedMainFiles = files.map((f, idx) => ({
                        name: f.name,
                        size: (f.size / 1024).toFixed(1) + ' KB',
                        isMain: idx === 0
                    }));
                    this.fileSuratName = files.length === 1
                        ? file.name
                        : file.name + ' (+ ' + (files.length - 1) + ' berkas lampiran)';
                    this.isAnalyzing = true;
                    this.progress1 = 15;
                    this.progress2 = files.length > 1 ? 100 : 0;
                    this.showConfirmModal = false;

                    const timer = setInterval(() => {
                        if (this.progress1 < 85) {
                            this.progress1 += 15;
                        }
                    }, 150);

                    try {
                        const formData = new FormData();
                        formData.append('file_surat', file);
                        formData.append('_token', '{{ csrf_token() }}');

                        const resp = await fetch('{{ route('admin.surat-masuk.parse-docx') }}', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json' },
                            body: formData
                        });

                        const json = await resp.json();
                        clearInterval(timer);

                        if (!resp.ok || !json.success) {
                            this.progress1 = 0;
                            this.isAnalyzing = false;
                            this.errorMsg = json.message || 'Gagal membaca dokumen surat masuk. Pastikan format file benar (.docx, .pdf, atau gambar).';
                            return;
                        }

                        this.progress1 = 100;
                        this.isAnalyzing = false;
                        this.detected = Object.assign({
                            tgl_diterima: '{{ date('Y-m-d') }}',
                            pengirim: ''
                        }, json.data);
                        this.evaluasiLampiran();

                        if (this.detected.no_surat) {
                            this.inputNomorManual = this.detected.no_surat;
                        } else {
                            this.inputNomorManual = '';
                        }

                        if (!this.detected.ada_lampiran && this.detected.is_nomor_lengkap && this.inputNomorManual.trim() !== '' && files.length === 1) {
                            setTimeout(() => {
                                this.showConfirmModal = true;
                            }, 350);
                        }
                    } catch (e) {
                        clearInterval(timer);
                        this.progress1 = 0;
                        this.isAnalyzing = false;
                        this.errorMsg = 'Terjadi kesalahan saat memproses dokumen surat masuk.';
                    }
                },
                handleFileLampiran(event) {
                    const files = event.target.files;
                    if (!files || files.length === 0) return;

                    if (files.length === 1) {
                        this.fileLampiranName = files[0].name;
                    } else {
                        this.fileLampiranName = files.length + ' berkas lampiran dipilih (' + files[0].name + ', dst)';
                    }
                    this.progress2 = 25;

                    const timer = setInterval(() => {
                        if (this.progress2 < 100) {
                            this.progress2 += 25;
                        } else {
                            clearInterval(timer);
                            if (this.inputNomorManual.trim() !== '') {
                                setTimeout(() => {
                                    this.showConfirmModal = true;
                                }, 300);
                            }
                        }
                    }, 120);
                },
                lanjutKonfirmasi() {
                    if (!this.fileSuratName) {
                        this.errorMsg = 'Silakan upload file dokumen surat masuk terlebih dahulu.';
                        return;
                    }
                    if (!this.inputNomorManual.trim()) {
                        this.errorMsg = 'Nomor surat asal wajib diisi terlebih dahulu.';
                        return;
                    }
                    if (!this.detected.pengirim || !this.detected.pengirim.trim()) {
                        this.errorMsg = 'Pengirim / Instansi Asal wajib diisi terlebih dahulu.';
                        return;
                    }
                    this.evaluasiLampiran();
                    if (this.detected.ada_lampiran && this.progress2 < 100) {
                        this.errorMsg = 'Karena pada surat tertulis ada lampiran (' + this.detected.lampiran_teks + '), silakan upload berkas lampirannya pada Tahap 2.';
                        return;
                    }
                    this.errorMsg = '';
                    this.showConfirmModal = true;
                },
                simpanSekarang() {
                    this.isSubmitting = true;
                    document.getElementById('formUploadSuratMasuk').submit();
                }
            };
        };
    </script>
    @endpush
</x-app-layout>
