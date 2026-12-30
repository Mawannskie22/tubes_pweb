@extends('lms.layouts.app', ['role' => 'admin', 'page' => 'bantuan', 'title' => 'Permintaan bantuan', 'subtitle' => $helpRequest->subject, 'showClassContext' => false])

{{-- [FITUR: BANTUAN] Admin meninjau pesan dan menandai penyelesaian di halaman ini. --}}
@section('content')
<section class="panel max-w-3xl"><div class="section-heading"><div><h2>{{ $helpRequest->subject }}</h2><p>{{ $helpRequest->name }} · {{ $helpRequest->email }}</p></div><span class="badge">{{ $helpRequest->status === 'resolved' ? 'Selesai' : 'Baru' }}</span></div>
    <p class="whitespace-pre-wrap break-words text-sm">{{ $helpRequest->message }}</p>
    <div class="mt-5 flex flex-wrap gap-2"><a class="button button--soft" href="{{ route('admin.bantuan.index') }}">Kembali</a>
        @if ($helpRequest->status !== 'resolved')<form method="POST" action="{{ route('admin.bantuan.update', $helpRequest) }}">@csrf @method('PATCH')<button class="button button--dark" type="submit">Tandai selesai</button></form>@endif
    </div>
</section>
@endsection
