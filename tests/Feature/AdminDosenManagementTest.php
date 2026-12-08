<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDosenManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_prodi_can_create_update_and_delete_dosen_in_their_prodi(): void
    {
        $adminTi = User::factory()->create([
            'name' => 'Admin Prodi TI',
            'role' => 'admin',
            'jurusan' => 'TI',
            'prodi' => 'Teknik Informatika (D4)',
            'identifier' => 'ADM-TI-10',
        ]);

        // Halaman tab Data Dosen dapat diakses
        $this->actingAs($adminTi)
            ->get(route('dashboard.admin', ['tab' => 'dosen']))
            ->assertOk()
            ->assertSee('Tambah Dosen Prodi TI')
            ->assertSee('Daftar Dosen Prodi TI');

        // Tambah dosen baru prodi TI
        $this->actingAs($adminTi)
            ->post(route('admin.dosen.store'), [
                'identifier' => '198801012015041001',
                'name' => 'Dr. Andi Pratama, M.Kom.',
                'email' => 'andi.pratama@pnj.ac.id',
                'phone' => '081234567890',
                'prodi' => 'Teknik Informatika (D4)',
            ])
            ->assertRedirect(route('dashboard.admin', ['tab' => 'dosen']))
            ->assertSessionHas('success');

        $dosen = User::where('identifier', '198801012015041001')->firstOrFail();
        $this->assertSame('dosen', $dosen->role);
        $this->assertSame('TI', $dosen->jurusan);
        $this->assertTrue(Hash::check('password123', $dosen->password));

        // Update dosen prodi TI
        $this->actingAs($adminTi)
            ->put(route('admin.dosen.update', $dosen), [
                'identifier' => '198801012015041001',
                'name' => 'Dr. Andi Pratama, S.Kom., M.Kom.',
                'email' => 'andi.pratama@pnj.ac.id',
                'phone' => '081299998888',
                'prodi' => 'Teknik Informatika (D4)',
            ])
            ->assertRedirect(route('dashboard.admin', ['tab' => 'dosen']))
            ->assertSessionHas('success');

        $dosen->refresh();
        $this->assertSame('Dr. Andi Pratama, S.Kom., M.Kom.', $dosen->name);
        $this->assertSame('081299998888', $dosen->phone);

        // Mahasiswa bimbingan dilepas dengan aman saat dosen dihapus
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'dosen_id' => $dosen->id,
            'identifier' => '2107411099',
        ]);

        $this->actingAs($adminTi)
            ->delete(route('admin.dosen.destroy', $dosen))
            ->assertRedirect(route('dashboard.admin', ['tab' => 'dosen']))
            ->assertSessionHas('info');

        $this->assertDatabaseMissing('users', ['id' => $dosen->id]);
        $this->assertNull($student->fresh()->dosen_id);
    }

    public function test_admin_prodi_cannot_manage_dosen_from_another_prodi_and_validation_is_strict(): void
    {
        $adminTi = User::factory()->create([
            'role' => 'admin',
            'jurusan' => 'TI',
            'identifier' => 'ADM-TI-11',
        ]);

        $dosenTmj = User::factory()->create([
            'name' => 'Dosen TMJ',
            'role' => 'dosen',
            'jurusan' => 'TMJ',
            'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            'identifier' => '198901012015041009',
        ]);

        // Validasi required menolak payload kosong
        $this->actingAs($adminTi)
            ->post(route('admin.dosen.store'), [])
            ->assertSessionHasErrors(['name', 'identifier', 'email', 'prodi', 'phone']);

        // Admin TI ditolak saat mencoba menambahkan dosen TMJ
        $this->actingAs($adminTi)
            ->post(route('admin.dosen.store'), [
                'identifier' => '199001012016041002',
                'name' => 'Dosen Lintas Prodi',
                'email' => 'lintas.prodi@pnj.ac.id',
                'phone' => '081200001111',
                'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            ])
            ->assertForbidden();

        // Admin TI ditolak saat mencoba edit / hapus dosen TMJ
        $this->actingAs($adminTi)
            ->put(route('admin.dosen.update', $dosenTmj), [
                'identifier' => $dosenTmj->identifier,
                'name' => 'Ubah Nama',
                'email' => $dosenTmj->email,
                'phone' => '081200002222',
                'prodi' => 'Teknik Multimedia dan Jaringan (D4)',
            ])
            ->assertForbidden();

        $this->actingAs($adminTi)
            ->delete(route('admin.dosen.destroy', $dosenTmj))
            ->assertForbidden();

        // Mahasiswa ditolak menambahkan dosen
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'jurusan' => 'TI',
            'identifier' => '2107411055',
        ]);

        $this->actingAs($mahasiswa)
            ->post(route('admin.dosen.store'), [
                'identifier' => '199101012017041003',
                'name' => 'Dosen Ilegal',
                'email' => 'ilegal@pnj.ac.id',
                'phone' => '081200003333',
                'prodi' => 'Teknik Informatika (D4)',
            ])
            ->assertForbidden();
    }
}
