<?php

namespace Tests\Feature;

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

    public function test_export_csv_guru_hanya_mencakup_kelas_dengan_nama_sebagai_wali_kelas(): void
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
            'wali_kelas' => 'Guru Lain',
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
            'auth_id' => 1,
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

        // Periksa rekapitulasi
        $this->assertStringContainsString('REKAPITULASI STATUS', $csv);
        $this->assertStringContainsString('Tidak tersedia', $csv);
    }

    public function test_export_csv_memerlukan_login_dan_hak_akses_admin_atau_guru(): void
    {
        $this->get('/rekap/export')->assertRedirect(route('login'));
    }
}
