@extends('lms.layouts.app', [
    'role' => 'admin',
    'page' => 'enrollment',
    'title' => 'Tinjau permintaan',
    'subtitle' => 'Periksa praktikan dan kelas yang diajukan.',
])

{{-- [FITUR: ENROLLMENT] Keputusan Admin diteruskan ke ManageEnrollment::review. --}}
@section('content')
    @php
        $kelas = $enrollment->kelasPraktikum;
        $student = $enrollment->praktikan;
        $canApprove = $kelas->is_active && $kelas->mataKuliah->is_active
            && $student->is_active && $student->role === \App\Enums\UserRole::Praktikan;
    @endphp

    <section class="admin-panel max-w-2xl" aria-labelledby="review-heading">
        <div class="admin-section-heading">
            <h2 id="review-heading">Detail permintaan</h2>
            @include('lms.partials.enrollment-status', ['status' => $enrollment->status])
        </div>
        <div class="grid gap-5 px-4 pb-5 sm:px-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="font-semibold">Praktikan</dt>
                    <dd class="mt-1 wrap-anywhere">{{ $student->name }}</dd>
                    <dd class="wrap-anywhere text-slate-600">{{ $student->nim ? $student->nim.' · ' : '' }}{{ $student->email }}</dd>
                </div>
                <div>
                    <dt class="font-semibold">Kelas</dt>
                    <dd class="mt-1">{{ $kelas->mataKuliah->nama }} · {{ $kelas->kode }}</dd>
                    <dd class="text-slate-600">{{ $kelas->semester }} {{ $kelas->tahun_ajaran }}</dd>
                </div>
                <div>
                    <dt class="font-semibold">Diajukan</dt>
                    <dd class="mt-1">{{ $enrollment->requested_at?->translatedFormat('d M Y, H:i') ?? 'Pendaftaran langsung' }}</dd>
                </div>
                @if ($enrollment->reviewed_at)
                    <div>
                        <dt class="font-semibold">Diproses</dt>
                        <dd class="mt-1">{{ $enrollment->reviewed_at->translatedFormat('d M Y, H:i') }}</dd>
                        @if ($enrollment->reviewer)
                            <dd class="text-slate-600">{{ $enrollment->reviewer->name }}</dd>
                        @endif
                    </div>
                @endif
            </dl>

            @if ($errors->any())
                <p class="form-error" role="alert">{{ $errors->first() }}</p>
            @endif

            @if ($enrollment->status === \App\Enums\EnrollmentStatus::Pending)
                @unless ($canApprove)
                    <p class="form-error">Persetujuan memerlukan kelas, mata kuliah, dan akun Praktikan yang aktif.</p>
                @endunless
                <form class="flex flex-wrap justify-end gap-2" method="POST" action="{{ route('admin.enrollment.update', $enrollment) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="request_version" value="{{ $enrollment->request_version }}">
                    <a class="button button--soft" href="{{ route('admin.enrollment.index') }}">Kembali</a>
                    <button class="button button--soft" name="status" value="rejected" type="submit">Tolak</button>
                    <button class="button button--dark" name="status" value="approved" type="submit" @disabled(! $canApprove)>Setujui</button>
                </form>
            @else
                <div><a class="button button--soft" href="{{ route('admin.enrollment.index') }}">Kembali ke enrollment</a></div>
            @endif
        </div>
    </section>
@endsection
