@extends('layouts.auth')
@section('title', 'Lupa password')
@section('form')
    <div class="au-badge"><i class="bi bi-envelope-paper-fill"></i></div>
    <h2>Lupa password?</h2>
    <p class="sub">Masukkan email yang terdaftar. Kami kirim tautan untuk membuat password baru.</p>

    @if(session('status'))
        <div class="alert-bpn good"><i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert-bpn err"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-4">
            <label class="lbl" for="email">Email</label>
            <div class="ig"><i class="bi bi-envelope-fill lead"></i>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="nama@contoh.go.id" required autofocus autocomplete="email"></div>
        </div>
        <button type="submit" class="btn-gold au-go w-100 py-3">Kirim tautan <i class="bi bi-send ms-1"></i></button>
    </form>
    <p class="text-center mt-4 mb-0 small"><a href="{{ route('login') }}" class="fw-bold" style="color:var(--navy-700)"><i class="bi bi-arrow-left-short"></i>Kembali ke halaman masuk</a></p>
@endsection
