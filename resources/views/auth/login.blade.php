@extends('layouts.auth')
@section('title', 'Masuk')
@section('form')
    <div class="au-badge"><i class="bi bi-shield-lock-fill"></i></div>
    <h2>Selamat datang kembali</h2>
    <p class="sub">Masuk dengan akun seksi Anda untuk membuka arsip PBT.</p>

    @if(session('success'))
        <div class="alert-bpn good"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert-bpn err"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="lbl" for="username">Username</label>
            <div class="ig">
                <i class="bi bi-person-fill lead"></i>
                <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus autocomplete="username">
            </div>
        </div>
        <div class="mb-4">
            <label class="lbl" for="password">Password</label>
            <div class="ig">
                <i class="bi bi-lock-fill lead"></i>
                <input type="password" class="form-control has-eye" id="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button>
            </div>
            <div class="text-end mt-2"><a href="{{ route('password.request') }}" class="small fw-bold" style="color:var(--navy-700)">Lupa password?</a></div>
        </div>
        <button type="submit" class="btn-gold au-go w-100 py-3">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <p class="text-center mt-4 mb-0 text-secondary small">Seksi Anda belum punya akun? <a href="{{ route('register') }}" class="fw-bold" style="color:var(--navy-700)">Buat akun</a></p>
@endsection
