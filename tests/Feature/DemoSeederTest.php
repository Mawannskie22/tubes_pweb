<?php

namespace Tests\Feature;

use App\Actions\JudgeAlgorithmSubmission;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AttemptKuis;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\MateriPraktikum;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_creates_usable_data_and_can_run_twice_without_resetting_it(): void
    {
        config()->set('demo.password', 'DemoTest123!');
        Storage::fake('local');
        Queue::fake();

        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--no-interaction' => true])->assertSuccessful();

        $alya = User::query()->where('email', 'alya.praktikan@kampus.test')->sole();
        $bima = User::query()->where('email', 'bima.praktikan@kampus.test')->sole();
        $dosen = User::query()->where('email', 'dosen.demo@kampus.test')->sole();
        $admin = User::query()->where('email', 'admin.demo@kampus.test')->sole();
        $farhan = User::query()->where('email', 'farhan.asprak@kampus.test')->sole();
        $pendingClass = KelasPraktikum::query()->where('kode', 'AP-B')->sole();
        $this->assertTrue(Hash::check('DemoTest123!', $alya->password));
        $this->assertTrue(Hash::check('DemoTest123!', $dosen->password));
        $this->assertSame(UserRole::SuperAdmin, $dosen->role);
        $this->assertSame(UserRole::Asprak, $farhan->role);
        $this->assertDatabaseCount('users', 9);
        $this->assertSame(3, KelasPraktikum::query()->count());
        $this->assertSame([], $pendingClass->asisten()->pluck('users.id')->all());
        $this->assertSame(6, Enrollment::query()->count());
        $this->assertSame(4, Enrollment::query()->where('status', EnrollmentStatus::Approved)->count());
        $this->assertSame(5, TugasPraktikum::query()->count());
        $this->assertSame(4, Kuis::query()->count());
        $goQuiz = Kuis::query()->where('judul', 'Kuis 2 - Algoritma dan Dasar Go')->sole();
        $cppQuiz = Kuis::query()->where('judul', 'Kuis 2 - Array, Stack, dan Queue C++')->sole();
        $this->assertSame(10, $goQuiz->soal()->count());
        $this->assertSame(10, $cppQuiz->soal()->count());
        $this->assertSame(100, $goQuiz->soal()->sum('poin'));
        $this->assertSame(100, $cppQuiz->soal()->sum('poin'));
        $this->assertSame(2, MateriPraktikum::query()->count());
        $this->assertSame(5, SubmissionTugas::query()->count());
        $this->assertSame([70, 100], AttemptKuis::query()->orderBy('nilai')->pluck('nilai')->all());
        Queue::assertPushed(JudgeAlgorithmSubmission::class, 2);

        $goTask = TugasPraktikum::query()->where('judul', 'TP 1 - Penjumlahan Dua Bilangan')->sole();
        $cppTask = TugasPraktikum::query()->where('judul', 'TP 1 - Nilai Maksimum Array')->sole();
        $this->assertSame('go', $goTask->programmingLanguage());
        $this->assertSame('cpp', $cppTask->programmingLanguage());
        $this->assertSame(3, $goTask->testCases()->count());
        $this->assertSame(3, $cppTask->testCases()->count());
        $this->assertSame(2, MateriPraktikum::query()->get()->filter(fn (MateriPraktikum $material): bool => Storage::disk('local')->exists($material->file_path))->count());
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get(MateriPraktikum::query()->firstOrFail()->file_path));
        $this->actingAs($alya)->get(route('praktikan.tugas.show', $goTask))->assertOk()->assertSee('Penjumlahan Dua Bilangan');
        $this->actingAs($alya)->get(route('praktikan.kuis.index'))->assertOk()
            ->assertSeeText('Kuis 2 - Algoritma dan Dasar Go')
            ->assertSeeText('Kuis 2 - Array, Stack, dan Queue C++');

        $this->actingAs($dosen)->get(route('superadmin.dashboard.index'))->assertOk()->assertSeeText('AP-B');
        $this->patch(route('superadmin.penugasan.update', $pendingClass), ['asisten_ids' => [$farhan->id]])
            ->assertRedirectToRoute('superadmin.penugasan.index');
        $this->actingAs($farhan)->get(route('asprak.tugas.create'))->assertOk()->assertSeeText('AP-B');

        $goClass = KelasPraktikum::query()->where('kode', 'AP-A')->sole();
        $this->actingAs($dosen)->patch(route('superadmin.penugasan.update', $goClass), ['asisten_ids' => [$farhan->id]])
            ->assertRedirectToRoute('superadmin.penugasan.index');
        $this->actingAs($admin)->patch(route('superadmin.penugasan.update', $goClass), ['asisten_ids' => []])
            ->assertForbidden();

        $bima->update(['name' => 'Bima Sudah Diedit']);
        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--no-interaction' => true])->assertSuccessful();

        $this->assertSame('Bima Sudah Diedit', $bima->fresh()->name);
        $this->assertDatabaseCount('users', 9);
        $this->assertSame(3, KelasPraktikum::query()->count());
        $this->assertSame(6, Enrollment::query()->count());
        $this->assertSame(5, TugasPraktikum::query()->count());
        $this->assertSame(4, Kuis::query()->count());
        $this->assertSame(10, $goQuiz->soal()->count());
        $this->assertSame(10, $cppQuiz->soal()->count());
        $this->assertSame(5, SubmissionTugas::query()->count());
        $this->assertSame([$farhan->id], $pendingClass->asisten()->pluck('users.id')->all());
        $this->assertSame([$farhan->id], $goClass->asisten()->pluck('users.id')->all());
        Queue::assertPushed(JudgeAlgorithmSubmission::class, 2);
    }
}
