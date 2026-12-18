@props(['submission'])
<div class="source">
    <div class="code-tools">
        <strong>Kode {{ strtoupper($submission->language) }}</strong>
        <button type="button" data-wrap aria-pressed="false">Bungkus baris</button>
    </div>
    <pre tabindex="0"><code>{{ $submission->source_code }}</code></pre>
</div>
