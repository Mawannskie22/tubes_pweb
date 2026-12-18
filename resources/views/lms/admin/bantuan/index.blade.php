@extends('lms.layouts.app', ['role' => 'admin', 'page' => 'bantuan', 'title' => 'Bantuan pengguna', 'subtitle' => 'Pesan yang dikirim melalui formulir bantuan.', 'showClassContext' => false])

@section('content')
<section class="panel"><div class="section-heading"><h2>Antrean bantuan</h2></div><div class="table-wrap"><table><thead><tr><th>Pengirim</th><th>Topik</th><th>Dikirim</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($requests as $helpRequest)<tr><td><strong>{{ $helpRequest->name }}</strong><small>{{ $helpRequest->email }}</small></td><td>{{ $helpRequest->subject }}</td><td>{{ $helpRequest->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td><td>{{ $helpRequest->status === 'resolved' ? 'Selesai' : 'Baru' }}</td><td><a class="text-link" href="{{ route('admin.bantuan.show', $helpRequest) }}">Buka</a></td></tr>
    @empty <tr><td colspan="5">Belum ada permintaan bantuan.</td></tr> @endforelse
    </tbody></table></div>@if ($requests->hasPages())<div class="mt-4">{{ $requests->links() }}</div>@endif
</section>
@endsection
