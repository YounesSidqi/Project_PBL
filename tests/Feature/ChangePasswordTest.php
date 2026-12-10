<?php

namespace Tests\Feature;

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
}
