@extends('layouts.auth')
@section('title', 'Buat password baru')
@section('form')
    <div class="au-badge"><i class="bi bi-key-fill"></i></div>
    <h2>Buat password baru</h2>
    <p class="sub">Password baru akan langsung menggantikan yang lama.</p>

    @if ($errors->any())
        <div class="alert-bpn err">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label class="lbl" for="email">Email</label>
            <div class="ig"><i class="bi bi-envelope-fill lead"></i>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $email) }}" required readonly></div>
        </div>
        <div class="row g-3 mb-2">
            <div class="col-sm-6">
                <label class="lbl" for="password">Password baru</label>
                <div class="ig"><i class="bi bi-key-fill lead"></i>
                    <input type="password" class="form-control has-eye" id="password" name="password" placeholder="Buat password" required autofocus autocomplete="new-password">
                    <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button></div>
            </div>
            <div class="col-sm-6">
                <label class="lbl" for="confirm_password">Ulangi password</label>
                <div class="ig"><i class="bi bi-shield-lock-fill lead"></i>
                    <input type="password" class="form-control has-eye" id="confirm_password" name="confirm_password" placeholder="Ketik ulang" required autocomplete="new-password">
                    <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button></div>
            </div>
        </div>
        @include('partials.password-rules')
        <button type="submit" class="btn-bpn au-go w-100 py-3 mt-2">Simpan password baru <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
@endsection
