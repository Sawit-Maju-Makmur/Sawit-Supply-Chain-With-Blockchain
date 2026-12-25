@extends('layouts.app')

@section('title', 'Tambah Data Lahan')
@section('topbar_subtitle', 'Pendaftaran lokasi, batas poligon, dan legalitas kebun pemasok.')

@section('content')
    <x-ui.page-header
        title="Tambah Data Lahan"
        description="Lengkapi identitas kebun, koordinat atau batas poligon lahan, serta dokumen kepemilikan."
    />

    <x-ui.card>
        <form action="{{ route('lahan.store') }}" method="POST">
            @csrf
            @include('lahan._form', ['lahan' => null])
        </form>
    </x-ui.card>
@endsection
