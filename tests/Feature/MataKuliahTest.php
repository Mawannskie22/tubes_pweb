<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MataKuliahTest extends TestCase
{
    use RefreshDatabase;

    public function test_mata_kuliah_list_is_visible(): void
    {
        MataKuliah::factory()->create(['kode' => 'PW-201', 'nama' => 'Pemrograman Web']);

        $this->get('/admin/mata-kuliah')
            ->assertOk()
            ->assertSee('PW-201')
            ->assertSee('Pemrograman Web');
    }

    public function test_a_mata_kuliah_can_be_created(): void
    {
        $this->post('/admin/mata-kuliah', [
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

        $this->post('/admin/mata-kuliah', [
            'kode' => 'PW-201',
            'nama' => 'Duplikat',
            'sks' => 3,
            'semester' => 'Ganjil',
        ])->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('mata_kuliah', 1);
    }

    public function test_sks_must_be_between_one_and_six(): void
    {
        $this->post('/admin/mata-kuliah', [
            'kode' => 'XX-100',
            'nama' => 'Uji Validasi',
            'sks' => 9,
            'semester' => 'Ganjil',
        ])->assertSessionHasErrors('sks');

        $this->assertDatabaseCount('mata_kuliah', 0);
    }
}
