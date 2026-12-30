<?php

namespace App\Http\Controllers\Praktikan;

use App\Http\Controllers\Controller;
use App\Models\MateriPraktikum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MateriController extends Controller
{
    public function index(Request $request): View
    {
        $materials = $this->visibleMaterials($request->user())->with('kelasPraktikum.mataKuliah')
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(15);

        return view('lms.praktikan.materi.index', compact('materials'));
    }

    /**
     * [FITUR: MATERI] Cari materi yang bisa diakses Praktikan sebelum mengirim berkas unduhan.
     */
    public function download(Request $request, MateriPraktikum $materi): StreamedResponse
    {
        $material = $this->visibleMaterials($request->user())->findOrFail($materi->id);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($material->file_path), 404);

        $filename = Str::limit(Str::slug($material->judul), 100, '') ?: 'materi-'.$material->id;

        return $disk->download($material->file_path, $filename.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return Builder<MateriPraktikum> */
    private function visibleMaterials(User $praktikan): Builder
    {
        return MateriPraktikum::query()->published()
            ->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->enrolledByPraktikan($praktikan));
    }
}
