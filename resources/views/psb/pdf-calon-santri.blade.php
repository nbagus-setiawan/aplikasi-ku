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
    </style>
</head>
<body>
    @php
        $kopGambarPath = !empty($pengaturans['kop_gambar']) ? public_path('storage/' . $pengaturans['kop_gambar']) : null;
        $pakaiKopGambar = ($pengaturans['kop_tipe'] ?? 'teks') === 'gambar' && $kopGambarPath && file_exists($kopGambarPath);

        $labelStatus = match ($statusCalon) {
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'menunggu' => 'Menunggu Verifikasi',
            'semua' => 'Semua Status',
            default => ucfirst((string) $statusCalon),
        };
    @endphp

    @if($pakaiKopGambar)
        <div class="header" style="border-bottom: none; padding-bottom: 4px;">
            <img src="{{ $kopGambarPath }}" alt="Kop Lembaga" style="width: 100%; max-height: 110px; object-fit: contain;">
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
            <td>: {{ $request->filled('jenjang') ? $request->input('jenjang') : 'Semua Jenjang' }}</td>
            <td><strong>Jenis Kelamin</strong></td>
            <td>: {{ $request->filled('jenis_kelamin') ? $request->input('jenis_kelamin') : 'Semua Jenis Kelamin' }}</td>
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
</body>
</html>
