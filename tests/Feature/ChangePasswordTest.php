<?php

namespace Tests\Feature;

use App\Models\Industri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_change_password_independently_and_login_with_new_password(): void
    {
        $mahasiswa = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'identifier' => '2107411002',
            'email' => 'ahmad.fauzi@stu.pnj.ac.id',
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'password' => Hash::make('password123'),
        ]);

        // Menu Ubah Password muncul dan dapat dibuka langsung dari dashboard mahasiswa
        $this->actingAs($mahasiswa)
            ->get(route('dashboard.mahasiswa'))
            ->assertOk()
            ->assertSee('Ubah Password')
            ->assertSee(route('password.edit'), false);

        $this->actingAs($mahasiswa)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Ubah Password')
            ->assertSee('Password Saat Ini')
            ->assertSee('Password Baru');

        // Ubah password mandiri
        $this->actingAs($mahasiswa)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'rahasiaBaru2026',
                'password_confirmation' => 'rahasiaBaru2026',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('success');

        $mahasiswa->refresh();
        $this->assertTrue(Hash::check('rahasiaBaru2026', $mahasiswa->password));
        $this->assertFalse(Hash::check('password123', $mahasiswa->password));

        // Logout lalu login menggunakan password baru berhasil
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'identifier' => '2107411002',
            'password' => 'rahasiaBaru2026',
            'role' => 'mahasiswa',
        ])->assertRedirect(route('dashboard.mahasiswa'));

        $this->assertAuthenticatedAs($mahasiswa);
    }

    public function test_change_password_validates_current_password_confirmation_length_and_difference(): void
    {
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'identifier' => '2107411050',
            'password' => Hash::make('password123'),
        ]);

        // Guest tidak boleh mengakses halaman ubah password
        $this->get(route('password.edit'))->assertRedirect(route('login'));

        // Password saat ini salah
        $this->actingAs($mahasiswa)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'salah123',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        // Konfirmasi password tidak cocok
        $this->actingAs($mahasiswa)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'bedaPassword123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        // Password baru terlalu pendek (< 8 karakter)
        $this->actingAs($mahasiswa)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => '1234567',
                'password_confirmation' => '1234567',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        // Password baru sama dengan password saat ini
        $this->actingAs($mahasiswa)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        // Password lama tetap tidak berubah
        $this->assertTrue(Hash::check('password123', $mahasiswa->fresh()->password));
    }

    public function test_all_roles_can_see_menu_and_change_password_independently(): void
    {
        $roles = [
            ['role' => 'mahasiswa', 'dashboard' => 'dashboard.mahasiswa', 'loginRole' => 'mahasiswa', 'identifier' => '2107411091'],
            ['role' => 'dosen', 'dashboard' => 'dashboard.dosen', 'loginRole' => 'dosen', 'identifier' => '198503152010121091'],
            ['role' => 'industri', 'dashboard' => 'dashboard.industri', 'loginRole' => 'dudi', 'identifier' => 'DUDI-0091'],
            ['role' => 'admin', 'dashboard' => 'dashboard.admin', 'loginRole' => 'admin', 'identifier' => 'ADM-TI-091'],
            ['role' => 'kps', 'dashboard' => 'dashboard.kps', 'loginRole' => 'kps', 'identifier' => 'KPS-TI-091'],
        ];

        foreach ($roles as $config) {
            $user = User::factory()->create([
                'role' => $config['role'],
                'jurusan' => $config['role'] === 'industri' ? null : 'TI',
                'identifier' => $config['identifier'],
                'password' => Hash::make('password123'),
            ]);

            if ($config['role'] === 'industri') {
                Industri::create([
                    'user_id' => $user->id,
                    'nama_perusahaan' => 'PT Mitra Pengujian',
                    'bidang_usaha' => 'Teknologi Informasi',
                    'kota' => 'Jakarta',
                    'status_verifikasi' => 'acc',
                ]);
            }

            $newPassword = 'passwordBaru_'.$config['role'];

            // Dashboard setiap role menampilkan tombol Ubah Password
            $this->actingAs($user)
                ->get(route($config['dashboard']))
                ->assertOk()
                ->assertSee('Ubah Password')
                ->assertSee(route('password.edit'), false);

            // Setiap role dapat membuka halaman dan mengubah password sendiri
            $this->actingAs($user)
                ->get(route('password.edit'))
                ->assertOk()
                ->assertSee('Ubah Password');

            $this->actingAs($user)
                ->put(route('password.update'), [
                    'current_password' => 'password123',
                    'password' => $newPassword,
                    'password_confirmation' => $newPassword,
                ])
                ->assertRedirect(route('password.edit'))
                ->assertSessionHas('success');

            $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));

            // Logout dan verifikasi login dengan password baru
            $this->post(route('logout'))->assertRedirect(route('login'));

            $this->post(route('login.post'), [
                'identifier' => $config['identifier'],
                'password' => $newPassword,
                'role' => $config['loginRole'],
            ])->assertRedirect(route($config['dashboard']));

            $this->post(route('logout'));
        }
    }
}
