<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class KelasPraktikumTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_classes_and_their_assistants(): void
    {
        $course = MataKuliah::factory()->create(['nama' => 'Pemrograman Web']);
        $kelas = KelasPraktikum::factory()->for($course, 'mataKuliah')->create(['kode' => '24-04']);
        $assistant = User::factory()->withRole(UserRole::Asprak)->create(['name' => 'Dian Puspita']);
        $kelas->asisten()->attach($assistant);

        $this->signInAsAdmin()->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertSeeText('Pemrograman Web')
            ->assertSeeText('24-04')
            ->assertSeeText('Dian Puspita');

        $this->get(route('admin.kelas.create'))->assertOk()
            ->assertSeeText('Bobot penilaian')
            ->assertSeeText('Belum ditugaskan')
            ->assertDontSee('name="asisten_ids[]"', false);
    }

    public function test_admin_can_create_a_class_without_an_assistant_assignment(): void
    {
        $course = MataKuliah::factory()->create();

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course, [
            'kode' => 'if-04',
        ]))->assertRedirectToRoute('admin.kelas.index')
            ->assertSessionHas('status', 'Kelas IF-04 berhasil dibuat.');

        $kelas = KelasPraktikum::query()->sole();
        $this->assertDatabaseHas('kelas_praktikum', [
            'id' => $kelas->id,
            'mata_kuliah_id' => $course->id,
            'kode' => 'IF-04',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
            'bobot_tp' => 60,
            'bobot_tr' => 0,
            'bobot_kuis' => 40,
        ]);
        $this->assertSame([], $kelas->asisten()->pluck('users.id')->all());
    }

    public function test_admin_can_update_class_details_without_changing_its_assistants(): void
    {
        $course = MataKuliah::factory()->create();
        $kelas = KelasPraktikum::factory()->for($course, 'mataKuliah')->create(['kode' => '24-04']);
        $previousAssistant = User::factory()->withRole(UserRole::Asprak)->create();
        $kelas->asisten()->attach($previousAssistant);

        $this->signInAsAdmin()->get(route('admin.kelas.edit', $kelas))
            ->assertOk()
            ->assertSeeText($previousAssistant->name)
            ->assertSeeText('Penugasan Asprak ditentukan oleh Dosen Koordinator.')
            ->assertDontSee('name="asisten_ids[]"', false);
        $this->patch(route('admin.kelas.update', $kelas), $this->payload($course, [
            'semester' => 'Genap',
            'tahun_ajaran' => '2027/2028',
            'is_active' => '0',
            'bobot_tp' => 50,
            'bobot_tr' => 20,
            'bobot_kuis' => 30,
        ]))->assertRedirectToRoute('admin.kelas.index');

        $this->assertDatabaseHas('kelas_praktikum', [
            'id' => $kelas->id, 'semester' => 'Genap', 'tahun_ajaran' => '2027/2028',
            'is_active' => false, 'bobot_tp' => 50, 'bobot_tr' => 20, 'bobot_kuis' => 30,
        ]);
        $this->assertSame([$previousAssistant->id], $kelas->asisten()->pluck('users.id')->all());
    }

    public function test_weights_must_total_one_hundred_and_academic_years_must_be_consecutive(): void
    {
        $course = MataKuliah::factory()->create();

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course, [
            'bobot_kuis' => 25,
            'tahun_ajaran' => '2026/2028',
        ]))->assertSessionHasErrors([
            'bobot' => 'Total bobot TP, TR, dan kuis harus tepat 100%.',
            'tahun_ajaran' => 'Tahun ajaran harus terdiri dari dua tahun berurutan.',
        ]);

        $this->assertDatabaseCount('kelas_praktikum', 0);
    }

    public function test_an_out_of_range_weight_is_rejected_even_if_the_total_is_one_hundred(): void
    {
        $course = MataKuliah::factory()->create();

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course, [
            'bobot_tp' => 110, 'bobot_tr' => -10, 'bobot_kuis' => 0,
        ]))->assertSessionHasErrors(['bobot_tp', 'bobot_tr']);

        $this->assertDatabaseCount('kelas_praktikum', 0);
    }

    public function test_admin_cannot_change_assistants_with_a_crafted_class_update(): void
    {
        $course = MataKuliah::factory()->create();
        $kelas = KelasPraktikum::factory()->for($course, 'mataKuliah')->create(['kode' => '24-04']);
        $previousAssistant = User::factory()->withRole(UserRole::Asprak)->create();
        $newAssistant = User::factory()->withRole(UserRole::Asprak)->create();
        $kelas->asisten()->attach($previousAssistant);

        $this->signInAsAdmin()->patch(route('admin.kelas.update', $kelas), $this->payload($course, [
            'kode' => '24-05',
            'asisten_ids' => [$newAssistant->id],
        ]))->assertSessionHasErrors(['asisten_ids' => 'Penugasan Asprak hanya dapat diubah oleh Dosen Koordinator.']);

        $this->assertDatabaseHas('kelas_praktikum', ['id' => $kelas->id, 'kode' => '24-04']);
        $this->assertSame([$previousAssistant->id], $kelas->asisten()->pluck('users.id')->all());
    }

    public function test_admin_cannot_assign_assistants_while_creating_a_class(): void
    {
        $course = MataKuliah::factory()->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create();

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course, [
            'asisten_ids' => [$assistant->id],
        ]))->assertSessionHasErrors(['asisten_ids' => 'Penugasan Asprak hanya dapat diubah oleh Dosen Koordinator.']);

        $this->assertDatabaseCount('kelas_praktikum', 0);
        $this->assertDatabaseCount('asisten_kelas_praktikum', 0);
    }

    public function test_a_new_class_requires_an_active_course(): void
    {
        $course = MataKuliah::factory()->inactive()->create();

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course))
            ->assertSessionHasErrors(['mata_kuliah_id' => 'Pilih mata kuliah yang aktif.']);

        $this->assertDatabaseCount('kelas_praktikum', 0);
    }

    public function test_editing_does_not_silently_remove_existing_inactive_assignments(): void
    {
        $course = MataKuliah::factory()->inactive()->create();
        $kelas = KelasPraktikum::factory()->for($course, 'mataKuliah')->create(['kode' => '24-04']);
        $assistant = User::factory()->withRole(UserRole::Asprak)->create(['is_active' => false]);
        $kelas->asisten()->attach($assistant);

        $this->signInAsAdmin()->get(route('admin.kelas.edit', $kelas))
            ->assertOk()->assertSeeText('penugasan lama');
        $this->patch(route('admin.kelas.update', $kelas), $this->payload($course, [
            'is_active' => '0',
        ]))->assertRedirectToRoute('admin.kelas.index');

        $this->assertDatabaseHas('kelas_praktikum', ['id' => $kelas->id, 'mata_kuliah_id' => $course->id, 'is_active' => false]);
        $this->assertSame([$assistant->id], $kelas->asisten()->pluck('users.id')->all());
    }

    public function test_class_codes_are_unique_within_a_course_and_period(): void
    {
        $course = MataKuliah::factory()->create();
        KelasPraktikum::factory()->for($course, 'mataKuliah')->create([
            'kode' => '24-04', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027',
        ]);

        $this->signInAsAdmin()->post(route('admin.kelas.store'), $this->payload($course))
            ->assertSessionHasErrors(['kode' => 'Kode kelas ini sudah dipakai pada mata kuliah dan periode yang sama.']);

        $this->post(route('admin.kelas.store'), $this->payload($course, ['semester' => 'Genap']))
            ->assertRedirectToRoute('admin.kelas.index');

        $this->assertDatabaseCount('kelas_praktikum', 2);
    }

    public function test_guest_cannot_create_a_class(): void
    {
        $this->post(route('admin.kelas.store'))->assertRedirectToRoute('login');
    }

    #[TestWith([UserRole::SuperAdmin])]
    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_non_admin_cannot_manage_classes(UserRole $role): void
    {
        $user = User::factory()->withRole($role)->create();
        $kelas = KelasPraktikum::factory()->create();

        $this->actingAs($user)->get(route('admin.kelas.index'))->assertForbidden();
        $this->post(route('admin.kelas.store'))->assertForbidden();
        $this->patch(route('admin.kelas.update', $kelas))->assertForbidden();
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(MataKuliah $course, array $overrides = []): array
    {
        return [
            'mata_kuliah_id' => $course->id,
            'kode' => '24-04',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'is_active' => '1',
            'bobot_tp' => 60,
            'bobot_tr' => 0,
            'bobot_kuis' => 40,
            ...$overrides,
        ];
    }

    private function signInAsAdmin(): self
    {
        return $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    }
}
