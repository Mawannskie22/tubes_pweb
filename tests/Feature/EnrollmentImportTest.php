<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EnrollmentImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'email,kode_mata_kuliah,kode_kelas,semester,tahun_ajaran';

    public function test_an_admin_can_preview_and_confirm_a_csv_without_duplicate_enrollment(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $kelas = $this->makeClass();
        $this->makeClass($kelas->mataKuliah, ['semester' => 'Genap']);
        $csv = "\xEF\xBB\xBF".str_replace(',', ';', self::HEADER)."\r\n"
            .'"'.strtoupper($student->email)."\";PW-201;24-04;ganjil;2026/2027\r\n";

        $this->actingAs($admin);
        $this->upload($csv)->assertRedirectToRoute('admin.enrollment.import.index');
        $this->assertDatabaseCount('enrollments', 0);
        $this->get(route('admin.enrollment.import.index'))->assertOk()->assertSeeText('Impor 1 pendaftaran');

        $token = session('enrollment_import.preview.token');
        $this->post(route('admin.enrollment.import.store'), ['token' => $token])
            ->assertRedirectToRoute('admin.enrollment.index')
            ->assertSessionHas('status', '1 pendaftaran berhasil diimpor.');

        $this->assertDatabaseHas('enrollments', [
            'praktikan_id' => $student->id, 'kelas_praktikum_id' => $kelas->id,
            'status' => 'approved', 'reviewed_by' => $admin->id, 'requested_at' => null,
        ]);

        $this->post(route('admin.enrollment.import.store'), ['token' => $token])->assertSessionHasErrors('import');
        $this->upload($csv)->assertRedirectToRoute('admin.enrollment.import.index');
        $this->get(route('admin.enrollment.import.index'))->assertOk()
            ->assertSeeText('Praktikan sudah terdaftar di kelas ini.')
            ->assertDontSeeText('Impor 1 pendaftaran');
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_preview_reports_missing_users_classes_and_duplicate_rows_without_saving_anything(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $this->makeClass();

        $rows = [
            $this->row($student),
            $this->row($student),
            'tidak.ada@example.test,PW-201,24-04,Ganjil,2026/2027',
            $this->row($student, '99-99'),
        ];

        $this->actingAs($admin);
        $this->upload(self::HEADER."\n".implode("\n", $rows))->assertRedirectToRoute('admin.enrollment.import.index');
        $this->get(route('admin.enrollment.import.index'))->assertOk()
            ->assertSeeText('1 baris valid')
            ->assertSeeText('3 perlu diperbaiki')
            ->assertSeeText('Duplikat baris 2 di file CSV.')
            ->assertSeeText('Email praktikan tidak ditemukan.')
            ->assertSeeText('Kelas tidak ditemukan untuk mata kuliah dan periode ini.')
            ->assertDontSeeText('Impor 1 pendaftaran');

        $this->post(route('admin.enrollment.import.store'), ['token' => session('enrollment_import.preview.token')])
            ->assertSessionHasErrors('import');
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_preview_rejects_a_pending_request_and_an_inactive_praktikan(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $kelas = $this->makeClass();
        $pending = Enrollment::factory()->for($kelas, 'kelasPraktikum')->create();
        $inactive = User::factory()->withRole(UserRole::Praktikan)->create(['is_active' => false]);

        $this->actingAs($admin);
        $this->upload(self::HEADER."\n".$this->row($pending->praktikan)."\n".$this->row($inactive))
            ->assertRedirectToRoute('admin.enrollment.import.index');
        $this->get(route('admin.enrollment.import.index'))->assertOk()
            ->assertSeeText('Permintaan masuk kelas ini masih menunggu tinjauan.')
            ->assertSeeText('Akun harus berperan Praktikan dan aktif.');

        $this->assertDatabaseHas('enrollments', ['id' => $pending->id, 'status' => 'pending']);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_confirm_rolls_back_the_entire_batch_if_another_admin_registered_a_row(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        [$firstStudent, $secondStudent] = User::factory()->withRole(UserRole::Praktikan)->count(2)->create()->all();
        $kelas = $this->makeClass();

        $this->actingAs($admin);
        $this->upload(self::HEADER."\n".$this->row($firstStudent)."\n".$this->row($secondStudent))
            ->assertRedirectToRoute('admin.enrollment.import.index');
        $token = session('enrollment_import.preview.token');

        Enrollment::factory()->for($kelas, 'kelasPraktikum')->for($secondStudent, 'praktikan')
            ->reviewedAs(EnrollmentStatus::Approved)->create(['reviewed_by' => $admin->id]);

        $this->from(route('admin.enrollment.import.index'))
            ->post(route('admin.enrollment.import.store'), ['token' => $token])
            ->assertRedirectToRoute('admin.enrollment.import.index')
            ->assertSessionHasErrors(['import' => 'Baris 3: Praktikan sudah terdaftar di kelas ini. Impor dibatalkan. Unggah CSV untuk membuat pratinjau baru.']);

        $this->assertDatabaseMissing('enrollments', ['praktikan_id' => $firstStudent->id]);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_confirm_rejects_a_class_that_changed_after_preview(): void
    {
        $admin = User::factory()->withRole(UserRole::Admin)->create();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $kelas = $this->makeClass();

        $this->actingAs($admin);
        $this->upload(self::HEADER."\n".$this->row($student))->assertRedirectToRoute('admin.enrollment.import.index');
        $token = session('enrollment_import.preview.token');
        $kelas->update(['tahun_ajaran' => '2027/2028']);

        $this->post(route('admin.enrollment.import.store'), ['token' => $token])->assertSessionHasErrors([
            'import' => 'Baris 2: Data praktikan atau kelas berubah sejak pratinjau dibuat. Impor dibatalkan. Unggah CSV untuk membuat pratinjau baru.',
        ]);
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_upload_rejects_an_incorrect_header_and_a_csv_without_rows(): void
    {
        $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());

        $this->upload("nama,kelas\nPraktikan,24-04\n")->assertSessionHasErrors('csv');
        $this->upload(self::HEADER."\n")->assertSessionHasErrors(['csv' => 'CSV belum berisi baris data.']);

        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_a_preview_cannot_be_confirmed_by_another_admin(): void
    {
        [$admin, $otherAdmin] = User::factory()->withRole(UserRole::Admin)->count(2)->create()->all();
        $student = User::factory()->withRole(UserRole::Praktikan)->create();
        $this->makeClass();

        $this->actingAs($admin);
        $this->upload(self::HEADER."\n".$this->row($student))->assertRedirectToRoute('admin.enrollment.import.index');
        $token = session('enrollment_import.preview.token');

        $this->actingAs($otherAdmin)->post(route('admin.enrollment.import.store'), ['token' => $token])
            ->assertSessionHasErrors('import');
        $this->assertDatabaseCount('enrollments', 0);
    }

    #[TestWith([UserRole::Praktikan])]
    #[TestWith([UserRole::Asprak])]
    public function test_non_admins_cannot_access_enrollment_import(UserRole $role): void
    {
        $this->actingAs(User::factory()->withRole($role)->create())
            ->get(route('admin.enrollment.import.index'))->assertForbidden();

        $this->upload(self::HEADER."\n")->assertForbidden();
        $this->post(route('admin.enrollment.import.store'))->assertForbidden();
    }

    private function upload(string $contents): TestResponse
    {
        return $this->from(route('admin.enrollment.import.index'))->post(route('admin.enrollment.import.preview'), [
            'csv' => UploadedFile::fake()->createWithContent('enrollment.csv', $contents),
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function makeClass(?MataKuliah $course = null, array $attributes = []): KelasPraktikum
    {
        $course ??= MataKuliah::factory()->create(['kode' => 'pw-201']);

        return KelasPraktikum::factory()->for($course, 'mataKuliah')->create([
            'kode' => '24-04', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027', ...$attributes,
        ]);
    }

    private function row(User $student, string $classCode = '24-04'): string
    {
        return $student->email.',PW-201,'.$classCode.',Ganjil,2026/2027';
    }
}
