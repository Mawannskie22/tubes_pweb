<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ApplyEnrollmentImport;
use App\Actions\Admin\PreviewEnrollmentImport;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrollmentImportController extends Controller
{
    private const PREVIEW_SESSION = 'enrollment_import.preview';

    public function index(Request $request): View
    {
        $preview = $this->currentPreview($request);

        return view('lms.admin.enrollment.import', compact('preview'));
    }

    /**
     * [FITUR: IMPOR CSV] Simpan hasil pratinjau, ID Admin dan token konfirmasi di sesi.
     */
    public function preview(Request $request, PreviewEnrollmentImport $import): RedirectResponse
    {
        $request->session()->forget(self::PREVIEW_SESSION);
        $request->validate([
            'csv' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:1024'],
        ], [
            'csv.required' => 'Pilih file CSV terlebih dahulu.',
            'csv.file' => 'File CSV tidak bisa dibaca.',
            'csv.extensions' => 'Pilih file dengan ekstensi .csv.',
            'csv.mimes' => 'Pilih file CSV teks.',
            'csv.max' => 'Ukuran file CSV maksimal 1 MB.',
        ]);

        $preview = $import->handle($request->file('csv')->get());
        $request->session()->put(self::PREVIEW_SESSION, [
            ...$preview, 'token' => Str::random(40), 'admin_id' => $request->user()->id,
        ]);

        return redirect()->route('admin.enrollment.import.index');
    }

    /**
     * [FITUR: IMPOR CSV] Cocokkan token dan pastikan semua baris valid sebelum memanggil ApplyEnrollmentImport.
     */
    public function store(Request $request, ApplyEnrollmentImport $import): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:40']]);
        $preview = $this->currentPreview($request);

        if ($preview === null || ! hash_equals($preview['token'], $data['token'])
            || $preview['valid_count'] !== count($preview['rows'])) {
            throw ValidationException::withMessages(['import' => 'Buat pratinjau baru dengan semua baris valid sebelum mengonfirmasi impor.']);
        }

        try {
            $import->handle($preview['rows'], $request->user());
        } finally {
            $request->session()->forget(self::PREVIEW_SESSION);
        }

        return redirect()->route('admin.enrollment.index')
            ->with('status', $preview['valid_count'].' pendaftaran berhasil diimpor.');
    }

    /** @return array{token: string, admin_id: int, rows: list<array>, valid_count: int}|null */
    private function currentPreview(Request $request): ?array
    {
        $preview = $request->session()->get(self::PREVIEW_SESSION);

        return is_array($preview) && $preview['admin_id'] === $request->user()->id ? $preview : null;
    }
}
