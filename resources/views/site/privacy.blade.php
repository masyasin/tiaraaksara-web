@php($title = 'Kebijakan Privasi — Yayasan Sekolah Islam Tiara Aksara')
@php($description = 'Penjelasan data yang diproses situs Yayasan Sekolah Islam Tiara Aksara: log server dan cookie preferensi tema.')
@php($canonical = url()->current())
@extends('layouts.error')

@section('content')
    <article class="error-article">
        <header>
            <img src="{{ asset('images/brand/logo.webp') }}" alt="Logo Yayasan Sekolah Islam Tiara Aksara">
            <h1>Kebijakan Privasi</h1>
            @if ($updatedAt)
                <p>Terakhir diperbarui: {{ $updatedAt }}</p>
            @endif
        </header>
        @if ($body->isNotEmpty())
            {{-- HtmlString hasil Markdown yang sudah dibersihkan (PrivacyController). --}}
            {{ $body }}
        @else
            <p>Teks kebijakan privasi sedang disiapkan.</p>
        @endif
        <p class="error-back"><a href="{{ route('site.home') }}">Kembali ke beranda yayasan</a></p>
    </article>
@endsection
