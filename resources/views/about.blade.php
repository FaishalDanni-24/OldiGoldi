@extends('layouts.app')

@section('title', 'About | OLDI.')

@push('styles')
<style>
    .about-page {
        max-width: 760px;
        margin: 3rem auto;
        padding: 0 1.5rem;
        text-align: center;
    }

    .about-page h1 {
        margin-bottom: 1rem;
    }

    .about-page h2 {
        margin-top: 2rem;
        margin-bottom: 0.75rem;
    }

    .about-page p {
        margin-inline: auto;
        max-width: 68ch;
        line-height: 1.7;
    }
</style>
@endpush

@section('content')
<div class="about-page">
    <h1>Tentang Kami</h1>
    <p>OldiGoldi adalah Aplikasi E-Commerce barang elektronik digital bekas yang dikembangkan oleh Faishal Danni dan Syahrial Ahmad Yusuf untuk keperluan tugas akhir Mata Kuliah E-Commerce.</p>

    <h2>Penggunaan AI</h2>
    <p>Aplikasi ini dikembangkan dengan bantuan alat-alat AI yaitu Opencode dan Claude.</p>
</div>
@endsection
