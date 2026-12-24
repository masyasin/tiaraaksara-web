@php($title = 'Sedang luring — Yayasan Sekolah Islam Tiara Aksara')
@php($robotsNoindex = true)
@extends('layouts.error')

@section('content')
    <main class="error-shell">
        <img src="/images/brand/logo.webp" alt="Logo Yayasan Sekolah Islam Tiara Aksara">
        <h1>Anda sedang luring</h1>
        <p>Halaman ini belum pernah dibuka di perangkat ini. Sambungkan internet lalu coba lagi.</p>
        <p>
            <strong>{{ $yayasan }}</strong>
            @if ($address !== '')
                <br>{{ $address }}
            @endif
            @if ($phone !== '')
                <br>Telepon: <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a>
            @endif
        </p>
        <ul class="error-links">
            <li><a href="/">Coba lagi</a></li>
            @if ($whatsapp !== '')
                <li><a href="https://wa.me/{{ $whatsapp }}">Hubungi lewat WhatsApp</a></li>
            @endif
        </ul>
    </main>
@endsection
