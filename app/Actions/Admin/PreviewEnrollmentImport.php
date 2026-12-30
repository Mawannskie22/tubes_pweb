<?php

namespace App\Actions\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PreviewEnrollmentImport
{
    public function __construct(private ReadEnrollmentCsv $reader) {}

    /**
     * [FITUR: IMPOR CSV] Cocokkan email, kelas dan periode serta periksa duplikasi sebelum konfirmasi.
     *
     * @return array{rows: list<array{line: int, fields: array<string, string>, errors: list<string>, class_id?: int, student_id?: int}>, valid_count: int}
     */
    public function handle(string $contents): array
    {
        $rows = collect($this->reader->handle($contents))->map($this->validateRow(...));
        $validRows = $rows->filter(static fn (array $row): bool => $row['errors'] === []);

        $students = User::query()->whereIn(DB::raw('LOWER(email)'), $validRows->pluck('fields.email')->unique()->all())
            ->get(['id', 'email', 'role', 'is_active']);
        $classes = $this->findClasses($validRows);
        $existing = Enrollment::query()
            ->whereIn('praktikan_id', $students->pluck('id')->all())
            ->whereIn('kelas_praktikum_id', $classes->pluck('id')->all())
            ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value])
            ->get(['praktikan_id', 'kelas_praktikum_id', 'status'])
            ->keyBy(fn (Enrollment $enrollment): string => $enrollment->praktikan_id.':'.$enrollment->kelas_praktikum_id);

        $studentsByEmail = $students->groupBy(fn (User $user): string => Str::lower($user->email));
        $classesByKey = $classes->groupBy(fn (KelasPraktikum $kelas): string => $this->classKey(
            $kelas->mataKuliah->kode, $kelas->kode, $kelas->semester, $kelas->tahun_ajaran,
        ));

        $firstLines = [];
        $previewRows = $rows->map(function (array $row) use ($studentsByEmail, $classesByKey, $existing, &$firstLines): array {
            if ($row['errors'] !== []) {
                return $row;
            }

            $fields = $row['fields'];
            $studentMatches = $studentsByEmail->get($fields['email'], collect());
            $classMatches = $classesByKey->get($this->classKey($fields['kode_mata_kuliah'], $fields['kode_kelas'], $fields['semester'], $fields['tahun_ajaran']), collect());
            $student = $studentMatches->first();
            $kelas = $classMatches->first();

            if ($student === null) {
                $row['errors'][] = 'Email praktikan tidak ditemukan.';
            } elseif ($studentMatches->count() > 1) {
                $row['errors'][] = 'Email cocok dengan lebih dari satu akun.';
            } elseif (! $student->is_active || $student->role !== UserRole::Praktikan) {
                $row['errors'][] = 'Akun harus berperan Praktikan dan aktif.';
            }

            if ($kelas === null) {
                $row['errors'][] = 'Kelas tidak ditemukan untuk mata kuliah dan periode ini.';
            } elseif ($classMatches->count() > 1) {
                $row['errors'][] = 'Kode dan periode cocok dengan lebih dari satu kelas.';
            } elseif (! $kelas->is_active || ! $kelas->mataKuliah->is_active) {
                $row['errors'][] = 'Kelas atau mata kuliah sudah nonaktif.';
            }

            if ($row['errors'] !== []) {
                return $row;
            }

            $key = $student->id.':'.$kelas->id;
            if (isset($firstLines[$key])) {
                $row['errors'][] = 'Duplikat baris '.$firstLines[$key].' di file CSV.';
            } else {
                $firstLines[$key] = $row['line'];
                $knownStatus = $existing->get($key)?->status;

                if ($knownStatus !== null) {
                    $row['errors'][] = $knownStatus === EnrollmentStatus::Approved
                        ? 'Praktikan sudah terdaftar di kelas ini.'
                        : 'Permintaan masuk kelas ini masih menunggu tinjauan.';
                }
            }

            return [...$row, 'class_id' => $kelas->id, 'student_id' => $student->id];
        });

        return [
            'rows' => $previewRows->all(),
            'valid_count' => $previewRows->filter(static fn (array $row): bool => $row['errors'] === [])->count(),
        ];
    }

    /**
     * @param  array{line: int, fields: array<string, string>, errors: list<string>}  $row
     * @return array{line: int, fields: array<string, string>, errors: list<string>}
     */
    private function validateRow(array $row): array
    {
        if ($row['errors'] !== []) {
            return $row;
        }

        $fields = $row['fields'];
        $fields['email'] = Str::lower($fields['email']);
        $fields['kode_mata_kuliah'] = Str::upper($fields['kode_mata_kuliah']);
        $fields['kode_kelas'] = Str::upper($fields['kode_kelas']);
        $fields['semester'] = Str::ucfirst(Str::lower($fields['semester']));

        $validator = Validator::make($fields, [
            'email' => ['required', 'email', 'max:254'],
            'kode_mata_kuliah' => ['required', 'max:20'],
            'kode_kelas' => ['required', 'alpha_dash:ascii', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['required', 'regex:/\A[0-9]{4}\/[0-9]{4}\z/'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'email.email' => 'Alamat email tidak valid.',
            'kode_kelas.alpha_dash' => 'Kode kelas memuat karakter yang tidak valid.',
            'semester.in' => 'Semester harus Ganjil atau Genap.',
            'tahun_ajaran.regex' => 'Gunakan tahun ajaran berformat 2026/2027.',
        ]);

        $row['errors'] = $validator->errors()->all();
        $row['fields'] = $row['errors'] === [] ? $fields : array_map(fn (string $value): string => Str::limit($value, 254), $fields);

        return $row;
    }

    /**
     * @param  Collection<int, array{line: int, fields: array<string, string>, errors: list<string>}>  $rows
     * @return Collection<int, KelasPraktikum>
     */
    private function findClasses(Collection $rows): Collection
    {
        return KelasPraktikum::query()
            ->with('mataKuliah:id,kode,is_active')
            ->whereHas('mataKuliah', fn (Builder $query): Builder => $query->whereIn(DB::raw('UPPER(kode)'), $rows->pluck('fields.kode_mata_kuliah')->unique()->all()))
            ->whereIn(DB::raw('UPPER(kode)'), $rows->pluck('fields.kode_kelas')->unique()->all())
            ->whereIn('tahun_ajaran', $rows->pluck('fields.tahun_ajaran')->unique()->all())
            ->get(['id', 'mata_kuliah_id', 'kode', 'semester', 'tahun_ajaran', 'is_active']);
    }

    private function classKey(string $courseCode, string $classCode, string $semester, string $year): string
    {
        return Str::upper($courseCode).'|'.Str::upper($classCode).'|'.$semester.'|'.$year;
    }
}
