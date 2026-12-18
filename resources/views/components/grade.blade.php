@props(['submission'])
<span class="grade" data-state="{{ $submission->judge_status }}">
    @if ($submission->nilai !== null)
        Nilai {{ $submission->nilai }}
    @else
        {{ ['queued' => 'Menunggu antrean', 'running' => 'Sedang dinilai', 'error' => 'Penilaian gagal'][$submission->judge_status] ?? 'Belum dinilai' }}
    @endif
</span>
