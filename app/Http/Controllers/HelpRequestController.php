<?php

namespace App\Http\Controllers;

use App\Models\HelpRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpRequestController extends Controller
{
    public function create(): View
    {
        return view('lms.auth.help');
    }

    /**
     * [FITUR: BANTUAN] Simpan identitas pelapor, subjek dan pesan untuk ditinjau Admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => $request->user() ? ['nullable', 'string', 'max:150'] : ['required', 'string', 'max:150'],
            'email' => $request->user() ? ['nullable', 'email', 'max:255'] : ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        HelpRequest::query()->create([
            'user_id' => $request->user()?->id,
            'name' => $request->user()?->name ?? $data['name'],
            'email' => $request->user()?->email ?? $data['email'],
            'subject' => $data['subject'], 'message' => $data['message'],
        ]);

        return redirect()->route('help.create')->with('status', 'Pesan bantuan sudah diterima admin.');
    }
}
