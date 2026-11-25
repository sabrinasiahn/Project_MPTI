@extends('layouts.auth')
@section('title', 'Buat akun')
@section('form')
    <div class="au-badge"><i class="bi bi-person-plus-fill"></i></div>
    <h2>Buat akun pegawai</h2>
    <p class="sub">Daftarkan seksi Anda untuk mulai memakai arsip PBT.</p>

    @if ($errors->any())
        <div class="alert-bpn err">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="mb-3">
            <label class="lbl" for="nama_seksi">Seksi</label>
            <div class="ig">
                <i class="bi bi-building lead"></i>
                <select class="form-select" id="nama_seksi" name="nama_seksi" required>
                    <option value="" disabled {{ old('nama_seksi') ? '' : 'selected' }}>Pilih Seksi 1 sampai 5</option>
                    @foreach(['Seksi 1','Seksi 2','Seksi 3','Seksi 4','Seksi 5'] as $s)
                        <option value="{{ $s }}" {{ old('nama_seksi') == $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="lbl" for="username">Username</label>
                <div class="ig"><i class="bi bi-person-badge lead"></i>
                    <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}" placeholder="mis. arumi.s3" required autocomplete="username"></div>
            </div>
            <div class="col-sm-6">
                <label class="lbl" for="no_hp">Nomor HP / WhatsApp</label>
                <div class="ig"><i class="bi bi-whatsapp lead"></i>
                    <input type="tel" inputmode="numeric" pattern="08[0-9]{8,11}" maxlength="13" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="081234567890" title="Nomor harus dimulai 08 dan hanya angka" required autocomplete="tel"></div>
            </div>
        </div>
        <span class="hint mb-3" style="margin-top:-.4rem">Nomor ini dipakai Seksi 1 untuk menghubungi Anda saat berkas PBT perlu dikembalikan.</span>
        <div class="mb-3">
            <label class="lbl" for="email">Email</label>
            <div class="ig"><i class="bi bi-envelope-fill lead"></i>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="nama@gmail.com" pattern="^[^@\s]+@gmail\.com$" title="Email wajib menggunakan @gmail.com" required autocomplete="email"></div>
            <span class="hint">Dipakai untuk mengatur ulang password sendiri jika Anda lupa.</span>
        </div>
        <div class="row g-3 mb-2">
            <div class="col-sm-6">
                <label class="lbl" for="password">Password</label>
                <div class="ig"><i class="bi bi-key-fill lead"></i>
                    <input type="password" class="form-control has-eye" id="password" name="password" placeholder="Buat password" required autocomplete="new-password">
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
        <div class="note mb-4"><i class="bi bi-info-circle-fill"></i><span>Akun yang dibuat di sini otomatis berstatus <b>Pegawai</b>. Akun Administrator hanya satu dan dikelola pengelola sistem.</span></div>
        <button type="submit" class="btn-bpn au-go w-100 py-3">Daftarkan akun <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <script>document.getElementById('no_hp')?.addEventListener('input',e=>e.target.value=e.target.value.replace(/\D/g,''));document.getElementById('email')?.addEventListener('input',e=>e.target.value=e.target.value.toLowerCase());</script>
    <p class="text-center mt-4 mb-0 small"><a href="{{ route('login') }}" class="fw-bold" style="color:var(--navy-700)"><i class="bi bi-arrow-left-short"></i>Kembali ke halaman masuk</a></p>
@endsection
