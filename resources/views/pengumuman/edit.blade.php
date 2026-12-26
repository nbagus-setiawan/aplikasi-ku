@extends('layouts.app')

@section('title', 'Edit Pengumuman')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/cropperjs/cropper.min.css') }}">
<style>
    .cropper-view-box,
    .cropper-face {
        border-radius: 0.5rem;
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-1 font-medium">
                <span>Publikasi &amp; Web</span>
                <span>/</span>
                <a href="{{ route('admin.pengumuman.index') }}" class="hover:text-[#157347] transition">Pengumuman</a>
                <span>/</span>
                <span class="text-[#157347] font-semibold">Edit</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Edit Pengumuman</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Perbarui rincian pengumuman resmi.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.pengumuman.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-semibold transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali
            </a>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <p class="font-bold mb-1">Terdapat kesalahan pada formulir:</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <div class="bg-white rounded-xl border border-slate-100 p-6 sm:p-8" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
        <form action="{{ route('admin.pengumuman.update', $pengumuman) }}" method="POST" enctype="multipart/form-data" class="space-y-6" onsubmit="const btn = this.querySelector('button[type=submit]'); if(btn && !btn.disabled){ btn.disabled = true; btn.innerHTML = '<span class=\'inline-block animate-pulse\'>Menyimpan...</span>'; btn.classList.add('opacity-75', 'cursor-not-allowed'); }">
            @csrf
            @method('PUT')

            <div>
                <label for="judul" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Judul Pengumuman <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" id="judul" value="{{ old('judul', $pengumuman->judul) }}" required class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="kategori" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Kategori <span class="text-rose-500">*</span></label>
                    <select name="kategori" id="kategori" required class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        <option value="umum" {{ old('kategori', $pengumuman->kategori) == 'umum' ? 'selected' : '' }}>Umum</option>
                        <option value="santri" {{ old('kategori', $pengumuman->kategori) == 'santri' ? 'selected' : '' }}>Santri</option>
                        <option value="wali" {{ old('kategori', $pengumuman->kategori) == 'wali' ? 'selected' : '' }}>Wali Santri</option>
                        <option value="akademik" {{ old('kategori', $pengumuman->kategori) == 'akademik' ? 'selected' : '' }}>Akademik</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Status Publikasi <span class="text-rose-500">*</span></label>
                    <select name="status" id="status" required class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                        <option value="terbit" {{ old('status', $pengumuman->status) == 'terbit' ? 'selected' : '' }}>Terbitkan Langsung</option>
                        <option value="draft" {{ old('status', $pengumuman->status) == 'draft' ? 'selected' : '' }}>Simpan sebagai Draf</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="tgl_tayang" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Tanggal Tayang <span class="text-rose-500">*</span></label>
                    <input type="date" name="tgl_tayang" id="tgl_tayang" value="{{ old('tgl_tayang', $pengumuman->tgl_tayang ? $pengumuman->tgl_tayang->format('Y-m-d') : '') }}" required class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                </div>

                <div>
                    <label for="tgl_kedaluwarsa" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Tanggal Kedaluwarsa (Opsional)</label>
                    <input type="date" name="tgl_kedaluwarsa" id="tgl_kedaluwarsa" value="{{ old('tgl_kedaluwarsa', $pengumuman->tgl_kedaluwarsa ? $pengumuman->tgl_kedaluwarsa->format('Y-m-d') : '') }}" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm focus:ring-[#157347] focus:border-[#157347]">
                </div>
            </div>

            <!-- FOTO BANNER & CROPPER INTERAKTIF -->
            <div x-data="pengumumanEditCropper({
                initialPreview: '{{ $pengumuman->gambar ? asset('storage/' . $pengumuman->gambar) : '' }}'
            })" class="space-y-4 bg-slate-50 p-4 sm:p-6 rounded-2xl border border-slate-200">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider">
                            Foto / Banner Warta
                        </label>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Ganti atau potong ulang banner agar pas dengan bingkai kartu warta berita.
                        </p>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">
                        Fitur Crop Aktif
                    </span>
                </div>

                <!-- Input File Tersembunyi & Input Penanda Hapus Gambar -->
                <input type="file" name="gambar" id="gambar" accept="image/*" class="hidden"
                       @change="onFileSelect($event)">
                <input type="hidden" name="hapus_gambar" id="hapus_gambar" value="0">
                <input type="hidden" name="posisi_gambar" value="50% 50%">

                <!-- Area Jika Belum Ada Foto atau Foto Dihapus -->
                <div x-show="!previewUrl" class="border-2 border-dashed border-slate-300 hover:border-emerald-500 rounded-2xl p-6 text-center bg-white transition cursor-pointer"
                     @click="document.getElementById('gambar').click()">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-800">Klik untuk memilih foto dari perangkat</p>
                    <p class="text-xs text-gray-500 mt-1">Mendukung format JPG, PNG, WEBP (Maksimal 5 MB)</p>
                    <button type="button" class="mt-3 px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                        Pilih & Potong Gambar
                    </button>
                </div>

                <!-- Kartu Pratinjau Banner Aktif -->
                <div x-show="previewUrl" x-cloak class="space-y-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Foto Banner Aktif</span>
                            <span x-show="fileSizeText" class="text-[11px] font-mono text-gray-500 bg-gray-100 px-2 py-0.5 rounded-md" x-text="fileSizeText"></span>
                            <span x-show="isNewFile" class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">Foto Baru Terpilih</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" x-show="originalImageSrc" @click="openCropper()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 rounded-xl transition shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                <span>Potong Ulang</span>
                            </button>
                            <button type="button" @click="document.getElementById('gambar').click()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-xl transition shadow-2xs">
                                <span>Ganti Foto</span>
                            </button>
                            <button type="button" @click="removeImage()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 rounded-xl transition shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>

                    <!-- Bingkai Tampilan Banner Responsif -->
                    <div class="relative w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-200 aspect-[16/9] max-h-72 flex items-center justify-center">
                        <img :src="previewUrl" alt="Pratinjau Banner" class="w-full h-full object-cover">
                        <div class="absolute bottom-2 left-2 bg-black/60 backdrop-blur-xs text-white text-[11px] px-2.5 py-1 rounded-md font-mono">
                            Pratinjau Tampilan Warta
                        </div>
                    </div>
                </div>

                <!-- MODAL CROPPER INTERAKTIF -->
                <div x-show="cropperModalOpen" x-cloak
                     class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-3 sm:p-6 bg-black/75 backdrop-blur-xs"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95">

                    <div class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl overflow-hidden border border-gray-100 flex flex-col max-h-[92vh]"
                         @click.away="closeCropper()">
                        
                        <!-- Header Modal -->
                        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between bg-slate-50">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879a3 3 0 11-4.242-4.242L12 12m0 0L9.121 9.121a3 3 0 10-4.242 4.242L12 12z"/></svg>
                                    <span>Potong & Sesuaikan Foto</span>
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Geser, perbesar, atau putar gambar agar pas dengan bingkai kartu warta berita.
                                </p>
                            </div>
                            <button type="button" @click="closeCropper()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-200 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Canvas Gambar Cropper -->
                        <div class="p-3 sm:p-4 bg-slate-900 flex-1 overflow-hidden flex items-center justify-center min-h-[260px] max-h-[55vh]">
                            <div class="w-full h-full max-h-[50vh] flex items-center justify-center">
                                <img x-ref="cropperImage" src="" alt="Cropper Workspace" class="max-w-full max-h-full block">
                            </div>
                        </div>

                        <!-- Kontrol Crop Toolbar -->
                        <div class="p-4 bg-white border-t border-gray-200 space-y-3">
                            <!-- Baris 1: Pilihan Aspek Rasio -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-gray-700 mr-1">Rasio:</span>
                                    <button type="button" @click="setAspectRatio(16/9)"
                                            class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition"
                                            :class="currentAspectRatio === (16/9) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'">
                                        16:9 (Warta)
                                    </button>
                                    <button type="button" @click="setAspectRatio(4/3)"
                                            class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition"
                                            :class="currentAspectRatio === (4/3) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'">
                                        4:3
                                    </button>
                                    <button type="button" @click="setAspectRatio(1)"
                                            class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition"
                                            :class="currentAspectRatio === 1 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'">
                                        1:1 (Persegi)
                                    </button>
                                    <button type="button" @click="setAspectRatio(NaN)"
                                            class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition"
                                            :class="isNaN(currentAspectRatio) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'">
                                        Bebas
                                    </button>
                                </div>

                                <!-- Alat Putar & Zoom -->
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="zoom(0.1)" title="Perbesar" class="p-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    </button>
                                    <button type="button" @click="zoom(-0.1)" title="Perkecil" class="p-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                    </button>
                                    <button type="button" @click="rotate(-90)" title="Putar Kiri 90°" class="p-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2m-15-7l4-4m-4 4l4 4"/></svg>
                                    </button>
                                    <button type="button" @click="rotate(90)" title="Putar Kanan 90°" class="p-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10H11a5 5 0 00-5 5v2m15-7l-4-4m4 4l-4 4"/></svg>
                                    </button>
                                    <button type="button" @click="resetCrop()" title="Kembalikan Awal" class="px-2.5 py-1 text-xs font-semibold rounded-lg border border-gray-300 hover:bg-gray-100 text-gray-700">
                                        Reset
                                    </button>
                                </div>
                            </div>

                            <!-- Baris 2: Tombol Batal & Terapkan -->
                            <div class="pt-2 border-t border-gray-100 flex items-center justify-end gap-2.5">
                                <button type="button" @click="closeCropper()"
                                        class="px-4 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-300 rounded-xl transition shadow-2xs">
                                    Batal
                                </button>
                                <button type="button" @click="applyCrop()"
                                        class="px-5 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl shadow-2xs transition flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Terapkan Potongan</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div x-data="pengumumanEditor(@js(old('isi', $pengumuman->isi)))" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="isi" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                        Isi Pengumuman <span class="text-rose-500">*</span>
                    </label>

                    <!-- Toggle Mode: Tulis vs Pratinjau -->
                    <div class="flex items-center gap-1 bg-gray-100 p-0.5 rounded-xl border border-gray-200">
                        <button type="button" @click="mode = 'write'"
                                :class="mode === 'write' ? 'bg-white text-emerald-800 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                                class="px-3 py-1 rounded-lg text-xs transition flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            <span>Tulis</span>
                        </button>
                        <button type="button" @click="mode = 'preview'"
                                :class="mode === 'preview' ? 'bg-white text-emerald-800 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900 font-semibold'"
                                class="px-3 py-1 rounded-lg text-xs transition flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Pratinjau Hasil</span>
                        </button>
                    </div>
                </div>

                <!-- Toolbar Format Cepat -->
                <div x-show="mode === 'write'" class="flex flex-wrap items-center gap-1.5 bg-gray-50 p-2 rounded-xl border border-gray-200">
                    <button type="button" @mousedown.prevent @click="applyFormat('bold')" title="Tebal (Ctrl+B)"
                            class="px-2.5 py-1 text-xs font-black text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        B
                    </button>
                    <button type="button" @mousedown.prevent @click="applyFormat('italic')" title="Miring (Ctrl+I)"
                            class="px-2.5 py-1 text-xs font-serif italic font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        I
                    </button>
                    <button type="button" @mousedown.prevent @click="applyFormat('underline')" title="Garis Bawah (Ctrl+U)"
                            class="px-2.5 py-1 text-xs underline font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        U
                    </button>
                    <div class="h-4 w-px bg-gray-300 mx-1"></div>
                    <!-- Tombol Perataan Teks (Icon SVG Murni, Tanpa Emoji) -->
                    <button type="button" @mousedown.prevent @click="applyAlign('left')" title="Rata Kiri (Ctrl+Shift+L)"
                            class="inline-flex items-center justify-center p-1.5 text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14"/></svg>
                    </button>
                    <button type="button" @mousedown.prevent @click="applyAlign('center')" title="Rata Tengah (Ctrl+Shift+E)"
                            class="inline-flex items-center justify-center p-1.5 text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M5 18h14"/></svg>
                    </button>
                    <button type="button" @mousedown.prevent @click="applyAlign('right')" title="Rata Kanan (Ctrl+Shift+R)"
                            class="inline-flex items-center justify-center p-1.5 text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M10 12h10M6 18h14"/></svg>
                    </button>
                    <button type="button" @mousedown.prevent @click="applyAlign('justify')" title="Rata Kiri-Kanan / Justify (Ctrl+Shift+J)"
                            class="inline-flex items-center justify-center p-1.5 text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="h-4 w-px bg-gray-300 mx-1"></div>
                    <!-- Tombol Teks Arab (RTL & Kaligrafi Santri) -->
                    <button type="button" @mousedown.prevent @click="applyArab()" title="Teks Arab RTL (Ctrl+Shift+A)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 5v14M16 19l4-10 4 10M17.5 15h5"/></svg>
                        <span>ع Arab</span>
                    </button>
                    <div class="h-4 w-px bg-gray-300 mx-1"></div>
                    <button type="button" @mousedown.prevent @click="insertTab()" title="Indentasi Paragraf (Tab)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-mono font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        <span>⇥ Tab</span>
                    </button>
                    <button type="button" @mousedown.prevent @click="applyList('bullet')" title="Daftar Poin"
                            class="px-2.5 py-1 text-xs font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        • Poin
                    </button>
                    <button type="button" @mousedown.prevent @click="applyList('number')" title="Daftar Nomor"
                            class="px-2.5 py-1 text-xs font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        1. Nomor
                    </button>
                    <button type="button" @mousedown.prevent @click="applyFormat('quote')" title="Kutipan Maklumat"
                            class="px-2.5 py-1 text-xs font-bold text-gray-700 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg border border-gray-200 bg-white transition shadow-2xs">
                        Kutipan
                    </button>
                    <div class="h-4 w-px bg-gray-300 mx-1"></div>
                    <button type="button" @mousedown.prevent @click="clearFormatting()" title="Hapus Format Seleksi"
                            class="px-2.5 py-1 text-xs text-rose-700 hover:bg-rose-50 rounded-lg border border-rose-200 bg-white transition shadow-2xs">
                        Bersihkan
                    </button>
                </div>

                <!-- Mode Tulis -->
                <div x-show="mode === 'write'" class="space-y-1.5">
                    <textarea
                        x-ref="editor"
                        name="isi"
                        id="isi"
                        dir="auto"
                        rows="9"
                        required
                        x-model="content"
                        @keydown="handleKeyDown($event)"
                        placeholder="Tuliskan isi pengumuman secara rinci... Mendukung pintasan keyboard: Ctrl+B (Tebal), Ctrl+I (Miring), Ctrl+U (Garis Bawah), Ctrl+Shift+A (Arab), Ctrl+Shift+L (Kiri), Ctrl+Shift+E (Tengah), Ctrl+Shift+R (Kanan), Ctrl+Shift+J (Justify), dan Tab."
                        class="w-full rounded-xl border-gray-300 text-sm focus:ring-emerald-500 focus:border-emerald-500 leading-relaxed font-sans placeholder:text-gray-400"
                    ></textarea>

                    <!-- Bar Pintasan Keyboard Laptop -->
                    <div class="flex items-center justify-between flex-wrap gap-2 text-[11px] text-gray-500 bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-200/80">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-gray-700 inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                                Pintasan Keyboard:
                            </span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>B</kbd> Tebal</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>I</kbd> Miring</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>U</kbd> Garis Bawah</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>A</kbd> Arab</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>L</kbd> Kiri</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>E</kbd> Tengah</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>R</kbd> Kanan</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>J</kbd> Justify</span>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-gray-700 font-semibold"><kbd>Tab</kbd> Indentasi</span>
                        </div>
                        <div class="font-mono text-gray-400" x-text="content.length + ' karakter'"></div>
                    </div>
                </div>

                <!-- Mode Pratinjau -->
                <div x-show="mode === 'preview'" class="p-6 bg-gray-50/70 rounded-xl border border-gray-200 min-h-[220px]">
                    <div class="text-xs uppercase tracking-wider font-bold text-gray-400 mb-2">Pratinjau Tampilan Isi Warta:</div>
                    <div class="text-gray-800 text-sm leading-relaxed" x-html="renderPreview(content)"></div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_pinned" value="1" {{ old('is_pinned', $pengumuman->is_pinned) ? 'checked' : '' }} class="rounded text-[#157347] focus:ring-[#157347] h-4 w-4">
                    <div>
                        <span class="text-sm font-bold text-slate-800 inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                            <span>Sematkan Pengumuman Ini (Pinned)</span>
                        </span>
                        <p class="text-xs text-slate-500">Pengumuman akan selalu tampil di baris teratas daftar.</p>
                    </div>
                </label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.pengumuman.index') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 transition shadow-xs">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-[#157347] hover:bg-[#115e3a] shadow-sm transition">
                    Perbarui Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/cropperjs/cropper.min.js') }}"></script>
<script>
function pengumumanEditCropper(config = {}) {
    return {
        previewUrl: config.initialPreview || null,
        originalImageSrc: null,
        cropperModalOpen: false,
        cropper: null,
        currentAspectRatio: 16 / 9,
        fileName: '',
        fileSizeText: '',
        isNewFile: false,

        onFileSelect(e) {
            const file = e.target.files[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                alert('Silakan pilih berkas gambar (JPG, PNG, atau WEBP).');
                return;
            }

            this.fileName = file.name;
            const reader = new FileReader();
            reader.onload = (event) => {
                this.originalImageSrc = event.target.result;
                this.openCropper();
            };
            reader.readAsDataURL(file);
        },

        openCropper() {
            if (!this.originalImageSrc) return;
            this.cropperModalOpen = true;
            this.$nextTick(() => {
                const imgElement = this.$refs.cropperImage;
                if (!imgElement) return;

                if (this.cropper) {
                    this.cropper.destroy();
                }

                imgElement.src = this.originalImageSrc;
                this.cropper = new Cropper(imgElement, {
                    aspectRatio: this.currentAspectRatio,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.95,
                    responsive: true,
                    restore: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                });
            });
        },

        setAspectRatio(ratio) {
            this.currentAspectRatio = ratio;
            if (this.cropper) {
                this.cropper.setAspectRatio(ratio);
            }
        },

        zoom(delta) {
            if (this.cropper) {
                this.cropper.zoom(delta);
            }
        },

        rotate(deg) {
            if (this.cropper) {
                this.cropper.rotate(deg);
            }
        },

        resetCrop() {
            if (this.cropper) {
                this.cropper.reset();
            }
        },

        closeCropper() {
            this.cropperModalOpen = false;
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
        },

        applyCrop() {
            if (!this.cropper) {
                this.closeCropper();
                return;
            }

            const canvas = this.cropper.getCroppedCanvas({
                maxWidth: 1600,
                maxHeight: 1200,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });

            if (!canvas) {
                this.closeCropper();
                return;
            }

            canvas.toBlob((blob) => {
                if (!blob) {
                    this.closeCropper();
                    return;
                }

                const baseName = (this.fileName || 'banner').replace(/\.[^/.]+$/, '');
                const finalFile = new File([blob], baseName + '-cropped.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now()
                });

                const dt = new DataTransfer();
                dt.items.add(finalFile);
                const fileInput = document.getElementById('gambar');
                if (fileInput) {
                    fileInput.files = dt.files;
                }

                const hapusGambarInput = document.getElementById('hapus_gambar');
                if (hapusGambarInput) {
                    hapusGambarInput.value = '0';
                }

                this.isNewFile = true;
                this.previewUrl = canvas.toDataURL('image/jpeg', 0.9);
                this.fileSizeText = (blob.size / 1024).toFixed(1) + ' KB';
                this.closeCropper();
            }, 'image/jpeg', 0.88);
        },

        removeImage() {
            this.previewUrl = null;
            this.originalImageSrc = null;
            this.fileSizeText = '';
            this.isNewFile = false;
            const fileInput = document.getElementById('gambar');
            if (fileInput) {
                fileInput.value = '';
            }
            const hapusGambarInput = document.getElementById('hapus_gambar');
            if (hapusGambarInput) {
                hapusGambarInput.value = '1';
            }
        }
    };
}

function pengumumanEditor(initialValue = '') {
    return {
        mode: 'write',
        content: initialValue,

        // Kunci posisi gulir (scroll lock) & fokus tanpa melempar layar ke akhir kalimat
        updateEditor(newText, selStart, selEnd, savedScrollTop) {
            const textarea = this.$refs.editor;
            if (!textarea) return;

            this.content = newText;
            textarea.value = newText;

            const restore = () => {
                textarea.focus({ preventScroll: true });
                if (typeof selStart === 'number' && typeof selEnd === 'number') {
                    textarea.setSelectionRange(selStart, selEnd);
                }
                if (typeof savedScrollTop === 'number') {
                    textarea.scrollTop = savedScrollTop;
                }
            };

            restore();
            this.$nextTick(() => {
                restore();
                requestAnimationFrame(restore);
            });
        },

        handleKeyDown(e) {
            const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
            const isModifier = isMac ? e.metaKey : e.ctrlKey;

            // Shortcuts Perataan Teks & Arab (Ctrl+Shift+...)
            if (isModifier && e.shiftKey) {
                const key = e.key.toLowerCase();
                if (key === 'a') {
                    e.preventDefault();
                    this.applyArab();
                    return;
                }
                if (key === 'l') {
                    e.preventDefault();
                    this.applyAlign('left');
                    return;
                }
                if (key === 'e') {
                    e.preventDefault();
                    this.applyAlign('center');
                    return;
                }
                if (key === 'r') {
                    e.preventDefault();
                    this.applyAlign('right');
                    return;
                }
                if (key === 'j') {
                    e.preventDefault();
                    this.applyAlign('justify');
                    return;
                }
            }

            // Ctrl+B: Tebal
            if (isModifier && (e.key === 'b' || e.key === 'B')) {
                e.preventDefault();
                this.applyFormat('bold');
                return;
            }

            // Ctrl+I: Miring
            if (isModifier && (e.key === 'i' || e.key === 'I')) {
                e.preventDefault();
                this.applyFormat('italic');
                return;
            }

            // Ctrl+U: Garis Bawah
            if (isModifier && (e.key === 'u' || e.key === 'U')) {
                e.preventDefault();
                this.applyFormat('underline');
                return;
            }

            // Tab: Indentasi Paragraf / Teks
            if (e.key === 'Tab') {
                e.preventDefault();
                if (e.shiftKey) {
                    this.unindentSelection();
                } else {
                    this.insertTab();
                }
                return;
            }

            // Shift+Enter: Baris baru mulus
            if (e.key === 'Enter' && e.shiftKey) {
                return;
            }
        },

        applyArab() {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;
            const selected = text.substring(start, end);

            const prefix = '[arab]';
            const suffix = '[/arab]';
            const sample = 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ';

            if (selected && selected.startsWith(prefix) && selected.endsWith(suffix)) {
                const unwrapped = selected.substring(prefix.length, selected.length - suffix.length);
                const newText = text.substring(0, start) + unwrapped + text.substring(end);
                this.updateEditor(newText, start, start + unwrapped.length, savedScrollTop);
                return;
            }

            const replacement = selected ? (prefix + selected + suffix) : (prefix + sample + suffix);
            const newText = text.substring(0, start) + replacement + text.substring(end);
            const selStart = selected ? start + prefix.length : start + prefix.length;
            const selEnd = selected ? end + prefix.length : start + prefix.length + sample.length;

            this.updateEditor(newText, selStart, selEnd, savedScrollTop);
        },

        applyAlign(type) {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;
            const selected = text.substring(start, end);

            const prefix = `[${type}]`;
            const suffix = `[/${type}]`;
            const sample = 'teks perataan';

            // Bersihkan tag perataan lain jika sudah ada
            const alignTags = ['left', 'center', 'right', 'justify'];
            let currentText = selected;
            let hadSameTag = false;

            if (currentText) {
                alignTags.forEach(tag => {
                    const p = `[${tag}]`;
                    const s = `[/${tag}]`;
                    if (currentText.startsWith(p) && currentText.endsWith(s)) {
                        if (tag === type) hadSameTag = true;
                        currentText = currentText.substring(p.length, currentText.length - s.length);
                    }
                });
            }

            // Toggle: jika tag yang sama sudah membungkus, hapus pembungkusnya
            if (hadSameTag) {
                const newText = text.substring(0, start) + currentText + text.substring(end);
                this.updateEditor(newText, start, start + currentText.length, savedScrollTop);
                return;
            }

            const replacement = currentText ? (prefix + currentText + suffix) : (prefix + sample + suffix);
            const newText = text.substring(0, start) + replacement + text.substring(end);
            const selStart = currentText ? start + prefix.length : start + prefix.length;
            const selEnd = currentText ? end + prefix.length : start + prefix.length + sample.length;

            this.updateEditor(newText, selStart, selEnd, savedScrollTop);
        },

        applyFormat(type) {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;
            const selected = text.substring(start, end);

            let prefix = '', suffix = '', sample = '';
            if (type === 'bold') {
                prefix = '**'; suffix = '**'; sample = 'teks tebal';
            } else if (type === 'italic') {
                prefix = '*'; suffix = '*'; sample = 'teks miring';
            } else if (type === 'underline') {
                prefix = '<u>'; suffix = '</u>'; sample = 'teks garis bawah';
            } else if (type === 'quote') {
                prefix = '> '; suffix = ''; sample = 'kutipan maklumat';
            }

            // Toggle format jika sudah ada
            if (selected && selected.startsWith(prefix) && selected.endsWith(suffix) && prefix.length > 0) {
                const unwrapped = selected.substring(prefix.length, selected.length - suffix.length);
                const newText = text.substring(0, start) + unwrapped + text.substring(end);
                this.updateEditor(newText, start, start + unwrapped.length, savedScrollTop);
                return;
            }

            const replacement = selected ? (prefix + selected + suffix) : (prefix + sample + suffix);
            const newText = text.substring(0, start) + replacement + text.substring(end);
            const selStart = selected ? start + prefix.length : start + prefix.length;
            const selEnd = selected ? end + prefix.length : start + prefix.length + sample.length;

            this.updateEditor(newText, selStart, selEnd, savedScrollTop);
        },

        insertTab() {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;

            if (start === end) {
                const tabStr = '\t';
                const newText = text.substring(0, start) + tabStr + text.substring(end);
                this.updateEditor(newText, start + tabStr.length, start + tabStr.length, savedScrollTop);
            } else {
                const lines = text.substring(start, end).split('\n');
                const indented = lines.map(line => '\t' + line).join('\n');
                const newText = text.substring(0, start) + indented + text.substring(end);
                this.updateEditor(newText, start, start + indented.length, savedScrollTop);
            }
        },

        unindentSelection() {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;

            const selected = text.substring(start, end);
            const lines = selected.split('\n');
            let removedCount = 0;
            const unindented = lines.map(line => {
                if (line.startsWith('\t')) {
                    removedCount += 1;
                    return line.substring(1);
                } else if (line.startsWith('    ')) {
                    removedCount += 4;
                    return line.substring(4);
                }
                return line;
            }).join('\n');

            const newText = text.substring(0, start) + unindented + text.substring(end);
            this.updateEditor(newText, start, Math.max(start, end - removedCount), savedScrollTop);
        },

        applyList(type) {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;
            const selected = text.substring(start, end) || 'Daftar butir maklumat';

            const lines = selected.split('\n');
            const formatted = lines.map((line, idx) => {
                const cleanLine = line.replace(/^([•\-\*]|\d+\.)\s*/, '');
                const prefix = type === 'bullet' ? '• ' : `${idx + 1}. `;
                return prefix + cleanLine;
            }).join('\n');

            const newText = text.substring(0, start) + formatted + text.substring(end);
            this.updateEditor(newText, start, start + formatted.length, savedScrollTop);
        },

        clearFormatting() {
            const textarea = this.$refs.editor;
            if (!textarea) return;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const text = this.content;
            const selected = text.substring(start, end);
            if (!selected) return;

            const cleaned = selected
                .replace(/\*\*(.*?)\*\*/g, '$1')
                .replace(/\*(.*?)\*/g, '$1')
                .replace(/<u>(.*?)<\/u>/gi, '$1')
                .replace(/<b>(.*?)<\/b>/gi, '$1')
                .replace(/<i>(.*?)<\/i>/gi, '$1')
                .replace(/\[arab\](.*?)\[\/arab\]/gis, '$1')
                .replace(/\[(left|center|right|justify)\](.*?)\[\/\1\]/gis, '$2');

            const newText = text.substring(0, start) + cleaned + text.substring(end);
            this.updateEditor(newText, start, start + cleaned.length, savedScrollTop);
        },

        renderPreview(raw) {
            if (!raw || !raw.trim()) {
                return '<span class="text-gray-400 italic">Isi pengumuman masih kosong... Tuliskan sesuatu untuk melihat pratinjau.</span>';
            }
            let escaped = raw
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            escaped = escaped
                .replace(/&lt;u&gt;/gi, '<u>')
                .replace(/&lt;\/u&gt;/gi, '</u>')
                .replace(/&lt;b&gt;/gi, '<b>')
                .replace(/&lt;\/b&gt;/gi, '</b>')
                .replace(/&lt;strong&gt;/gi, '<strong>')
                .replace(/&lt;\/strong&gt;/gi, '</strong>')
                .replace(/&lt;i&gt;/gi, '<i>')
                .replace(/&lt;\/i&gt;/gi, '</i>')
                .replace(/&lt;em&gt;/gi, '<em>')
                .replace(/&lt;\/em&gt;/gi, '</em>');

            // Format tag khusus [arab]...[/arab]
            escaped = escaped.replace(/\[arab\](.*?)\[\/arab\]/gis, '<div dir="rtl" class="text-right font-arabic text-[1.08rem] sm:text-[1.12rem] leading-relaxed my-2 text-slate-900">$1</div>');

            // Format perataan teks [center], [right], [left], [justify]
            escaped = escaped.replace(/\[(center|right|left|justify)\](.*?)\[\/\1\]/gis, (m, align, content) => {
                const isArabic = /[\u0600-\u06FF]/.test(content);
                const classes = `text-${align} my-1.5` + (isArabic ? ' font-arabic text-[1.08rem] sm:text-[1.12rem] leading-relaxed' : '');
                return `<div ${isArabic ? 'dir="rtl" ' : ''}class="${classes}">${content}</div>`;
            });

            // Tab -> non-breaking spaces
            escaped = escaped.replace(/\t/g, '&nbsp;&nbsp;&nbsp;&nbsp;');

            // Tebal **text**
            escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');

            // Miring *text*
            escaped = escaped.replace(/(?<!\*)\*(?!\*)(.*?)(?<!\*)\*(?!\*)/g, '<em>$1</em>');

            // Kutipan > text
            escaped = escaped.replace(/^&gt;\s*(.*)$/gm, '<blockquote class="border-l-4 border-emerald-500 pl-3 my-2 italic text-gray-700 bg-emerald-50/50 py-1 rounded-r">$1</blockquote>');

            // Deteksi otomatis baris yang diawali teks Arab
            const lines = escaped.split('\n');
            const processedLines = lines.map(line => {
                const trimmed = line.trim();
                if (trimmed !== '' && /^[\u0600-\u06FF]/.test(trimmed) && !/^\s*<(div|blockquote)\b/i.test(trimmed)) {
                    return `<div dir="rtl" class="text-right font-arabic text-[1.08rem] sm:text-[1.12rem] leading-relaxed my-1.5 text-slate-900">${line}</div>`;
                }
                return line;
            });
            escaped = processedLines.join('\n');

            let html = escaped.replace(/\n/g, '<br>');
            html = html.replace(/(<div[^>]*>)\s*<br\s*\/?>/gi, '$1');
            html = html.replace(/<br\s*\/?>\s*(<\/div>)/gi, '$1');
            html = html.replace(/(<\/div>)\s*<br\s*\/?>/gi, '$1');
            return html;
        }
    };
}
</script>
@endpush
