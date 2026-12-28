<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class RekapExportExcelTest extends TestCase
{
    use RefreshDatabase;

    private function bukaWorkbook($response): Spreadsheet
    {
        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $bytes = $response->streamedContent();
        $this->assertStringStartsWith('PK', $bytes);
        $temp = tempnam(sys_get_temp_dir(), 'spps-excel-');
        file_put_contents($temp, $bytes);
        try {
            return (new Xlsx())->load($temp);
        } finally {
            unlink($temp);
        }
    }

    private function kelas(string $nama): Kelas
    {
        return Kelas::create(['nama_kelas' => $nama, 'jurusan' => 'TKJ', 'tingkat' => 'X']);
    }

    public function test_admin_download_xlsx_rapi_dan_sesuai_filter(): void
    {
        $kelas = $this->kelas('X TKJ 1');
        // Nama seperti formula harus tetap berupa teks dan NIS nol di depan tidak hilang.
        $siswa = Siswa::create([
            'nis' => '001234', 'nama' => '=1+1', 'jenis_kelamin' => 'L', 'id_kelas' => $kelas->id_kelas,
        ]);
        Presensi::create([
            'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-28', 'jam_masuk' => '07:03:24',
            'jam_pulang' => '15:30:00', 'jenis_presensi' => 'pulang', 'status' => 'Terlambat',
            'keterlambatan_detik' => 204,
        ]);
        Presensi::create([
            'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-27', 'jam_masuk' => '06:45:00',
            'jenis_presensi' => 'datang', 'status' => 'Hadir', 'keterlambatan_detik' => 0,
        ]);

        $this->withSession(['auth_role' => 'admin', 'auth_id' => 1])
            ->get('/rekap')->assertSee('Export Excel (.xlsx)');
        $book = $this->bukaWorkbook($this->get('/rekap/export/excel?dari=2026-12-27&sampai=2026-12-28&status=Terlambat&peran=siswa&q=001234'));
        try {
            $this->assertSame(['Detail Presensi', 'Rekapitulasi'], $book->getSheetNames());
            $detail = $book->getSheetByName('Detail Presensi');
            $this->assertSame('REKAP PRESENSI SISWA', $detail->getCell('C1')->getValue());
            $this->assertSame('SMK AR-RAHMAH', $detail->getCell('C2')->getValue());
            $this->assertStringContainsString('20409903', $detail->getCell('C3')->getValue());
            $this->assertCount(1, $detail->getDrawingCollection());
            $this->assertCount(1, $book->getSheetByName('Rekapitulasi')->getDrawingCollection());
            $this->assertSame('001234', $detail->getCell('B10')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $detail->getCell('B10')->getDataType());
            $this->assertSame('=1+1', $detail->getCell('C10')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $detail->getCell('C10')->getDataType());
            $this->assertSame('28/12/2026', $detail->getCell('E10')->getFormattedValue());
            $this->assertSame('07:03:24', $detail->getCell('F10')->getFormattedValue());
            $this->assertSame('15:30:00', $detail->getCell('G10')->getFormattedValue());
            $this->assertSame('Terlambat', $detail->getCell('H10')->getValue());
            $this->assertSame('3 menit 24 detik', $detail->getCell('J10')->getValue());
            $this->assertSame('0F766E', $detail->getStyle('A9')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FEF3C7', $detail->getStyle('H10')->getFill()->getStartColor()->getRGB());
            $this->assertSame(10, $detail->getHighestDataRow());

            $summary = $book->getSheetByName('Rekapitulasi');
            $this->assertEquals(0, $summary->getCell('C10')->getValue());
            $this->assertEquals(1, $summary->getCell('C11')->getValue());
            $this->assertSame('Tidak tersedia', $summary->getCell('C12')->getValue());
            $this->assertEquals(1, $summary->getCell('C15')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_guru_hanya_dapat_download_kelas_binaan(): void
    {
        $kelas = $this->kelas('X TKJ 1');
        $lain = $this->kelas('X TKJ 2');
        $guru = Guru::create([
            'nama' => 'Guru Uji', 'username' => 'guru', 'password' => 'password123',
            'id_kelas' => $kelas->id_kelas,
        ]);
        foreach ([$kelas, $lain] as $k) {
            $siswa = Siswa::create([
                'nis' => (string) $k->id_kelas, 'nama' => 'Siswa '.$k->nama_kelas,
                'jenis_kelamin' => 'L', 'id_kelas' => $k->id_kelas,
            ]);
            Presensi::create([
                'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-28',
                'jam_masuk' => '06:45:00', 'jenis_presensi' => 'datang', 'status' => 'Hadir',
            ]);
        }
        $this->withSession(['auth_role' => 'guru', 'auth_id' => $guru->id_guru]);
        $book = $this->bukaWorkbook($this->get('/rekap/export/excel?dari=2026-12-28'));
        try {
            $detail = $book->getSheetByName('Detail Presensi');
            $this->assertSame('Siswa X TKJ 1', $detail->getCell('C10')->getValue());
            $this->assertSame(10, $detail->getHighestDataRow());
        } finally {
            $book->disconnectWorksheets();
        }
        $this->get('/rekap/export/excel?id_kelas='.$lain->id_kelas)->assertForbidden();
        $this->get('/rekap/export/excel?peran=guru')->assertForbidden();
    }

    public function test_export_excel_tanpa_data_tetap_valid(): void
    {
        $book = $this->bukaWorkbook($this->withSession(['auth_role' => 'admin', 'auth_id' => 1])
            ->get('/rekap/export/excel?dari=2026-12-28'));
        try {
            $this->assertSame('Tidak ada presensi sesuai filter.', $book->getSheetByName('Detail Presensi')->getCell('A10')->getValue());
            $this->assertEquals(0, $book->getSheetByName('Rekapitulasi')->getCell('C15')->getValue());
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function test_tamu_tidak_bisa_download_excel(): void
    {
        $this->get('/rekap/export/excel')->assertRedirect(route('login'));
    }
}
