<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpRequestController extends Controller
{
    public function index(): View
    {
        $requests = HelpRequest::query()->orderByRaw("status = 'resolved'")
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20);

        return view('lms.admin.bantuan.index', compact('requests'));
    }

    public function show(HelpRequest $bantuan): View
    {
        return view('lms.admin.bantuan.show', ['helpRequest' => $bantuan]);
    }

    /**
     * [FITUR: BANTUAN] Tandai laporan selesai dan catat waktu serta Admin yang menanganinya.
     */
    public function update(Request $request, HelpRequest $bantuan): RedirectResponse
    {
        $bantuan->update(['status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        return redirect()->route('admin.bantuan.show', $bantuan)->with('status', 'Permintaan ditandai selesai.');
    }
}
