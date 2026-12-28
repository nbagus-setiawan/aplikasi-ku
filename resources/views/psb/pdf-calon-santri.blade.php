<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Calon Santri Baru - Pondok Pesantren Al-Falah Putak</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.3cm 1.1cm 1.2cm 1.1cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat 3 Kolom DomPDF-Safe */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo-cell {
            width: 90px;
            vertical-align: middle;
            text-align: left;
            padding: 0;
        }
        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
            padding: 0 8px;
        }
        .kop-spacer-cell {
            width: 90px;
            padding: 0;
        }
        .kop-yayasan {
            font-size: 10.5pt;
            font-weight: bold;
            color: #157347;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.2;
        }
        .kop-nama {
            font-size: 17pt;
            font-weight: bold;
            color: #0f3d21;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 2px 0 3px 0;
            line-height: 1.15;
        }
        .kop-alamat {
            font-size: 8.5pt;
            color: #334155;
            margin: 0;
            line-height: 1.3;
        }
        .kop-kontak {
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            margin: 2px 0 0 0;
            line-height: 1.3;
        }
        .kop-line-1 {
            border-top: 2.5pt solid #0f5132;
            margin-top: 8px;
            margin-bottom: 2.5pt;
        }
        .kop-line-2 {
            border-top: 0.9pt solid #157347;
            margin-bottom: 14px;
        }

        /* Judul Ringkas */
        .title-wrap {
            text-align: center;
            margin: 0 0 14px 0;
        }
        .doc-title {
            display: inline-block;
            font-size: 12.5pt;
            font-weight: bold;
            color: #0f3d21;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1.5pt solid #0f5132;
            padding-bottom: 2px;
        }
        .doc-subtitle {
            font-size: 9.5pt;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-top: 5px;
        }

        /* Tabel Data 9 Kolom */
        table.data {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8.1pt;
        }
        table.data thead {
            display: table-header-group;
        }
        table.data tbody tr {
            page-break-inside: avoid;
        }
        table.data th {
            background-color: #0f5132;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 7.7pt;
            letter-spacing: 0.3px;
            padding: 7px 5px;
            border: 0.6pt solid #0f5132;
            vertical-align: middle;
        }
        table.data td {
            border: 0.6pt solid #cbd5e1;
            padding: 6px 6px;
            vertical-align: middle;
            color: #1e293b;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.data tbody tr:nth-child(even) td {
            background-color: #f4f8f6;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .nowrap { white-space: nowrap; }
        .kode-psb {
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
            color: #0f5132;
            white-space: nowrap;
        }
        .nama-santri {
            font-weight: bold;
            color: #0f172a;
        }
        .jenjang-cell {
            font-weight: bold;
            color: #334155;
            text-align: center;
        }
        .ortu-label {
            color: #64748b;
        }

        /* Blok Pengesahan Kanan Bawah */
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .ttd-spacer {
            width: auto;
        }
        .ttd-box {
            width: 240px;
            text-align: center;
            font-size: 8.8pt;
            color: #1e293b;
            vertical-align: top;
        }
        .ttd-space {
            height: 46pt;
        }
        .ttd-name {
            font-weight: bold;
            text-decoration: underline;
            color: #0f172a;
        }
        .ttd-sub {
            font-size: 7.8pt;
            color: #475569;
            margin-top: 2px;
        }

        @if(!empty($isHtmlPrint))
        body {
            background: #eef3f0;
            padding: 18px 18px 42px 18px;
        }
        .print-toolbar {
            max-width: 1120px;
            margin: 0 auto 16px auto;
            background: #0f5132;
            color: #ffffff;
            padding: 11px 18px;
            border-radius: 8px;
            box-shadow: 0 4px 14px rgba(15, 81, 50, 0.24);
        }
        .print-toolbar-table {
            width: 100%;
            border-collapse: collapse;
        }
        .print-toolbar-title {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 0;
            color: #ffffff;
        }
        .print-toolbar-sub {
            font-size: 8.2pt;
            color: #d1e7dd;
            margin: 2px 0 0 0;
        }
        .print-toolbar-actions {
            text-align: right;
            white-space: nowrap;
        }
        .btn-print-primary {
            background: #f2c14e;
            color: #0f3d21;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 9pt;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-print-secondary {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.32);
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 9pt;
            font-weight: bold;
            cursor: pointer;
            margin-left: 8px;
        }
        .print-sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 34px 36px 34px;
            border-radius: 8px;
            box-shadow: 0 4px 22px rgba(15, 23, 42, 0.08);
            box-sizing: border-box;
        }
        @endif

        @media print {
            .no-print {
                display: none !important;
            }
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
        $logoKop = $logoKop ?? null;
        if (empty($logoKop) && (! empty($isHtmlPrint) || extension_loaded('gd')) && file_exists(public_path('images/logo-psb.png'))) {
            $logoRaw = @file_get_contents(public_path('images/logo-psb.png'));
            if ($logoRaw !== false) {
                $logoKop = 'data:image/png;base64,' . base64_encode($logoRaw);
            }
        }

        $judulPeriodeTeks = strtoupper((string) ($judulPeriode ?? ($periode ? $periode->nama_periode : 'Semua Periode')));
    @endphp

    @if(!empty($isHtmlPrint))
        <div class="print-toolbar no-print">
            <table class="print-toolbar-table">
                <tr>
                    <td>
                        <p class="print-toolbar-title">Pratinjau Cetak Daftar Calon Santri Baru</p>
                        <p class="print-toolbar-sub">Tampilan A4 Landscape siap Cetak / Simpan PDF.</p>
                    </td>
                    <td class="print-toolbar-actions">
                        <button type="button" onclick="window.print()" class="btn-print-primary">
                            Cetak / Simpan PDF
                        </button>
                        <button type="button"
                                onclick="window.close(); if (!window.closed) { window.location.href = '{{ route('admin.psb.index', ['tab' => 'calon_santri']) }}'; }"
                                class="btn-print-secondary">
                            Tutup / Kembali
                        </button>
                    </td>
                </tr>
            </table>
        </div>
        <div class="print-sheet">
    @endif

    <!-- Kop Surat Resmi 3 Kolom -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if(!empty($logoKop))
                    <img src="{{ $logoKop }}" style="width: 82px; height: auto; display: block;" alt="Logo">
                @else
                    &nbsp;
                @endif
            </td>
            <td class="kop-text-cell">
                <div class="kop-yayasan">YAYASAN PONDOK PESANTREN SALAFIYAH</div>
                <div class="kop-nama">AL-FALAH PUTAK</div>
                <p class="kop-alamat">Desa Putak Kecamatan Gelumbang Kabupaten Muara Enim Sumatera Selatan 31171</p>
                <p class="kop-kontak">No. Telp/HP: 0821-1870-2717 | Email: ponpesalfalahputak@gmail.com</p>
            </td>
            <td class="kop-spacer-cell">&nbsp;</td>
        </tr>
    </table>
    <div class="kop-line-1"></div>
    <div class="kop-line-2"></div>

    <!-- Judul Ringkas -->
    <div class="title-wrap">
        <span class="doc-title">DAFTAR CALON SANTRI BARU</span>
        <div class="doc-subtitle">{{ $judulPeriodeTeks }}</div>
    </div>

    <!-- Tabel Data 9 Kolom -->
    <table class="data">
        <thead>
            <tr>
                <th style="width: 3.5%;">No</th>
                <th style="width: 10.5%;">Kode PSB</th>
                <th style="width: 17.5%;">Nama Lengkap</th>
                <th style="width: 8.0%;">JK</th>
                <th style="width: 10.5%;">Jenjang</th>
                <th style="width: 14.0%;">NIK</th>
                <th style="width: 13.5%;">Tempat, Tanggal Lahir</th>
                <th style="width: 12.5%;">Orang Tua</th>
                <th style="width: 10.0%;">No. HP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($calonSantris as $index => $cs)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center kode-psb">{{ $cs->kode_pendaftaran }}</td>
                    <td class="text-left nama-santri">{{ $cs->nama_lengkap }}</td>
                    <td class="text-center nowrap">{{ $cs->jenis_kelamin }}</td>
                    <td class="jenjang-cell">{{ $cs->jenjang }}</td>
                    <td class="text-center mono nowrap">{{ $cs->nik }}</td>
                    <td class="text-left">{{ $cs->tempat_lahir ?: '-' }}, {{ $cs->tanggal_lahir_formatted }}</td>
                    <td class="text-left">
                        <div><span class="ortu-label">Ayah:</span> {{ $cs->nama_ayah }}</div>
                        <div><span class="ortu-label">Ibu:</span> {{ $cs->nama_ibu }}</div>
                    </td>
                    <td class="text-center mono nowrap">{{ $cs->no_hp_ortu }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 16px;">Tidak ada data calon santri sesuai filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Blok Pengesahan Kanan Bawah -->
    <table class="ttd-table">
        <tr>
            <td class="ttd-spacer">&nbsp;</td>
            <td class="ttd-box">
                <div>Putak, {{ date('d-m-Y') }}</div>
                <div>Panitia Penerimaan Santri Baru,</div>
                <div class="ttd-space"></div>
                @if(!empty($pengaturans['nama_sekretaris']))
                    <div class="ttd-name">{{ $pengaturans['nama_sekretaris'] }}</div>
                    @if(!empty($pengaturans['niy_sekretaris']))
                        <div class="ttd-sub">NIY. {{ $pengaturans['niy_sekretaris'] }}</div>
                    @endif
                @else
                    <div class="ttd-name">Sekretariat Pondok</div>
                    <div class="ttd-sub">Pondok Pesantren Al-Falah Putak</div>
                @endif
            </td>
        </tr>
    </table>

    @if(!empty($isHtmlPrint))
        </div>
    @endif
</body>
</html>
