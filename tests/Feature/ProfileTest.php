<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_ditolak_mengakses_profil(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_admin_dapat_mengubah_profil_tanpa_mengubah_password(): void
    {
        $admin = Admin::create([
            'nama' => 'Admin Lama',
            'username' => 'adminlama',
            'password' => 'passwordlama',
            'email' => 'lama@example.com',
        ]);

        $this->withSession([
            'auth_role' => 'admin',
            'auth_id' => $admin->id_admin,
            'auth_nama' => 'Admin Lama',
        ])
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil');

        $this->withSession([
            'auth_role' => 'admin',
            'auth_id' => $admin->id_admin,
            'auth_nama' => 'Admin Lama',
        ])->put(route('profile.update'), [
            'nama' => 'Admin Baru',
            'username' => 'adminbaru',
            'password' => '',
            'email' => 'baru@example.com',
        ])->assertRedirect(route('admin.dashboard'));

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->nama);
        $this->assertSame('adminbaru', $admin->username);
        $this->assertSame('baru@example.com', $admin->email);
        $this->assertTrue(Hash::check('passwordlama', $admin->password));
    }

    public function test_guru_dapat_mengubah_profil_dan_foto_dan_kembali_ke_dashboard(): void
    {
        Storage::fake('public');

        $guru = Guru::create([
            'nip' => '198001',
            'nama' => 'Guru Lama',
            'username' => 'gurulama',
            'password' => 'passwordlama',
            'email' => 'guru@example.com',
            'no_hp' => '0811111111',
        ]);

        $this->withSession([
            'auth_role' => 'guru',
            'auth_id' => $guru->id_guru,
            'auth_nama' => 'Guru Lama',
        ])
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('NIP')
            ->assertSee('Foto Profil')
            ->assertSee('type="file"', false);

        $foto = UploadedFile::fake()->createWithContent(
            'profil.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=')
        );
        $this->withSession([
            'auth_role' => 'guru',
            'auth_id' => $guru->id_guru,
            'auth_nama' => 'Guru Lama',
        ])->put(route('profile.update'), [
            'nip' => '198002',
            'nama' => 'Guru Baru',
            'username' => 'gurubaruu',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
            'email' => 'guru-baru@example.com',
            'no_hp' => '0822222222',
            'foto_profil' => $foto,
        ])->assertRedirect(route('guru.dashboard'));

        $guru->refresh();
        $this->assertSame('198002', $guru->nip);
        $this->assertSame('Guru Baru', $guru->nama);
        $this->assertSame('gurubaruu', $guru->username);
        $this->assertSame('guru-baru@example.com', $guru->email);
        $this->assertSame('0822222222', $guru->no_hp);
        $this->assertTrue(Hash::check('passwordbaru', $guru->password));
        $this->assertNotNull($guru->foto_profil);
        Storage::disk('public')->assertExists($guru->foto_profil);
        $this->assertSame($guru->foto_profil, session('auth_foto_profil'));
    }

    public function test_password_profil_tidak_diubah_jika_konfirmasi_salah(): void
    {
        $admin = Admin::create([
            'nama' => 'Admin Uji', 'username' => 'adminuji', 'password' => 'passwordlama',
        ]);
        $this->withSession(['auth_role' => 'admin', 'auth_id' => $admin->id_admin])
            ->put(route('profile.update'), [
                'nama' => 'Admin Uji', 'username' => 'adminuji',
                'password' => 'passwordbaru', 'password_confirmation' => 'berbeda',
            ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('passwordlama', $admin->fresh()->password));
    }
}
