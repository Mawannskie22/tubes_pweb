@props(['material'])
@if ($material->published_at)
    <small class="meta">PDF · Terbit {{ $material->published_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</small>
@endif
