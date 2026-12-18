<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_message_appears_in_admin_queue_and_can_be_resolved(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $this->get(route('help.create'))->assertOk()->assertSee('Form bantuan');
        $this->post(route('help.store'), [
            'name' => 'Ayu', 'email' => 'ayu@example.com', 'subject' => 'Tidak bisa masuk', 'message' => 'Akun saya gagal masuk sejak pagi.',
        ])->assertRedirectToRoute('help.create')->assertSessionHas('status');
        $help = HelpRequest::query()->sole();
        $this->assertDatabaseHas('help_requests', ['id' => $help->id, 'email' => 'ayu@example.com', 'status' => 'open']);

        $this->get(route('admin.bantuan.index'))->assertRedirectToRoute('login');
        $this->actingAs($admin)->get(route('admin.bantuan.index'))->assertOk()->assertSeeText('Tidak bisa masuk');
        $this->get(route('admin.bantuan.show', $help))->assertOk()->assertSeeText('Akun saya gagal masuk sejak pagi.');
        $this->patch(route('admin.bantuan.update', $help))->assertRedirectToRoute('admin.bantuan.show', $help);
        $this->assertDatabaseHas('help_requests', ['id' => $help->id, 'status' => 'resolved', 'resolved_by' => $admin->id]);
    }

    public function test_logged_in_help_uses_account_identity_and_other_roles_cannot_read_queue(): void
    {
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $this->actingAs($student)->post(route('help.store'), [
            'name' => 'Nama palsu', 'email' => 'fake@example.com', 'subject' => 'Tugas', 'message' => 'Tolong cek akses tugas saya.',
        ])->assertRedirectToRoute('help.create');
        $this->assertDatabaseHas('help_requests', ['user_id' => $student->id, 'name' => $student->name, 'email' => $student->email]);
        $this->get(route('admin.bantuan.index'))->assertForbidden();
        $this->get(route('admin.bantuan.show', HelpRequest::query()->sole()))->assertForbidden();
    }

    public function test_help_form_requires_a_real_message(): void
    {
        $this->post(route('help.store'), ['name' => 'Ayu', 'email' => 'ayu@example.com', 'subject' => 'Masuk', 'message' => 'Pendek'])
            ->assertSessionHasErrors('message');
        $this->assertDatabaseCount('help_requests', 0);
    }
}
