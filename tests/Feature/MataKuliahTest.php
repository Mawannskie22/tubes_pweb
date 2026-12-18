<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MataKuliahTest extends TestCase
{
    use RefreshDatabase;

    public function test_mata_kuliah_list_is_visible(): void
    {
        MataKuliah::factory()->create(['kode' => 'PW-201', 'nama' => 'Pemrograman Web']);

        $this->signInAsAdmin()->get('/admin/mata-kuliah')
            ->assertOk()
            ->assertSee('PW-201')
            ->assertSee('Pemrograman Web');
    }

    public function test_a_mata_kuliah_can_be_created(): void
    {
        $this->signInAsAdmin()->post('/admin/mata-kuliah', [
            'kode' => 'JK-205',
            'nama' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 'Ganjil',
        ])->assertRedirect(route('admin.mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', [
            'kode' => 'JK-205',
            'nama' => 'Jaringan Komputer',
            'is_active' => true,
        ]);
    }

    public function test_kode_must_be_unique(): void
    {
        MataKuliah::factory()->create(['kode' => 'PW-201']);

        $this->signInAsAdmin()->post('/admin/mata-kuliah', [
            'kode' => 'PW-201',
            'nama' => 'Duplikat',
            'sks' => 3,
            'semester' => 'Ganjil',
        ])->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('mata_kuliah', 1);
    }

    public function test_sks_must_be_between_one_and_six(): void
    {
        $this->signInAsAdmin()->post('/admin/mata-kuliah', [
            'kode' => 'XX-100',
            'nama' => 'Uji Validasi',
            'sks' => 9,
            'semester' => 'Ganjil',
        ])->assertSessionHasErrors('sks');

        $this->assertDatabaseCount('mata_kuliah', 0);
    }

    public function test_admin_can_edit_course_details_and_keep_its_existing_code(): void
    {
        $course = MataKuliah::factory()->create([
            'kode' => 'PW-201', 'nama' => 'Pemrograman Web', 'semester' => 'Genap', 'is_active' => false,
        ]);

        $this->signInAsAdmin()->get(route('admin.mata-kuliah.edit', $course))
            ->assertOk()
            ->assertSee('value="Genap" selected', false)
            ->assertSeeText('Aktifkan');

        $this->patch(route('admin.mata-kuliah.update', $course), [
            'kode' => $course->kode,
            'nama' => 'Pemrograman Web Lanjut',
            'sks' => 4,
            'semester' => 'Ganjil',
            'is_active' => true,
        ])->assertRedirectToRoute('admin.mata-kuliah.index')
            ->assertSessionHas('status', 'Perubahan mata kuliah PW-201 berhasil disimpan.');

        $this->assertDatabaseHas('mata_kuliah', [
            'id' => $course->id,
            'kode' => 'PW-201',
            'nama' => 'Pemrograman Web Lanjut',
            'sks' => 4,
            'semester' => 'Ganjil',
            'is_active' => false,
        ]);
    }

    public function test_edit_rejects_a_code_already_used_by_another_course(): void
    {
        $course = MataKuliah::factory()->create(['kode' => 'PW-201']);
        $otherCourse = MataKuliah::factory()->create(['kode' => 'AP-203']);

        $this->signInAsAdmin()->from(route('admin.mata-kuliah.edit', $course))
            ->patch(route('admin.mata-kuliah.update', $course), [
                'kode' => $otherCourse->kode,
                'nama' => 'Nama yang belum disimpan',
                'sks' => 3,
                'semester' => 'Genap',
            ])->assertRedirectToRoute('admin.mata-kuliah.edit', $course)
            ->assertSessionHasErrors(['kode' => 'Kode mata kuliah sudah dipakai.'])
            ->assertSessionHasInput('nama', 'Nama yang belum disimpan');

        $this->assertDatabaseHas('mata_kuliah', ['id' => $course->id, 'kode' => 'PW-201', 'nama' => $course->nama]);
    }

    #[TestWith([true, false, 'dinonaktifkan', 'Nonaktif'])]
    #[TestWith([false, true, 'diaktifkan', 'Aktif'])]
    public function test_admin_can_set_the_course_status(bool $previousStatus, bool $newStatus, string $feedback, string $label): void
    {
        $course = MataKuliah::factory()->create(['is_active' => $previousStatus]);

        $this->signInAsAdmin()->patch(route('admin.mata-kuliah.status.update', $course), [
            'is_active' => $newStatus ? '1' : '0',
            'nama' => 'Tidak diubah',
        ])->assertRedirectToRoute('admin.mata-kuliah.edit', $course)
            ->assertSessionHas('status', 'Mata kuliah '.$course->kode.' '.$feedback.'.');

        $this->assertDatabaseHas('mata_kuliah', ['id' => $course->id, 'is_active' => $newStatus, 'nama' => $course->nama]);
        $this->get(route('admin.mata-kuliah.index'))->assertOk()->assertSeeText($label);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $course = MataKuliah::factory()->create(['is_active' => true]);

        $this->signInAsAdmin()->from(route('admin.mata-kuliah.edit', $course))
            ->patch(route('admin.mata-kuliah.status.update', $course), ['is_active' => 'other'])
            ->assertRedirectToRoute('admin.mata-kuliah.edit', $course)
            ->assertSessionHasErrors(['is_active' => 'Status mata kuliah tidak valid.']);

        $this->assertDatabaseHas('mata_kuliah', ['id' => $course->id, 'is_active' => true]);
    }

    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_non_admin_cannot_edit_a_course_or_change_its_status(UserRole $role): void
    {
        $course = MataKuliah::factory()->create(['is_active' => true]);
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)->get(route('admin.mata-kuliah.edit', $course))->assertForbidden();
        $this->patch(route('admin.mata-kuliah.update', $course), [
            'kode' => $course->kode, 'nama' => 'Tidak diizinkan', 'sks' => 3, 'semester' => 'Ganjil',
        ])->assertForbidden();
        $this->patch(route('admin.mata-kuliah.status.update', $course), ['is_active' => '0'])->assertForbidden();

        $this->assertDatabaseHas('mata_kuliah', ['id' => $course->id, 'nama' => $course->nama, 'is_active' => true]);
    }

    private function signInAsAdmin(): self
    {
        return $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    }
}
