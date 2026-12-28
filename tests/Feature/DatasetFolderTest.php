<?php

namespace Tests\Feature;

use App\Models\DatasetWajah;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\FaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatasetFolderTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->withSession(['auth_role' => 'admin', 'auth_id' => 1, 'auth_nama' => 'Admin Uji']);
    }

    private function fixtures(): array
    {
        $kelas = Kelas::create(['nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ', 'tingkat' => 'X']);
        $siswa = Siswa::create([
            'nis' => '001234', 'nama' => 'Pemilik A', 'jenis_kelamin' => 'L', 'id_kelas' => $kelas->id_kelas,
        ]);
        $guru = Guru::create([
            'nip' => '009876', 'nama' => 'Pemilik A', 'username' => 'guruuji', 'password' => 'rahasia123',
        ]);
        $kosong = Siswa::create([
            'nis' => '001235', 'nama' => 'Pemilik B', 'jenis_kelamin' => 'P', 'id_kelas' => $kelas->id_kelas,
        ]);

        return [$kelas, $siswa, $guru, $kosong];
    }

    private function sampel(string $peran, int $id, string $nama): DatasetWajah
    {
        $path = 'dataset/'.$nama.'.jpg';
        Storage::disk('local')->put($path, 'contoh foto');

        return DatasetWajah::create([
            'id_'.$peran => $id, 'foto' => $path,
            'face_encoding' => json_encode(array_fill(0, 128, 0.12)),
            'tanggal_upload' => now(),
        ]);
    }

    public function test_folder_dikelompokkan_berdasarkan_peran_dan_id_termasuk_folder_kosong(): void
    {
        Storage::fake('local');
        [$kelas, $siswa, $guru, $kosong] = $this->fixtures();
        $this->assertSame($siswa->id_siswa, $guru->id_guru);
        $this->sampel('siswa', $siswa->id_siswa, 'siswa-1');
        $this->sampel('siswa', $siswa->id_siswa, 'siswa-2');
        $sampul = $this->sampel('siswa', $siswa->id_siswa, 'siswa-3');
        $this->sampel('guru', $guru->id_guru, 'guru-1');

        $this->admin()->get(route('admin.dataset.index'))->assertOk()
            ->assertViewHas('ringkasan', ['total' => 3, 'lengkap' => 1, 'kurang' => 1, 'kosong' => 1])
            ->assertViewHas('folder', function ($daftar) use ($siswa, $guru, $kosong, $sampul) {
                $isi = collect($daftar->items())->keyBy(fn ($f) => $f['peran'].'-'.$f['id']);
                return $daftar->total() === 3
                    && $isi['siswa-'.$siswa->id_siswa]['jumlah'] === 3
                    && (int) $isi['siswa-'.$siswa->id_siswa]['sampul_id'] === $sampul->id_dataset
                    && $isi['guru-'.$guru->id_guru]['jumlah'] === 1
                    && $isi['siswa-'.$kosong->id_siswa]['jumlah'] === 0;
            })->assertSee('Buka folder');
    }

    public function test_pencarian_dan_filter_folder(): void
    {
        [$kelas, $siswa, $guru, $kosong] = $this->fixtures();
        $this->admin()->get(route('admin.dataset.index', ['q' => '009876', 'peran' => 'guru', 'status' => 'kosong']))
            ->assertOk()->assertViewHas('folder', fn ($f) => $f->total() === 1 && $f->items()[0]['peran'] === 'guru');
        $this->get(route('admin.dataset.index', ['id_kelas' => $kelas->id_kelas, 'q' => 'PEMILIK B']))
            ->assertOk()->assertViewHas('folder', fn ($f) => $f->total() === 1 && $f->items()[0]['id'] === $kosong->id_siswa);
    }

    public function test_folder_hanya_memuat_foto_pemilik_yang_dipilih(): void
    {
        Storage::fake('local');
        [$kelas, $siswa, $guru, $kosong] = $this->fixtures();
        $fotoSiswa = $this->sampel('siswa', $siswa->id_siswa, 'siswa');
        $fotoGuru = $this->sampel('guru', $guru->id_guru, 'guru');

        $this->admin()->get(route('admin.dataset.show', ['peran' => 'siswa', 'id' => $siswa->id_siswa]))
            ->assertOk()->assertSee(route('admin.dataset.foto', $fotoSiswa))
            ->assertDontSee(route('admin.dataset.foto', $fotoGuru));
        $this->get(route('admin.dataset.show', ['peran' => 'siswa', 'id' => $kosong->id_siswa]))
            ->assertOk()->assertSee('Folder masih kosong');
        $this->get('/admin/dataset/folder/siswa/99999')->assertNotFound();
    }

    public function test_upload_dan_hapus_kembali_ke_folder_pemilik(): void
    {
        Storage::fake('local');
        [$kelas, $siswa, $guru, $kosong] = $this->fixtures();
        $this->mock(FaceService::class, function ($mock) {
            $mock->shouldReceive('encode')->twice()->andReturn([
                'ok' => true, 'code' => 'ok', 'message' => '', 'encoding' => array_fill(0, 128, 0.12),
            ]);
        });
        $target = route('admin.dataset.show', ['peran' => 'siswa', 'id' => $siswa->id_siswa]);

        $this->admin()->post(route('admin.dataset.store'), [
            'peran' => 'siswa', 'id_siswa' => $siswa->id_siswa,
            'foto' => [UploadedFile::fake()->image('sampel1.jpg'), UploadedFile::fake()->image('sampel2.jpg')],
        ])->assertRedirect($target)->assertSessionHas('success');
        $this->assertDatabaseCount('dataset_wajah', 2);
        $this->assertSame(2, $siswa->dataset()->count());
        $this->assertSame(0, $guru->dataset()->count());

        $d = $siswa->dataset()->firstOrFail();
        Storage::disk('local')->assertExists($d->foto);
        $this->delete(route('admin.dataset.destroy', $d))->assertRedirect($target);
        Storage::disk('local')->assertMissing($d->foto);
        $this->assertSame(1, $siswa->dataset()->count());
    }

    public function test_folder_dan_gambar_tetap_khusus_admin(): void
    {
        Storage::fake('local');
        [$kelas, $siswa] = $this->fixtures();
        $foto = $this->sampel('siswa', $siswa->id_siswa, 'privat');
        $url = route('admin.dataset.show', ['peran' => 'siswa', 'id' => $siswa->id_siswa]);
        $gambar = route('admin.dataset.foto', $foto);
        $this->get($url)->assertRedirect(route('login'));
        $this->get($gambar)->assertRedirect(route('login'));
        $this->withSession(['auth_role' => 'guru', 'auth_id' => 1])->get($url)->assertForbidden();
        $this->get($gambar)->assertForbidden();
        $this->admin()->get($gambar)->assertOk();
    }
}
