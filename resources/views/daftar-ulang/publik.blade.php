<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulir Daftar Ulang Santri &mdash; {{ $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra' }}</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-slate-800 min-h-screen" style="background-color: #eef3f0;">
    <!-- Header Hijau -->
    <header class="text-white px-4 py-5 shadow-md" style="background: linear-gradient(90deg, #0f5132 0%, #157347 55%, #198754 100%);">
        <div class="max-w-xl mx-auto flex items-center gap-3.5">
            @php
                $logoUrl = (!empty($pengaturans['logo']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturans['logo']))
                    ? asset('storage/' . $pengaturans['logo'])
                    : asset('images/logo.png');
            @endphp
            <div class="w-11 h-11 rounded-xl bg-white p-1.5 flex items-center justify-center shrink-0 shadow-xs">
                <img src="{{ $logoUrl }}"
                     onerror="this.onerror=null;this.src='{{ asset('images/logo.png') }}'"
                     alt="Logo Pondok"
                     class="w-full h-full object-contain">
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight">{{ $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra' }}</h1>
                <p class="text-xs text-emerald-100 mt-0.5">Formulir Daftar Ulang Santri</p>
            </div>
        </div>
    </header>

    <main class="max-w-xl mx-auto px-4 py-6 sm:py-8">
        @if(session('daftar_ulang_sukses'))
            @php $sukses = session('daftar_ulang_sukses'); @endphp
            <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-8 text-center space-y-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;">
                <div class="w-14 h-14 rounded-full bg-[#eef7f2] text-[#157347] flex items-center justify-center mx-auto">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-slate-900">Data Daftar Ulang Berhasil Dikirim</h2>
                    <p class="text-xs sm:text-sm text-slate-500">Terima kasih, data pembaruan biodata santri telah diterima dan menunggu verifikasi sekretaris.</p>
                </div>
                <div class="bg-slate-50/80 border border-slate-200 rounded-xl p-4 text-xs text-left space-y-1.5">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama Santri:</span>
                        <span class="font-bold text-slate-800">{{ $sukses['nama'] ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Waktu Kirim:</span>
                        <span class="font-semibold text-slate-700 tabular-nums">{{ $sukses['waktu'] ?? '-' }} WIB</span>
                    </div>
                </div>
                <div class="pt-2">
                    <a href="{{ route('publik.daftar-ulang') }}"
                       class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-2.5 bg-[#eef7f2] hover:bg-emerald-100 text-[#0f5132] font-semibold text-xs sm:text-sm rounded-xl transition">
                        Kirim Data Santri Lain
                    </a>
                </div>
            </div>
        @else
            <div class="bg-white rounded-xl border border-slate-100 p-5 sm:p-7 space-y-5"
                 style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); border-top: 3px solid #157347;"
                 x-data="{
                    submitting: false,
                    previewUrl: null,
                    onFileChange(e) {
                        const file = e.target.files[0];
                        if (file) {
                            this.previewUrl = URL.createObjectURL(file);
                        } else {
                            this.previewUrl = null;
                        }
                    }
                 }">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-900 border-l-4 border-[#157347] pl-3">Data Registrasi Ulang Santri</h2>
                    <p class="text-xs text-slate-500 mt-1">Silakan lengkapi data santri di bawah ini dengan benar untuk pembaruan data di sekretariat.</p>
                </div>

                @if($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                        <div class="font-bold">Mohon periksa kembali isian Anda:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('publik.daftar-ulang.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="space-y-4">
                    @csrf

                    <div>
                        <label for="nis" class="block text-xs font-semibold text-slate-700 mb-1">NIS (Opsional jika lupa)</label>
                        <input type="text" id="nis" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 20240105"
                               class="w-full text-sm font-mono rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                    </div>

                    <div>
                        <label for="nama" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" id="nama" name="nama" required value="{{ old('nama') }}" placeholder="Nama lengkap santri"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        @error('nama')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="tempat_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Muara Enim"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>
                        <div>
                            <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Tuliskan alamat lengkap rumah saat ini (RT, RW, Desa, Kecamatan, Kabupaten/Kota, Provinsi)"
                                  class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">{{ old('alamat') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_wali" class="block text-xs font-semibold text-slate-700 mb-1">Nama Wali</label>
                            <input type="text" id="nama_wali" name="nama_wali" value="{{ old('nama_wali') }}" placeholder="Nama lengkap orang tua / wali"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>
                        <div>
                            <label for="hp_wali" class="block text-xs font-semibold text-slate-700 mb-1">No. HP Wali</label>
                            <input type="tel" id="hp_wali" name="hp_wali" value="{{ old('hp_wali') }}" placeholder="Contoh: 081234567890"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div x-data="{
                                pilihan: @js(old('kamar', '')),
                                manual: @js(old('kamar', '')),
                                daftar: @js($listKamar ?? [])
                             }"
                             x-init="if (pilihan && !daftar.includes(pilihan)) { manual = pilihan; pilihan = '__lainnya__'; }">
                            <label for="kamar_select" class="block text-xs font-semibold text-slate-700 mb-1">Asrama</label>
                            <template x-if="daftar.length > 0">
                                <div class="space-y-2">
                                    <select id="kamar_select" x-model="pilihan"
                                            class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                        <option value="">-- Pilih Asrama --</option>
                                        <template x-for="asrama in daftar" :key="asrama">
                                            <option :value="asrama" x-text="asrama"></option>
                                        </template>
                                        <option value="__lainnya__">Lainnya (tulis manual)</option>
                                    </select>
                                    <input type="hidden" name="kamar" :value="pilihan === '__lainnya__' ? manual : pilihan">
                                    <input type="text" x-show="pilihan === '__lainnya__'" x-cloak x-model="manual"
                                           placeholder="Tulis nama asrama"
                                           class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                                </div>
                            </template>
                            <template x-if="daftar.length === 0">
                                <input type="text" id="kamar_select" name="kamar" value="{{ old('kamar') }}" placeholder="Contoh: Darussalam 03"
                                       class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                            </template>
                        </div>
                        <div>
                            <label for="kelas" class="block text-xs font-semibold text-slate-700 mb-1">Kelas</label>
                            <input type="text" id="kelas" name="kelas" value="{{ old('kelas') }}" placeholder="Contoh: VII A / X Aliyah"
                                   class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347]">
                        </div>
                    </div>

                    <div>
                        <label for="tahun_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tahun Masuk</label>
                        <input type="text" id="tahun_masuk" name="tahun_masuk" value="{{ old('tahun_masuk') }}" placeholder="Contoh: 2024"
                               class="w-full text-sm rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white focus:border-[#157347] focus:ring-[#157347] tabular-nums">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Santri (Opsional)</label>
                        <label class="block border-2 border-dashed border-slate-200 hover:border-[#157347]/60 rounded-xl p-4 text-center cursor-pointer bg-slate-50/50 transition">
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFileChange">
                            <template x-if="previewUrl">
                                <div class="space-y-2">
                                    <img :src="previewUrl" alt="Pratinjau Foto" class="w-20 h-20 rounded-xl object-cover mx-auto border border-slate-200">
                                    <div class="text-xs font-semibold text-[#157347]">Ganti Foto</div>
                                </div>
                            </template>
                            <template x-if="!previewUrl">
                                <div class="space-y-1.5">
                                    <svg class="w-7 h-7 text-slate-400 mx-auto" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <div class="text-xs text-slate-500">Unggah foto santri terbaru (JPG/PNG, maks. 2 MB)</div>
                                    <div class="text-xs font-bold text-[#157347]">Pilih File</div>
                                </div>
                            </template>
                        </label>
                        @error('foto')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" :disabled="submitting"
                            class="w-full py-3 px-4 bg-[#157347] hover:bg-[#115e3a] disabled:opacity-60 text-white font-semibold text-sm rounded-xl shadow-sm transition cursor-pointer">
                        <span x-text="submitting ? 'Mengirim Data...' : 'Kirim Data Daftar Ulang'"></span>
                    </button>
                </form>
            </div>
        @endif

        <p class="text-center text-[11px] text-slate-400 mt-6">
            &copy; {{ date('Y') }} {{ $pengaturans['nama_lembaga'] ?? 'Pondok Pesantren Al Falah Putra' }}
        </p>
    </main>
</body>
</html>
