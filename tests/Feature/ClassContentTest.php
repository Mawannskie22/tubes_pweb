<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MateriPraktikum;
use App\Models\TugasPraktikum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClassContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_asprak_can_save_a_draft_and_publish_it_for_an_enrolled_praktikan(): void
    {
        [$asprak, $kelas] = $this->assignedClass();
        $enrollment = Enrollment::factory()->for($kelas, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create();

        $this->actingAs($asprak)->get(route('asprak.tugas.create'))->assertOk()->assertSeeText($kelas->mataKuliah->nama);

        $this->post(route('asprak.tugas.store'), ['kelas_praktikum_id' => $kelas->id, ...$this->taskDetails()])
            ->assertRedirectToRoute('asprak.tugas.index');

        $task = TugasPraktikum::query()->sole();
        $this->assertDatabaseHas('tugas_praktikum', [
            'id' => $task->id, 'kelas_praktikum_id' => $kelas->id, 'tenggat_at' => '2027-01-15 11:30:00', 'published_at' => null,
        ]);

        $this->actingAs($enrollment->praktikan)->get(route('praktikan.tugas.index'))->assertOk()->assertDontSeeText($task->judul);
        $this->get(route('praktikan.tugas.show', $task))->assertNotFound();

        $this->actingAs($asprak)->patch(route('asprak.tugas.update', $task), $this->taskDetails(['published' => '1']))
            ->assertRedirectToRoute('asprak.tugas.index');

        $this->assertNotNull($task->fresh()->published_at);
        $this->actingAs($enrollment->praktikan)->get(route('praktikan.tugas.index'))->assertOk()->assertSeeText($task->judul);
        $this->get(route('praktikan.tugas.show', $task))->assertOk()->assertSeeText($task->deskripsi)->assertSeeText('15/01/2027 18:30 WIB');
    }

    public function test_asprak_cannot_manage_content_in_another_class(): void
    {
        Storage::fake('local');
        [$asprak, $assignedClass] = $this->assignedClass();
        $otherClass = KelasPraktikum::factory()->create();
        $task = TugasPraktikum::factory()->for($otherClass, 'kelasPraktikum')->create(['judul' => 'Tugas kelas lain']);
        $material = MateriPraktikum::factory()->for($otherClass, 'kelasPraktikum')->create(['judul' => 'Materi kelas lain']);

        $this->actingAs($asprak)->get(route('asprak.tugas.index'))->assertOk()->assertDontSeeText($task->judul);
        $this->get(route('asprak.materi.index'))->assertOk()->assertDontSeeText($material->judul);
        $this->get(route('asprak.tugas.create'))->assertSeeText($assignedClass->kode)->assertDontSeeText($otherClass->kode);
        $this->get(route('asprak.tugas.edit', $task))->assertNotFound();
        $this->get(route('asprak.materi.edit', $material))->assertNotFound();

        $this->post(route('asprak.tugas.store'), ['kelas_praktikum_id' => $otherClass->id, ...$this->taskDetails()])
            ->assertNotFound();
        $this->post(route('asprak.materi.store'), [
            'kelas_praktikum_id' => $otherClass->id, 'judul' => 'Modul', 'published' => '1', 'file' => $this->pdf(),
        ])->assertNotFound();
        $this->patch(route('asprak.tugas.update', $task), $this->taskDetails(['published' => '1']))->assertNotFound();
        $this->patch(route('asprak.materi.update', $material), [
            'judul' => 'Nama baru', 'published' => '1', 'file' => $this->pdf(),
        ])->assertNotFound();

        $this->assertDatabaseCount('tugas_praktikum', 1);
        $this->assertDatabaseCount('materi_praktikum', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_pdf_is_private_and_can_be_downloaded_only_when_published_and_enrolled(): void
    {
        $disk = Storage::fake('local');
        [$asprak, $kelas] = $this->assignedClass();
        $enrolled = Enrollment::factory()->for($kelas, 'kelasPraktikum')->reviewedAs(EnrollmentStatus::Approved)->create();
        $other = Enrollment::factory()->reviewedAs(EnrollmentStatus::Approved)->create();

        $this->actingAs($asprak)->get(route('asprak.materi.create'))->assertOk()->assertSeeText('File PDF');
        $this->post(route('asprak.materi.store'), [
            'kelas_praktikum_id' => $kelas->id, 'judul' => 'Modul Pengantar', 'published' => '0', 'file' => $this->pdf(),
        ])->assertRedirectToRoute('asprak.materi.index');

        $material = MateriPraktikum::query()->sole();
        $disk->assertExists($material->file_path);
        $this->actingAs($enrolled->praktikan)->get(route('praktikan.materi.index'))->assertOk()->assertDontSeeText($material->judul);
        $this->get(route('praktikan.materi.download', $material))->assertNotFound();

        $this->actingAs($asprak)->patch(route('asprak.materi.update', $material), [
            'judul' => 'Modul Pengantar', 'published' => '1',
        ])->assertRedirectToRoute('asprak.materi.index');
        $disk->assertExists($material->file_path);

        $this->actingAs($enrolled->praktikan)->get(route('praktikan.materi.index'))->assertOk()->assertSeeText($material->judul);
        $this->get(route('praktikan.materi.download', $material))->assertOk()->assertDownload('modul-pengantar.pdf');

        $this->actingAs($other->praktikan)->get(route('praktikan.materi.index'))->assertOk()->assertDontSeeText($material->judul);
        $this->get(route('praktikan.materi.download', $material))->assertNotFound();
    }

    public function test_asprak_can_replace_a_pdf_without_retaining_the_old_file(): void
    {
        $disk = Storage::fake('local');
        [$asprak, $kelas] = $this->assignedClass();
        $material = MateriPraktikum::factory()->published()->for($kelas, 'kelasPraktikum')->create();
        $existingPath = $material->file_path;
        $disk->put($existingPath, 'PDF sebelumnya');

        $this->actingAs($asprak)->patch(route('asprak.materi.update', $material), [
            'judul' => 'Modul revisi', 'published' => '0', 'file' => $this->pdf(),
        ])->assertRedirectToRoute('asprak.materi.index');

        $material->refresh();
        $this->assertNull($material->published_at);
        $this->assertNotSame($existingPath, $material->file_path);
        $disk->assertMissing($existingPath);
        $disk->assertExists($material->file_path);
    }

    #[TestWith([EnrollmentStatus::Pending])]
    #[TestWith([EnrollmentStatus::Rejected])]
    public function test_unapproved_praktikan_cannot_open_published_class_content(EnrollmentStatus $status): void
    {
        $kelas = KelasPraktikum::factory()->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        Enrollment::factory()->for($kelas, 'kelasPraktikum')->for($student, 'praktikan')->create(['status' => $status]);
        $task = TugasPraktikum::factory()->published()->for($kelas, 'kelasPraktikum')->create();
        $material = MateriPraktikum::factory()->published()->for($kelas, 'kelasPraktikum')->create();

        $this->actingAs($student)->get(route('praktikan.tugas.show', $task))->assertNotFound();
        $this->get(route('praktikan.materi.download', $material))->assertNotFound();
    }

    public function test_an_enrolled_praktikan_cannot_open_a_task_from_another_class(): void
    {
        $enrolled = Enrollment::factory()->reviewedAs(EnrollmentStatus::Approved)->create();
        $task = TugasPraktikum::factory()->published()->create();

        $this->actingAs($enrolled->praktikan)->get(route('praktikan.tugas.index'))->assertOk()->assertDontSeeText($task->judul);
        $this->get(route('praktikan.tugas.show', $task))->assertNotFound();
    }

    public function test_invalid_task_data_and_non_pdf_uploads_are_rejected(): void
    {
        $disk = Storage::fake('local');
        [$asprak, $kelas] = $this->assignedClass();

        $this->actingAs($asprak)->post(route('asprak.tugas.store'), [
            'kelas_praktikum_id' => $kelas->id, ...$this->taskDetails(['jenis' => 'lain', 'tenggat' => '2027-02-30T19:00']),
        ])->assertSessionHasErrors(['jenis', 'tenggat']);

        $this->post(route('asprak.materi.store'), [
            'kelas_praktikum_id' => $kelas->id, 'judul' => 'Modul', 'published' => '1',
            'file' => UploadedFile::fake()->create('modul.pdf', 10, 'text/plain'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('tugas_praktikum', 0);
        $this->assertDatabaseCount('materi_praktikum', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_praktikan_cannot_use_asprak_management_routes(): void
    {
        $student = User::factory()->withRole(UserRole::Praktikan)->create();

        $this->actingAs($student)->get(route('asprak.tugas.create'))->assertForbidden();
        $this->post(route('asprak.materi.store'))->assertForbidden();
    }

    /** @return array{User, KelasPraktikum} */
    private function assignedClass(): array
    {
        $kelas = KelasPraktikum::factory()->create();
        $asprak = User::factory()->withRole(UserRole::Asprak)->create();
        $kelas->asisten()->attach($asprak);

        return [$asprak, $kelas];
    }

    /** @param array<string, string> $changes
     * @return array<string, string>
     */
    private function taskDetails(array $changes = []): array
    {
        return [
            'judul' => 'Latihan routing',
            'deskripsi' => 'Susun route dan jalankan pengujian aplikasi.',
            'jenis' => 'TP',
            'tipe_pengumpulan' => 'repository',
            'tenggat' => '2027-01-15T18:30',
            'published' => '0',
            ...$changes,
        ];
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('modul.pdf', 20, 'application/pdf');
    }
}
