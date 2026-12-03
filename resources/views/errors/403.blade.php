<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Dibatasi | SAP Al-Falah Putra</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(155deg, #f5f8f4 0%, #e6f0e8 100%);
            color: #14231a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            max-width: 480px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #dbe5dd;
            border-radius: 24px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 20px 45px rgba(15, 61, 33, 0.08);
        }
        .badge {
            display: inline-block;
            background: #fdf1cc;
            color: #7a5200;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.8px;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid #f2c14e;
            margin-top: 18px;
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            color: #0f3d21;
            margin-top: 14px;
        }
        p {
            font-size: 14.5px;
            line-height: 1.65;
            color: #4b6355;
            margin-top: 10px;
        }
        .actions {
            margin-top: 26px;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #14532d;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 22px;
            border-radius: 12px;
        }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            background: #f5f8f4;
            color: #14532d;
            border: 1px solid #c9d8cd;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 18px;
            border-radius: 12px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <main class="card">
        <svg width="176" height="156" viewBox="0 0 176 156" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="88" cy="78" r="66" fill="#e6f0e8"/>
            <circle cx="34" cy="34" r="7" fill="#f2c14e" opacity="0.7"/>
            <circle cx="144" cy="120" r="9" fill="#7fb08e" opacity="0.45"/>
            <path d="M88 18 L138 38 V76 C138 109 116 132 88 142 C60 132 38 109 38 76 V38 L88 18 Z" fill="#14532d" stroke="#f2c14e" stroke-width="4"/>
            <path d="M88 30 L126 45 V74 C126 99 110 118 88 127 C66 118 50 99 50 74 V45 L88 30 Z" fill="#1e6b3a"/>
            <path d="M72 72 V62 C72 53.16 79.16 46 88 46 C96.84 46 104 53.16 104 62 V72" stroke="#fdf1cc" stroke-width="6" stroke-linecap="round"/>
            <rect x="64" y="70" width="48" height="36" rx="10" fill="#f2c14e" stroke="#ffffff" stroke-width="2.5"/>
            <circle cx="88" cy="86" r="4.5" fill="#0f3d21"/>
            <path d="M88 90 V97" stroke="#0f3d21" stroke-width="3.5" stroke-linecap="round"/>
        </svg>

        <div class="badge">KODE 403 &bull; AKSES TERBATAS</div>
        <h1>Halaman Tidak Diizinkan</h1>
        <p>
            {{ $exception?->getMessage() ?: 'Maaf, peran akun Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini. Silakan hubungi Admin Super (Sekretaris) jika membutuhkan penyesuaian akses.' }}
        </p>

        <div class="actions">
            <a href="{{ url('/') }}" class="btn-primary">Kembali ke Beranda</a>
            <button type="button" onclick="history.back()" class="btn-secondary">Halaman Sebelumnya</button>
        </div>
    </main>
</body>
</html>
