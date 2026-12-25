@props(['title' => null, 'subtitle' => null])

@extends('layouts.app')

@section('title', $title ?? 'SIPS Sawit')

@if ($subtitle)
    @section('topbar_subtitle', $subtitle)
@endif

@section('content')
    {{ $slot }}
@endsection
