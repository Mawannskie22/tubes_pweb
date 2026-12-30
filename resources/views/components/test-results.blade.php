@props(['results'])
<div class="result-heading">
    <h3>Hasil pengujian</h3>
    <strong>{{ collect($results)->where('status', 'passed')->count() }} dari {{ count($results) }} lulus</strong>
</div>
{{-- [FITUR: TEST CASE] Rincian kesalahan hanya ditampilkan untuk contoh publik. --}}
<ul class="results">
    @foreach ($results as $result)
        <li>
            <div>
                Test case {{ $result['urutan'] }} {{ $result['is_sample'] ? '(contoh)' : '(tersembunyi)' }}
                <strong data-result="{{ $result['status'] }}"><span aria-hidden="true">{{ $result['status'] === 'passed' ? '✓' : '!' }}</span> {{ ['passed' => 'Lulus', 'wrong_answer' => 'Jawaban salah', 'execution_error' => 'Kesalahan eksekusi'][$result['status']] ?? 'Belum diketahui' }}</strong>
            </div>
            @if ($result['is_sample'] && !empty($result['error']))
                <pre>{{ $result['error'] }}</pre>
            @endif
        </li>
    @endforeach
</ul>
