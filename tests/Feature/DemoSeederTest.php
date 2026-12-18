<?php

namespace Tests\Feature;

use App\Actions\JudgeAlgorithmSubmission;
use App\Enums\EnrollmentStatus;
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
        $this->assertTrue(Hash::check('DemoTest123!', $alya->password));
        $this->assertSame(2, KelasPraktikum::query()->count());
        $this->assertSame(6, Enrollment::query()->count());
        $this->assertSame(4, Enrollment::query()->where('status', EnrollmentStatus::Approved)->count());
        $this->assertSame(5, TugasPraktikum::query()->count());
        $this->assertSame(2, Kuis::query()->count());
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

        $bima->update(['name' => 'Bima Sudah Diedit']);
        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--no-interaction' => true])->assertSuccessful();

        $this->assertSame('Bima Sudah Diedit', $bima->fresh()->name);
        $this->assertSame(6, Enrollment::query()->count());
        $this->assertSame(5, TugasPraktikum::query()->count());
        $this->assertSame(5, SubmissionTugas::query()->count());
        Queue::assertPushed(JudgeAlgorithmSubmission::class, 2);
    }
}
