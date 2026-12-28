<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RevisiMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->withSession(['auth_role' => 'admin', 'auth_id' => 1, 'auth_nama' => 'Admin Uji']);
    }

    public function test_kelas_dibuat_tanpa_wali_dan_bisa_dicari(): void
    {
        $this->admin()->get(route('admin.kelas.create'))
            ->assertOk()->assertDontSee('name="wali_kelas"', false);
        $this->admin()->post(route('admin.kelas.store'), [
            'nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ', 'tingkat' => 'X',
        ])->assertRedirect(route('admin.kelas.index'));
        Kelas::create(['nama_kelas' => 'XI RPL 1', 'jurusan' => 'RPL', 'tingkat' => 'XI']);
        $this->admin()->get(route('admin.kelas.index', ['q' => 'TKJ']))
            ->assertOk()->assertSee('X TKJ 1')->assertDontSee('XI RPL 1');
    }

    public function test_guru_dapat_dibuat_dengan_kelas_dan_konfirmasi_password(): void
    {
        $this->admin()->get(route('admin.guru.create'))->assertSee('Belum ada kelas yang tersedia');
        $kelas = Kelas::create(['nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ', 'tingkat' => 'X']);
        $this->admin()->get(route('admin.guru.create'))->assertSee('X TKJ 1');

        $data = ['nama' => 'Guru Uji', 'username' => 'guruuji', 'id_kelas' => $kelas->id_kelas,
            'password' => 'rahasia123', 'password_confirmation' => 'salah'];
        $this->admin()->post(route('admin.guru.store'), $data)->assertSessionHasErrors('password');
        $this->assertDatabaseCount('guru', 0);
        $data['password_confirmation'] = $data['password'];
        $this->admin()->post(route('admin.guru.store'), $data)->assertRedirect(route('admin.guru.index'));

        $guru = Guru::firstOrFail();
        $this->assertSame($kelas->id_kelas, $guru->kelas->id_kelas);
        $this->assertTrue(Hash::check($data['password'], $guru->password));
        $this->admin()->get(route('admin.kelas.index'))->assertSee('Guru Uji');

        $data['username'] = 'gurulain';
        $this->admin()->post(route('admin.guru.store'), $data)->assertSessionHasErrors('id_kelas');
        $this->admin()->get(route('admin.guru.edit', $guru))->assertSee('X TKJ 1');
        $this->admin()->delete(route('admin.kelas.destroy', $kelas))->assertSessionHas('error');
    }

    public function test_guru_bisa_ditambah_tanpa_kelas_dan_kelas_fiktif_ditolak(): void
    {
        $data = ['nama' => 'Guru Uji', 'username' => 'guruuji', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'id_kelas' => 999];
        $this->admin()->post(route('admin.guru.store'), $data)->assertSessionHasErrors('id_kelas');
        $data['id_kelas'] = null;
        $this->admin()->post(route('admin.guru.store'), $data)->assertRedirect(route('admin.guru.index'));
        $this->assertNull(Guru::firstOrFail()->id_kelas);
    }

    public function test_field_siswa_dan_kelas_yang_wajib_divalidasi(): void
    {
        $this->admin()->post(route('admin.siswa.store'), [])->assertSessionHasErrors(['nis', 'nama', 'jenis_kelamin', 'id_kelas']);
        $this->admin()->post(route('admin.kelas.store'), [])->assertSessionHasErrors(['nama_kelas', 'jurusan', 'tingkat']);
    }
}
