@extends('lms.layouts.app')

@section('actions')
    @if ($teaching)
        <a class="text-link" href="{{ route('asprak.materi.create') }}">Tambah materi</a>
        <a class="button button--soft" href="{{ route('asprak.kuis.create') }}">Buat kuis</a>
        <a class="button button--dark" href="{{ route('asprak.tugas.create') }}">Buat tugas</a>
    @else
        <a class="button button--soft" href="{{ route('praktikan.enrollment.index') }}">Pendaftaran kelas</a>
    @endif
@endsection

{{-- [FITUR: DASHBOARD] Pilih isi beranda sesuai peran, lalu sertakan daftar kelas. --}}
@section('content')
    @include('lms.roles.'.$role)
    @include('lms.partials.classroom')
@endsection
