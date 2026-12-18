@props(['course'])
<dl class="weights" aria-label="Bobot penilaian">
    @foreach (['TP' => $course->bobot_tp, 'TR' => $course->bobot_tr, 'Kuis' => $course->bobot_kuis] as $label => $value)
        <div><dt>{{ $label }}</dt><dd>{{ $value }}%</dd></div>
    @endforeach
</dl>
