<x-app-layout>
    @section('title', 'Ubah Agenda Kegiatan')

    <div class="space-y-6 pb-12">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1.5 font-medium">
                    <span>Agenda & Arsip</span>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.agenda.index') }}" class="hover:text-[#157347] transition">Agenda Kegiatan</a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.agenda.show', $agenda) }}" class="hover:text-[#157347] transition truncate max-w-xs">{{ $agenda->judul }}</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#157347] font-semibold">Ubah Agenda</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Perbarui Agenda Kegiatan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Ubah jadwal pelaksanaan, status acara, lokasi, atau penanggung jawab.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.agenda.show', $agenda) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-2xs transition active:scale-95">
                    <span>Lihat Detail</span>
                </a>
                <a href="{{ route('admin.agenda.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl border border-slate-200 shadow-2xs transition active:scale-95">
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-xl border border-slate-100 overflow-hidden" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); border-top: 3px solid #157347;">
            <div class="p-6 sm:p-7 border-b border-slate-100 bg-slate-50/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#157347] border border-emerald-100 flex items-center justify-center font-bold shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Perbarui Jadwal & Penanggung Jawab</h2>
                        <p class="text-xs text-slate-500">Sesuaikan waktu dan rincian agenda pondok pesantren.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.agenda.update', $agenda) }}" class="p-6 sm:p-8 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Judul Agenda -->
                    <div class="sm:col-span-2">
                        <label for="judul" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Judul Agenda Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="judul" id="judul" value="{{ old('judul', $agenda->judul) }}" required
                               class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs font-semibold text-slate-900 transition" />
                        @error('judul')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Waktu Mulai -->
                    <div>
                        <label for="mulai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Waktu Mulai <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" name="mulai" id="mulai"
                               value="{{ old('mulai', $agenda->mulai ? $agenda->mulai->format('Y-m-d\TH:i') : '') }}" required
                               class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs tabular-nums transition" />
                        @error('mulai')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Waktu Selesai -->
                    <div>
                        <label for="selesai" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Waktu Selesai <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" name="selesai" id="selesai"
                               value="{{ old('selesai', $agenda->selesai ? $agenda->selesai->format('Y-m-d\TH:i') : '') }}" required
                               class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs tabular-nums transition" />
                        @error('selesai')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Lokasi -->
                    <div>
                        <label for="lokasi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Lokasi / Tempat Acara <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="lokasi" id="lokasi" value="{{ old('lokasi', $agenda->lokasi) }}" required
                               class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs transition" />
                        @error('lokasi')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Penanggung Jawab (PJ) -->
                    <div>
                        <label for="pj_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Penanggung Jawab (PJ Pengurus)
                        </label>
                        <select name="pj_id" id="pj_id"
                                class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs font-medium transition">
                            <option value="">-- Pilih Penanggung Jawab (Opsional) --</option>
                            @foreach ($pengurusList as $pengurus)
                                <option value="{{ $pengurus->id }}" {{ old('pj_id', $agenda->pj_id) == $pengurus->id ? 'selected' : '' }}>
                                    {{ $pengurus->nama }} ({{ $pengurus->jabatan }})
                                </option>
                            @endforeach
                        </select>
                        @error('pj_id')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="sm:col-span-2">
                        <label for="status" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Status Agenda <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" id="status" required
                                class="w-full sm:w-64 text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs font-medium transition">
                            <option value="rencana" {{ old('status', $agenda->status) === 'rencana' ? 'selected' : '' }}>Rencana</option>
                            <option value="berjalan" {{ old('status', $agenda->status) === 'berjalan' ? 'selected' : '' }}>Sedang Berjalan</option>
                            <option value="selesai" {{ old('status', $agenda->status) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="batal" {{ old('status', $agenda->status) === 'batal' ? 'selected' : '' }}>Batal</option>
                        </select>
                        @error('status')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Deskripsi -->
                    <div class="sm:col-span-2">
                        <label for="deskripsi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Keterangan / Deskripsi Kegiatan
                        </label>
                        <textarea name="deskripsi" id="deskripsi" rows="4"
                                  class="w-full text-sm rounded-xl bg-slate-50/70 focus:bg-white border-slate-200 focus:border-[#157347] focus:ring-[#157347] shadow-2xs leading-relaxed transition">{{ old('deskripsi', $agenda->deskripsi) }}</textarea>
                        @error('deskripsi')
                            <p class="text-rose-500 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-6 border-t border-slate-100">
                    <a href="{{ route('admin.agenda.show', $agenda) }}"
                       class="px-5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl transition text-center shadow-2xs">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[#157347] hover:bg-[#115e3a] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm active:scale-[0.98] transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
