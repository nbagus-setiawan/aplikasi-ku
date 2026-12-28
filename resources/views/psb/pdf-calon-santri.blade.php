<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Calon Santri Baru (PSB Online)</title>
    <style>
        @page { margin: 1.4cm 1cm 1.2cm 1cm; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #1a1a1a;
            line-height: 1.35;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-yayasan {
            font-size: 10.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header h1 {
            font-size: 14.5pt;
            margin: 2px 0;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .header p {
            margin: 2px 0 0 0;
            font-size: 8.5pt;
            color: #333;
        }
        .title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            margin: 8px 0 8px 0;
            text-decoration: underline;
            letter-spacing: 0.4px;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        table.meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.3pt;
        }
        table.data th, table.data td {
            border: 1px solid #444;
            padding: 5px 6px;
            vertical-align: top;
        }
        table.data th {
            background-color: #e9f2ed;
            color: #0f3d21;
            text-align: center;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mono { font-family: monospace; }
        .badge-status {
            font-weight: bold;
            font-size: 8pt;
        }
        .footer-ttd {
            margin-top: 22px;
            float: right;
            width: 240px;
            text-align: center;
            font-size: 9pt;
        }
        .ttd-space { height: 50px; }
        .clear-float { clear: both; }
        @if(!empty($isHtmlPrint))
        body {
            background: #eef3f0;
            margin: 0;
            padding: 16px 16px 40px 16px;
        }
        .print-toolbar {
            max-width: 1050px;
            margin: 0 auto 14px auto;
            background: #0f5132;
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 8px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 14px rgba(15, 81, 50, 0.25);
        }
        .print-toolbar-title {
            font-size: 10pt;
            font-weight: bold;
            margin: 0;
        }
        .print-toolbar-sub {
            font-size: 8pt;
            color: #d1e7dd;
            margin: 2px 0 0 0;
        }
        .print-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print-primary {
            background: #f2c14e;
            color: #0f3d21;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 9pt;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-print-secondary {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.28);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 9pt;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }
        .print-sheet {
            max-width: 1050px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 32px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            box-sizing: border-box;
        }
        @endif
        @media print {
            .no-print { display: none !important; }
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .print-sheet {
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    @php
        $kopGambar = $kopGambar ?? null;
        $pakaiKopGambar = ($pengaturans['kop_tipe'] ?? 'teks') === 'gambar' && !empty($kopGambar);

        $statusCalon = $statusCalon ?? 'diterima';
        $labelStatus = match ($statusCalon) {
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'menunggu' => 'Menunggu Verifikasi',
            'semua' => 'Semua Status',
            default => ucfirst((string) $statusCalon),
        };

        $jenjangTeks = !empty($jenjangFilter ?? null)
            ? $jenjangFilter
            : (isset($request) && $request->filled('jenjang') ? $request->input('jenjang') : 'Semua Jenjang');
        $jkTeks = !empty($jenisKelaminFilter ?? null)
            ? $jenisKelaminFilter
            : (isset($request) && $request->filled('jenis_kelamin') ? $request->input('jenis_kelamin') : 'Semua Jenis Kelamin');
    @endphp

    @if(!empty($isHtmlPrint))
        <div class="print-toolbar no-print">
            <div>
                <p class="print-toolbar-title">Pratinjau Cetak Daftar Calon Santri Baru (PSB Online)</p>
                <p class="print-toolbar-sub">Gunakan tombol Cetak / Simpan PDF atau Ctrl+P pada browser Anda.</p>
            </div>
            <div class="print-toolbar-actions">
                <button type="button" onclick="window.print()" class="btn-print-primary">
                    Cetak / Simpan PDF
                </button>
                <button type="button"
                        onclick="window.close(); if (!window.closed) { window.location.href = '{{ route('admin.psb.index', ['tab' => 'calon_santri']) }}'; }"
                        class="btn-print-secondary">
                    Tutup / Kembali
                </button>
            </div>
        </div>
        <div class="print-sheet">
    @endif

    @if($pakaiKopGambar)
        <div class="header" style="border-bottom: none; padding-bottom: 4px;">
            <img src="{{ $kopGambar }}" alt="Kop Lembaga" style="width: 100%; height: auto; max-height: 110px;">
        </div>
    @else
        <div class="header">
            <div class="header-yayasan">
                {{ $pengaturans['kop_yayasan'] ?? 'YAYASAN PONDOK PESANTREN SALAFIYAH AL-FALAH' }}
            </div>
            <h1>
                {{ $pengaturans['kop_nama'] ?? ($pengaturans['nama_lembaga'] ?? 'PONDOK PESANTREN AL-FALAH PUTAK') }}
            </h1>
            <p>
                {{ $pengaturans['kop_alamat'] ?? ($pengaturans['alamat'] ?? 'Dusun II Ds. Putak Kec. Gelumbang Kab. Muara Enim Sumatera Selatan Kode Pos 31171') }}
            </p>
            <p>
                {{ $pengaturans['kop_kontak'] ?? ('Telepon: ' . ($pengaturans['telepon'] ?? '0821-1870-2717')) }}
            </p>
        </div>
    @endif

    <div class="title">DAFTAR CALON SANTRI BARU (PSB ONLINE)</div>

    <table class="meta-table">
        <tr>
            <td style="width: 13%;"><strong>Periode</strong></td>
            <td style="width: 37%;">: {{ $periode ? $periode->nama_periode : 'Semua Periode' }}</td>
            <td style="width: 15%;"><strong>Status Filter</strong></td>
            <td style="width: 35%;">: {{ $labelStatus }}</td>
        </tr>
        <tr>
            <td><strong>Jenjang</strong></td>
            <td>: {{ $jenjangTeks }}</td>
            <td><strong>Jenis Kelamin</strong></td>
            <td>: {{ $jkTeks }}</td>
        </tr>
        <tr>
            <td><strong>Tanggal Cetak</strong></td>
            <td>: {{ date('d-m-Y H:i') }} WIB</td>
            <td><strong>Total Data</strong></td>
            <td>: {{ $calonSantris->count() }} Calon Santri</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 92px;">Kode PSB</th>
                <th>Nama Lengkap</th>
                <th style="width: 62px;">JK</th>
                <th style="width: 95px;">Jenjang</th>
                <th style="width: 105px;">NIK</th>
                <th style="width: 135px;">Tempat, Tanggal Lahir</th>
                <th>Orang Tua &amp; No. HP</th>
                <th style="width: 72px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($calonSantris as $index => $cs)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center mono"><strong>{{ $cs->kode_pendaftaran }}</strong></td>
                    <td><strong>{{ $cs->nama_lengkap }}</strong></td>
                    <td class="text-center">{{ $cs->jenis_kelamin }}</td>
                    <td class="text-center">{{ $cs->jenjang }}</td>
                    <td class="text-center mono">{{ $cs->nik }}</td>
                    <td>{{ $cs->tempat_lahir ?: '-' }}, {{ $cs->tanggal_lahir_formatted }}</td>
                    <td>
                        {{ $cs->nama_ayah }} / {{ $cs->nama_ibu }}<br>
                        <span style="color: #444;">HP: {{ $cs->no_hp_ortu }}</span>
                    </td>
                    <td class="text-center badge-status">{{ $cs->statusLabel() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 16px;">Tidak ada data calon santri sesuai filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-ttd">
        <p>Putak, {{ date('d-m-Y') }}<br>Sekretariat Pondok,</p>
        <div class="ttd-space"></div>
        @if(!empty($pengaturans['nama_sekretaris']))
            <p><strong><u>{{ $pengaturans['nama_sekretaris'] }}</u></strong>
            @if(!empty($pengaturans['niy_sekretaris']))
                <br><span style="font-size: 8pt;">NIY. {{ $pengaturans['niy_sekretaris'] }}</span>
            @endif
            </p>
        @else
            <p><strong>( _______________________ )</strong></p>
        @endif
    </div>
    <div class="clear-float"></div>

    @if(!empty($isHtmlPrint))
        </div>
    @endif
</body>
</html>
