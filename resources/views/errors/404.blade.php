@php($title = 'Halaman Tidak Ditemukan — Yayasan Sekolah Islam Tiara Aksara')
@php($robotsNoindex = true)
@extends('layouts.error')

@section('content')
    <div class="error-shell">
        <img src="{{ asset('images/brand/logo.webp') }}" alt="Logo Yayasan Sekolah Islam Tiara Aksara">
        <h1>Halaman Tidak Ditemukan</h1>
        <p>Halaman yang Anda cari tidak ada atau sudah dipindahkan. Silakan kembali ke beranda yayasan atau pilih salah satu unit berikut.</p>
        <ul class="error-links" aria-label="Tautan unit">
            <li><a href="{{ route('site.home') }}">Beranda yayasan</a></li>
            @foreach (config('tiara.units') as $slug => $unitConfig)
                <li><a href="{{ route('unit.home', ['unit' => $unitConfig['path']]) }}">{{ $unitConfig['name'] }}</a></li>
            @endforeach
        </ul>
    </div>
@endsection
