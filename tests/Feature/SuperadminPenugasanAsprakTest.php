<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\KelasPraktikum;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SuperadminPenugasanAsprakTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_or_change_asprak_assignments(): void
    {
        $kelas = KelasPraktikum::factory()->create();

        $this->get(route('superadmin.penugasan.index'))->assertRedirectToRoute('login');
        $this->get(route('superadmin.penugasan.edit', $kelas))->assertRedirectToRoute('login');
        $this->patch(route('superadmin.penugasan.update', $kelas))->assertRedirectToRoute('login');
    }

    #[TestWith([UserRole::Admin])]
    #[TestWith([UserRole::Asprak])]
    #[TestWith([UserRole::Praktikan])]
    public function test_only_superadmin_can_manage_assignments(UserRole $role): void
    {
        $actor = User::factory()->withRole($role)->create();
        $kelas = KelasPraktikum::factory()->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create();

        $this->actingAs($actor)->get(route('superadmin.penugasan.index'))->assertForbidden();
        $this->get(route('superadmin.penugasan.edit', $kelas))->assertForbidden();
        $this->patch(route('superadmin.penugasan.update', $kelas), ['asisten_ids' => [$assistant->id]])->assertForbidden();

        $this->assertDatabaseCount('asisten_kelas_praktikum', 0);
    }

    public function test_superadmin_can_see_current_assignments_and_active_workloads(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create(['name' => 'Nadia Asprak']);
        $activeClass = KelasPraktikum::factory()->create(['kode' => 'AP-A']);
        $inactiveClass = KelasPraktikum::factory()->create(['kode' => 'AP-B', 'is_active' => false]);
        KelasPraktikum::factory()->create(['kode' => 'AP-C']);
        $activeClass->asisten()->attach($assistant);
        $inactiveClass->asisten()->attach($assistant);

        $this->actingAs($dosen)->get(route('superadmin.penugasan.index'))
            ->assertOk()
            ->assertSeeText('AP-A')
            ->assertSeeText('AP-B')
            ->assertSeeText('AP-C')
            ->assertSeeText('Belum ditugaskan')
            ->assertSeeText($assistant->name)
            ->assertViewHas('assistants', fn ($assistants): bool => (int) $assistants->first()->kelas_aktif_count === 1);

        $this->get(route('superadmin.penugasan.edit', $activeClass))
            ->assertOk()
            ->assertSeeText('1 kelas aktif');
    }

    public function test_superadmin_can_replace_assistants_and_access_changes_immediately(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $oldAssistant = User::factory()->withRole(UserRole::Asprak)->create();
        $newAssistants = User::factory()->withRole(UserRole::Asprak)->count(2)->create();
        $kelas = KelasPraktikum::factory()->create(['kode' => 'AP-A']);
        $kelas->asisten()->attach($oldAssistant);
        $task = TugasPraktikum::factory()->for($kelas, 'kelasPraktikum')->create();

        $this->actingAs($oldAssistant)->get(route('asprak.tugas.edit', $task))->assertOk();
        $this->actingAs($newAssistants->first())->get(route('asprak.tugas.edit', $task))->assertNotFound();

        $this->actingAs($dosen)->patch(route('superadmin.penugasan.update', $kelas), [
            'asisten_ids' => $newAssistants->modelKeys(),
        ])->assertRedirectToRoute('superadmin.penugasan.index')
            ->assertSessionHas('status', 'Penugasan Asprak kelas AP-A berhasil disimpan.');

        $this->assertEqualsCanonicalizing($newAssistants->modelKeys(), $kelas->asisten()->pluck('users.id')->all());
        $this->actingAs($oldAssistant)->get(route('asprak.tugas.edit', $task))->assertNotFound();
        foreach ($newAssistants as $assistant) {
            $this->actingAs($assistant)->get(route('asprak.tugas.edit', $task))->assertOk();
        }
    }

    public function test_superadmin_can_remove_all_assistants_from_a_class(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $kelas = KelasPraktikum::factory()->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create();
        $kelas->asisten()->attach($assistant);

        $this->actingAs($dosen)->patch(route('superadmin.penugasan.update', $kelas), [])
            ->assertRedirectToRoute('superadmin.penugasan.index');

        $this->assertDatabaseCount('asisten_kelas_praktikum', 0);
        $this->actingAs($assistant)->get(route('asprak.tugas.create'))->assertOk()->assertDontSeeText($kelas->kode);
    }

    #[TestWith([UserRole::Admin, true])]
    #[TestWith([UserRole::Praktikan, true])]
    #[TestWith([UserRole::Asprak, false])]
    public function test_invalid_or_inactive_accounts_cannot_be_assigned(UserRole $role, bool $active): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $kelas = KelasPraktikum::factory()->create();
        $currentAssistant = User::factory()->withRole(UserRole::Asprak)->create();
        $invalidAssistant = User::factory()->withRole($role)->create(['is_active' => $active]);
        $kelas->asisten()->attach($currentAssistant);

        $this->actingAs($dosen)->patch(route('superadmin.penugasan.update', $kelas), [
            'asisten_ids' => [$invalidAssistant->id],
        ])->assertSessionHasErrors(['asisten_ids.0' => 'Pilih hanya akun Asprak yang aktif.']);

        $this->assertSame([$currentAssistant->id], $kelas->asisten()->pluck('users.id')->all());
    }

    public function test_duplicate_or_malformed_assistant_selection_is_rejected(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $kelas = KelasPraktikum::factory()->create();
        $assistant = User::factory()->withRole(UserRole::Asprak)->create();

        $this->actingAs($dosen)->patch(route('superadmin.penugasan.update', $kelas), [
            'asisten_ids' => [$assistant->id, $assistant->id],
        ])->assertSessionHasErrors(['asisten_ids.0' => 'Asprak yang sama hanya boleh dipilih sekali.']);
        $this->patch(route('superadmin.penugasan.update', $kelas), [
            'asisten_ids' => 'invalid',
        ])->assertSessionHasErrors(['asisten_ids' => 'Pilih Asprak dari daftar.']);

        $this->assertDatabaseCount('asisten_kelas_praktikum', 0);
    }

    public function test_inactive_old_assignment_is_shown_before_it_is_replaced(): void
    {
        $dosen = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $kelas = KelasPraktikum::factory()->create();
        $inactiveAssistant = User::factory()->withRole(UserRole::Asprak)->create(['is_active' => false]);
        $kelas->asisten()->attach($inactiveAssistant);

        $this->actingAs($dosen)->get(route('superadmin.penugasan.edit', $kelas))
            ->assertOk()
            ->assertSeeText('Penugasan lama')
            ->assertSeeText($inactiveAssistant->name)
            ->assertDontSee('value="'.$inactiveAssistant->id.'"', false);

        $this->patch(route('superadmin.penugasan.update', $kelas), [])
            ->assertRedirectToRoute('superadmin.penugasan.index');

        $this->assertDatabaseCount('asisten_kelas_praktikum', 0);
    }
}
