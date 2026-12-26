@php($title = 'Terjadi Kesalahan — Yayasan Sekolah Islam Tiara Aksara')
@php($robotsNoindex = true)
@extends('layouts.error')

@section('content')
    <div class="error-shell">
        <img src="{{ asset('images/brand/logo.webp') }}" alt="Logo Yayasan Sekolah Islam Tiara Aksara">
        <h1>Terjadi Kesalahan</h1>
        <p>Maaf, halaman tidak dapat ditampilkan saat ini. Silakan coba beberapa saat lagi, atau kembali ke beranda yayasan maupun salah satu unit berikut.</p>
        <ul class="error-links" aria-label="Tautan unit">
            <li><a href="{{ route('site.home') }}">Beranda yayasan</a></li>
            @foreach (config('tiara.units') as $slug => $unitConfig)
                <li><a href="{{ route('unit.home', ['unit' => $unitConfig['path']]) }}">{{ $unitConfig['name'] }}</a></li>
            @endforeach
        </ul>
    </div>
@endsection
