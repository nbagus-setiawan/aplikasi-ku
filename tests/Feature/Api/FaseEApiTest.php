<?php

namespace Tests\Feature\Api;

use App\Models\AbsensiPetugas;
use App\Models\AbsensiSholat;
use App\Models\Pengurus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseEApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_rejected_from_bendahara_and_absensi_admin_api(): void
    {
        $this->getJson('/api/v1/bendahara')->assertStatus(401);
        $this->getJson('/api/v1/bendahara/laba-rugi')->assertStatus(401);
        $this->getJson('/api/v1/bendahara/neraca')->assertStatus(401);
        $this->getJson('/api/v1/absensi-sholat')->assertStatus(401);
        $this->getJson('/api/v1/absensi-sholat/korlap')->assertStatus(401);
        $this->postJson('/api/v1/absensi-sholat/korlap', [])->assertStatus(401);
        $this->postJson('/api/v1/absensi-sholat/petugas', [])->assertStatus(401);
    }

    public function test_bendahara_crud_tutup_buku_lock_and_financial_reports(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $bulanIni = Carbon::now()->format('Y-m');
        $tanggalStr = Carbon::now()->startOfMonth()->addDays(2)->toDateString();

        // 1. Tambah transaksi Debit + lampiran
        $debitRes = $this->withToken($token)->post('/api/v1/bendahara', [
            'tanggal' => $tanggalStr,
            'jenis' => 'debit',
            'kategori' => 'Pendapatan SIP',
            'nominal' => 1500000,
            'nama_pihak' => 'Bendahara Asrama',
            'keterangan' => 'Setoran SIP Bulan Ini',
            'lampiran' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $debitRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaksi.jenis', 'debit')
            ->assertJsonPath('transaksi.jenis_label', 'Debit')
            ->assertJsonPath('transaksi.has_lampiran', true);

        $debitId = $debitRes->json('transaksi.id');

        // 2. Tambah transaksi Kredit
        $kreditRes = $this->withToken($token)->postJson('/api/v1/bendahara', [
            'tanggal' => $tanggalStr,
            'jenis' => 'kredit',
            'kategori' => 'Lain-lain (Pengeluaran)',
            'nominal' => 500000,
            'nama_pihak' => 'Toko ATK',
            'keterangan' => 'Pembelian ATK Sekretaris',
        ]);

        $kreditRes->assertStatus(201);
        $kreditId = $kreditRes->json('transaksi.id');

        // 3. Cek index + ringkasan saldo = 1.000.000
        $this->withToken($token)->getJson("/api/v1/bendahara?filter_tipe=bulan&filter_bulan={$bulanIni}")
            ->assertOk()
            ->assertJsonPath('ringkasan.saldo_kas', 1000000)
            ->assertJsonPath('ringkasan.total_debit', 1500000)
            ->assertJsonPath('ringkasan.total_kredit', 500000);

        // 4. Unduh lampiran transaksi
        $this->withToken($token)->get("/api/v1/bendahara/{$debitId}/lampiran")
            ->assertOk();

        // 5. Update transaksi Kredit
        $this->withToken($token)->putJson("/api/v1/bendahara/{$kreditId}", [
            'tanggal' => $tanggalStr,
            'jenis' => 'kredit',
            'kategori' => 'Lain-lain (Pengeluaran)',
            'nominal' => 400000,
            'keterangan' => 'ATK Revisi',
        ])->assertOk();

        // 6. Tutup Buku bulan ini -> mengunci tambah, edit, hapus
        $this->withToken($token)->postJson('/api/v1/bendahara/tutup-buku', [
            'tahun_bulan' => $bulanIni,
            'catatan' => 'Audit bulanan selesai',
        ])->assertOk()->assertJsonPath('data.saldo_akhir', '1100000.00');

        $this->withToken($token)->postJson('/api/v1/bendahara', [
            'tanggal' => $tanggalStr,
            'jenis' => 'debit',
            'kategori' => 'Pendapatan SIP',
            'nominal' => 100000,
        ])->assertStatus(422);

        $this->withToken($token)->putJson("/api/v1/bendahara/{$kreditId}", [
            'tanggal' => $tanggalStr,
            'jenis' => 'kredit',
            'kategori' => 'Lain-lain (Pengeluaran)',
            'nominal' => 300000,
        ])->assertStatus(422);

        $this->withToken($token)->deleteJson("/api/v1/bendahara/{$kreditId}")
            ->assertStatus(422);

        // 7. Buka kunci -> bisa hapus kembali
        $this->withToken($token)->postJson('/api/v1/bendahara/buka-kunci', [
            'tahun_bulan' => $bulanIni,
        ])->assertOk();

        $this->withToken($token)->deleteJson("/api/v1/bendahara/{$kreditId}")
            ->assertOk();

        // 8. Laba-Rugi & Neraca JSON + PDF
        $this->withToken($token)->getJson("/api/v1/bendahara/laba-rugi?filter_tipe=bulan&filter_bulan={$bulanIni}")
            ->assertOk()
            ->assertJsonPath('data.label_saldo_awal', 'Bulan Lalu')
            ->assertJsonPath('data.total_pendapatan_periode', 1500000)
            ->assertJsonPath('data.total_beban', 0);

        $this->withToken($token)->getJson("/api/v1/bendahara/neraca?filter_tipe=bulan&filter_bulan={$bulanIni}")
            ->assertOk()
            ->assertJsonPath('data.aset_lancar.0.nama', 'Kas Tunai')
            ->assertJsonPath('data.ekuitas.0.nama', 'Bulan Lalu')
            ->assertJsonPath('data.ekuitas.1.nama', 'Debit')
            ->assertJsonPath('data.ekuitas.2.nama', 'Kredit')
            ->assertJsonPath('data.total_aset', 1500000)
            ->assertJsonPath('data.is_balance', true);

        $cetakKas = $this->withToken($token)->get('/api/v1/bendahara/cetak');
        $cetakKas->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $cetakKas->headers->get('content-type'));

        $cetakLr = $this->withToken($token)->get('/api/v1/bendahara/laba-rugi/cetak');
        $cetakLr->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $cetakLr->headers->get('content-type'));

        $cetakNeraca = $this->withToken($token)->get('/api/v1/bendahara/neraca/cetak');
        $cetakNeraca->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $cetakNeraca->headers->get('content-type'));
    }

    public function test_absensi_sholat_admin_and_korlap_flow(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $pengurus = Pengurus::create([
            'nama' => 'Ustadz Hasan',
            'jabatan' => 'Koordinator Ibadah',
            'is_aktif' => true,
        ]);

        // 1. Tambah koordinator dari pengurus & anggota manual
        $koorRes = $this->withToken($token)->postJson('/api/v1/absensi-sholat/petugas', [
            'sumber_nama' => 'pengurus',
            'pengurus_id' => $pengurus->id,
            'bagian' => 'koordinator',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh', 'dzuhur', 'maghrib'],
        ]);
        $koorRes->assertStatus(201)->assertJsonPath('petugas.bagian', 'koordinator');
        $koorId = $koorRes->json('petugas.id');

        $angRes = $this->withToken($token)->postJson('/api/v1/absensi-sholat/petugas', [
            'sumber_nama' => 'manual',
            'nama' => 'Ahmad Zaki',
            'bagian' => 'anggota',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh', 'dzuhur'],
        ]);
        $angRes->assertStatus(201);
        $angId = $angRes->json('petugas.id');

        // 2. Tutup manual subuh -> Korlap submit harus ditolak 422
        $this->withToken($token)->putJson('/api/v1/absensi-sholat/jadwal', [
            'jadwals' => [
                'subuh' => [
                    'jam_buka' => '04:30',
                    'jam_tepat' => '05:00',
                    'jam_tutup' => '05:30',
                    'is_buka_manual' => 'tutup',
                ],
            ],
        ])->assertOk();

        $this->withToken($token)->postJson('/api/v1/absensi-sholat/korlap', [
            'waktu_sholat' => 'subuh',
            'koordinator_id' => $koorId,
            'presensi' => [
                $angId => ['status' => 'hadir'],
            ],
        ])->assertStatus(422);

        // 3. Buka manual subuh -> Korlap ambil form publik & kirim presensi
        $this->withToken($token)->putJson('/api/v1/absensi-sholat/jadwal', [
            'jadwals' => [
                'subuh' => [
                    'jam_buka' => '04:30',
                    'jam_tepat' => '05:00',
                    'jam_tutup' => '05:30',
                    'is_buka_manual' => 'buka',
                ],
            ],
        ])->assertOk();

        $this->withToken($token)->getJson('/api/v1/absensi-sholat/korlap?sholat=subuh')
            ->assertOk()
            ->assertJsonPath('nama_sholat', 'subuh')
            ->assertJsonPath('is_bisa_absen', true);

        $this->withToken($token)->postJson('/api/v1/absensi-sholat/korlap', [
            'waktu_sholat' => 'subuh',
            'koordinator_id' => $koorId,
            'presensi' => [
                $angId => ['status' => 'izin', 'keterangan' => 'Tugas jaga gerbang'],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $log = AbsensiSholat::where('petugas_id', $angId)->where('waktu_sholat', 'subuh')->firstOrFail();
        $this->assertSame('izin', $log->status);
        $this->assertSame($user->id, $log->pencatat_user_id);

        // 4. Admin koreksi status & jam_absen log menjadi hadir & cek PDF
        $this->withToken($token)->putJson("/api/v1/absensi-sholat/log/{$log->id}", [
            'jam_absen' => '04:40',
            'status' => 'hadir',
            'kategori_waktu' => 'tepat_waktu',
            'keterangan' => 'Terkonfirmasi hadir shaf depan',
        ])->assertOk();

        $freshLog = $log->fresh();
        $this->assertSame('hadir', $freshLog->status);
        $this->assertSame('04:40:00', $freshLog->jam_absen);

        // 4b. Admin tambah log manual untuk dzuhur dengan jam_absen khusus lalu hapus
        $this->withToken($token)->postJson('/api/v1/absensi-sholat/log', [
            'petugas_id' => $angId,
            'tanggal' => now()->toDateString(),
            'waktu_sholat' => 'dzuhur',
            'jam_absen' => '12:15',
            'status' => 'sakit',
            'keterangan' => 'Dicatat manual admin',
        ])->assertCreated();

        $dzuhurLog = AbsensiSholat::where('petugas_id', $angId)->where('waktu_sholat', 'dzuhur')->firstOrFail();
        $this->assertSame('sakit', $dzuhurLog->status);
        $this->assertSame('12:15:00', $dzuhurLog->jam_absen);

        $this->withToken($token)->deleteJson("/api/v1/absensi-sholat/log/{$dzuhurLog->id}")
            ->assertOk();
        $this->assertNull(AbsensiSholat::find($dzuhurLog->id));

        $adminResp = $this->withToken($token)->getJson('/api/v1/absensi-sholat')
            ->assertOk()
            ->assertJsonPath('stats.total_petugas', 2);
        $pesanWa = (string) $adminResp->json('pesan_wa');
        $this->assertStringContainsString('LAPORAN PRESENSI SHOLAT JAMAAH', $pesanWa);
        $this->assertStringContainsString('REKAP KEHADIRAN 5 WAKTU:', $pesanWa);
        $this->assertStringContainsString('Tautan Presensi Online:', $pesanWa);
        $this->assertStringContainsString('/absensi-sholat', (string) $adminResp->json('public_url'));

        $harianPdf = $this->withToken($token)->get('/api/v1/absensi-sholat/cetak-harian');
        $harianPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $harianPdf->headers->get('content-type'));

        $rekapPdf = $this->withToken($token)->get('/api/v1/absensi-sholat/cetak-rekap');
        $rekapPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $rekapPdf->headers->get('content-type'));

        // 5. Update & soft delete petugas
        $this->withToken($token)->putJson("/api/v1/absensi-sholat/petugas/{$angId}", [
            'nama' => 'Ahmad Zaki Al-Falah',
            'bagian' => 'anggota',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh'],
        ])->assertOk();

        $this->withToken($token)->deleteJson("/api/v1/absensi-sholat/petugas/{$angId}")
            ->assertOk();

        $this->assertSoftDeleted('absensi_petugas', ['id' => $angId]);
    }

    public function test_korlap_is_limited_to_three_roles_and_tracks_selected_account_and_absence_names(): void
    {
        $ketuaUmum = User::factory()->create(['role' => User::ROLE_KETUA_UMUM]);
        $selectedCoordinator = User::factory()->create(['role' => User::ROLE_KETUA_2]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER]);
        $notAllowed = User::factory()->create(['role' => User::ROLE_BENDAHARA]);

        $this->actingAs($notAllowed, 'sanctum')->getJson('/api/v1/absensi-sholat/korlap')
            ->assertForbidden();

        $this->actingAs($ketuaUmum, 'sanctum')->getJson('/api/v1/absensi-sholat/korlap')
            ->assertOk()
            ->assertJsonFragment(['id' => $ketuaUmum->id, 'nama' => $ketuaUmum->name, 'role_label' => 'Ketua Umum'])
            ->assertJsonFragment(['id' => $selectedCoordinator->id, 'nama' => $selectedCoordinator->name, 'role_label' => 'Ketua II'])
            ->assertJsonFragment(['id' => $admin->id, 'nama' => $admin->name, 'role_label' => 'Admin / Sekretaris']);

        $this->actingAs($ketuaUmum, 'sanctum')->putJson('/api/v1/absensi-sholat/jadwal', [
            'jadwals' => [
                'subuh' => [
                    'jam_buka' => '00:00',
                    'jam_tepat' => '23:59',
                    'jam_tutup' => '23:59',
                    'is_buka_manual' => 'buka',
                ],
            ],
        ])->assertOk();

        $hadir = AbsensiPetugas::create([
            'nama' => 'Petugas Hadir',
            'bagian' => 'anggota',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh'],
        ]);
        $alfa = AbsensiPetugas::create([
            'nama' => 'Petugas Tidak Hadir',
            'bagian' => 'anggota',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh'],
        ]);

        $this->actingAs($ketuaUmum, 'sanctum')->postJson('/api/v1/absensi-sholat/korlap', [
            'waktu_sholat' => 'subuh',
            'koordinator_user_id' => $notAllowed->id,
            'presensi' => [
                $hadir->id => ['status' => 'hadir'],
            ],
        ])->assertUnprocessable();

        $this->actingAs($ketuaUmum, 'sanctum')->postJson('/api/v1/absensi-sholat/korlap', [
            'waktu_sholat' => 'subuh',
            'koordinator_user_id' => $selectedCoordinator->id,
            'presensi' => [
                $hadir->id => ['status' => 'hadir'],
                $alfa->id => ['status' => 'alfa'],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('absensi_sholats', [
            'petugas_id' => $hadir->id,
            'koordinator_user_id' => $selectedCoordinator->id,
            'pencatat_user_id' => $ketuaUmum->id,
            'koordinator_id' => null,
        ]);

        $this->actingAs($ketuaUmum, 'sanctum')->getJson('/api/v1/absensi-sholat')
            ->assertOk()
            ->assertJsonPath('ringkasan_per_sholat.0.tidak_hadir_nama.0', 'Petugas Tidak Hadir');
    }
}
