<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapExportCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_csv_memuat_data_siswa_dan_filter_yang_dipilih(): void
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => 'XII',
            'wali_kelas' => 'Guru Uji',
        ]);

        $siswa = Siswa::create([
            'nis' => '001234',
            'nama' => 'Siswa Uji',
            'jenis_kelamin' => 'L',
            'id_kelas' => $kelas->id_kelas,
        ]);

        Presensi::create([
            'id_siswa' => $siswa->id_siswa,
            'tanggal' => '2026-11-25',
            'jam_masuk' => '06:45:00',
            'jenis_presensi' => 'datang',
            'status' => 'Hadir',
            'metode_verifikasi' => 'face_recognition',
        ]);

        $response = $this->withSession([
            'auth_role' => 'admin',
            'auth_id' => 1,
            'auth_nama' => 'Admin Uji',
        ])->get('/rekap/export?dari=2026-11-25&sampai=2026-11-25&id_kelas='.$kelas->id_kelas.'&status=Hadir');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        // Pastikan CSV memiliki BOM UTF-8
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        // Hilangkan BOM sebelum membaca isi CSV
        $csvWithoutBom = substr($csv, 3);

        $rows = array_map(
            'str_getcsv',
            preg_split('/\r\n|\n|\r/', trim($csvWithoutBom))
        );

        // Periksa header CSV
        $this->assertSame([
            'Nomor',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Tanggal Presensi',
            'Jam Masuk',
            'Status Presensi',
            'Metode Presensi',
            'Keterangan',
        ], $rows[0]);

        // Periksa data siswa
        $this->assertSame([
            '1',
            '001234',
            'Siswa Uji',
            'XII RPL 1',
            '2026-11-25',
            '06:45',
            'Hadir',
            'Face Recognition',
            '-',
        ], $rows[1]);

        // Periksa rekapitulasi
        $this->assertStringContainsString('REKAPITULASI STATUS', $csv);
        $this->assertStringContainsString('Tidak tersedia', $csv);
    }

    public function test_export_csv_guru_hanya_mencakup_kelas_yang_terhubung_dengan_id_guru(): void
    {
        $kelasGuru = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => 'XII',
            'wali_kelas' => 'Guru Uji',
        ]);

        $kelasLain = Kelas::create([
            'nama_kelas' => 'XII TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => 'XII',
            'wali_kelas' => 'Guru Uji',
        ]);

        $guru = Guru::create([
            'nama' => 'Guru Uji', 'username' => 'guruuji', 'password' => 'rahasia123',
            'id_kelas' => $kelasGuru->id_kelas,
        ]);

        $siswaGuru = Siswa::create([
            'nis' => '1001',
            'nama' => 'Siswa Wali Kelas',
            'jenis_kelamin' => 'L',
            'id_kelas' => $kelasGuru->id_kelas,
        ]);

        $siswaLain = Siswa::create([
            'nis' => '1002',
            'nama' => 'Siswa Kelas Lain',
            'jenis_kelamin' => 'P',
            'id_kelas' => $kelasLain->id_kelas,
        ]);

        foreach ([$siswaGuru, $siswaLain] as $siswa) {
            Presensi::create([
                'id_siswa' => $siswa->id_siswa,
                'tanggal' => '2026-11-25',
                'jam_masuk' => '07:00:00',
                'jenis_presensi' => 'datang',
                'status' => 'Hadir',
            ]);
        }

        $response = $this->withSession([
            'auth_role' => 'guru',
            'auth_id' => $guru->id_guru,
            'auth_nama' => 'Guru Uji',
        ])->get('/rekap/export?dari=2026-11-25&sampai=2026-11-25');

        $response->assertOk();

        $csv = $response->streamedContent();

        // Pastikan CSV memiliki BOM UTF-8
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        // Hilangkan BOM sebelum membaca isi CSV
        $csvWithoutBom = substr($csv, 3);

        $rows = array_map(
            'str_getcsv',
            preg_split('/\r\n|\n|\r/', trim($csvWithoutBom))
        );

        // Periksa header CSV
        $this->assertSame([
            'Nomor',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Tanggal Presensi',
            'Jam Masuk',
            'Status Presensi',
            'Metode Presensi',
            'Keterangan',
        ], $rows[0]);

        // Periksa data siswa yang termasuk kelas guru
        $this->assertSame([
            '1',
            '1001',
            'Siswa Wali Kelas',
            'XII RPL 1',
            '2026-11-25',
            '07:00',
            'Hadir',
            'Face Recognition',
            '-',
        ], $rows[1]);

        // Pastikan siswa dari kelas lain tidak ikut diekspor
        $this->assertStringContainsString('Siswa Wali Kelas', $csv);
        $this->assertStringNotContainsString('Siswa Kelas Lain', $csv);

        // Terlepas dari filter URL, guru tidak boleh mengunduh kelas lain atau data guru.
        $this->get('/rekap/export?id_kelas='.$kelasLain->id_kelas)->assertForbidden();
        $this->get('/rekap/export?peran=guru')->assertForbidden();

        // Periksa rekapitulasi
        $this->assertStringContainsString('REKAPITULASI STATUS', $csv);
        $this->assertStringContainsString('Tidak tersedia', $csv);
    }

    public function test_export_csv_memerlukan_login_dan_hak_akses_admin_atau_guru(): void
    {
        $this->get('/rekap/export')->assertRedirect(route('login'));
    }

    public function test_guru_tanpa_kelas_tidak_bisa_export(): void
    {
        $guru = Guru::create([
            'nama' => 'Guru Belum Ditugaskan', 'username' => 'tanpakelas', 'password' => 'rahasia123',
        ]);

        $this->withSession(['auth_role' => 'guru', 'auth_id' => $guru->id_guru])
            ->get('/rekap/export')->assertForbidden();
    }

    public function test_admin_dapat_export_guru_dengan_filter_dan_durasi_terlambat(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ', 'tingkat' => 'X']);
        $guru = Guru::create([
            'nip' => '00012', 'nama' => 'Guru Ekspor', 'username' => 'guruexport',
            'password' => 'rahasia123', 'id_kelas' => $kelas->id_kelas,
        ]);
        $siswa = Siswa::create([
            'nis' => '1234', 'nama' => 'Siswa Tidak Ikut', 'jenis_kelamin' => 'L',
            'id_kelas' => $kelas->id_kelas,
        ]);
        Presensi::create([
            'id_guru' => $guru->id_guru, 'tanggal' => '2026-12-28',
            'jam_masuk' => '07:03:24', 'jenis_presensi' => 'datang', 'status' => 'Terlambat',
            'keterlambatan_detik' => 204,
        ]);
        Presensi::create([
            'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-28',
            'jam_masuk' => '07:03:24', 'jenis_presensi' => 'datang', 'status' => 'Terlambat',
            'keterlambatan_detik' => 204,
        ]);

        $response = $this->withSession(['auth_role' => 'admin', 'auth_id' => 1])
            ->get('/rekap/export?peran=guru&dari=2026-12-28&sampai=2026-12-28&status=Terlambat&q=00012&id_kelas='.$kelas->id_kelas)
            ->assertOk();
        $csv = $response->streamedContent();
        $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim(substr($csv, 3))));
        $this->assertSame('NIP', $rows[0][1]);
        $this->assertSame('Nama Guru', $rows[0][2]);
        $this->assertSame('00012', $rows[1][1]);
        $this->assertSame('Guru Ekspor', $rows[1][2]);
        $this->assertSame('3 menit 24 detik', $rows[1][8]);
        $this->assertStringNotContainsString('Siswa Tidak Ikut', $csv);
    }

    public function test_data_teks_csv_tidak_dieksekusi_sebagai_formula_spreadsheet(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ', 'tingkat' => 'X']);
        $siswa = Siswa::create([
            'nis' => '1234', 'nama' => '=1+1', 'jenis_kelamin' => 'L',
            'id_kelas' => $kelas->id_kelas,
        ]);
        Presensi::create([
            'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-28',
            'jam_masuk' => '07:00:00', 'jenis_presensi' => 'datang', 'status' => 'Hadir',
        ]);

        $response = $this->withSession(['auth_role' => 'admin', 'auth_id' => 1])
            ->get('/rekap/export?dari=2026-12-28&sampai=2026-12-28')
            ->assertOk();
        $csv = $response->streamedContent();
        $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim(substr($csv, 3))));
        $this->assertSame("'=1+1", $rows[1][2]);
    }
}
