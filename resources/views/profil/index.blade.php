@extends('layouts.app')
@section('title', 'Profil Saya')
@section('heading', 'Profil Saya')
@section('sub', 'Kelola foto, data diri, dan password akun Anda.')

@php
    $isAdmin = $user->role === 'admin';
    $isSeksiSatu = in_array(strtolower($user->nama_seksi), ['seksi 1', 'pemetaan']);
    $hpTampil = $user->no_hp && str_starts_with($user->no_hp, '62') ? '0' . substr($user->no_hp, 2) : $user->no_hp;
@endphp

@section('nav')
    @if($isAdmin)
        <a href="{{ route('admin.dashboard') }}" class="nav-i"><i class="bi bi-grid-1x2-fill"></i>Dashboard Admin</a>
    @else
        @include('partials.nav-pegawai', ['aktif' => ''])
    @endif
@endsection

@section('content')
<div class="pf">

    {{-- ===== Kartu foto ===== --}}
    <div class="panel pf-card">
        <div class="pf-photo">
            <div class="avatar-xl" id="pfAvatar">
                @if($user->foto_url)<img src="{{ $user->foto_url }}" alt="Foto profil">@else{{ $user->inisial }}@endif
            </div>
            <label for="inputFoto" class="pf-cam" title="Pilih foto baru"><i class="bi bi-camera-fill"></i></label>
        </div>

        <h2 class="pf-name">{{ $user->nama_tampil }}</h2>
        <p class="pf-role">{{ $user->jabatan ?: ($isAdmin ? 'Administrator' : 'Pegawai') }}</p>
        <span class="pf-badge">{{ $isAdmin ? 'Administrator' : $user->nama_seksi }}</span>

        @if($errors->foto->any())
            <div class="alert-bpn err text-start mt-3 mb-0">{{ $errors->foto->first() }}</div>
        @endif

        <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data" id="formFoto">
            @csrf
            <input type="file" id="inputFoto" name="foto" accept="image/png,image/jpeg,image/webp" hidden>
            <div class="pf-actions" id="aksiFoto" hidden>
                <button type="submit" class="btn-gold"><i class="bi bi-check-lg me-1"></i>Simpan foto</button>
                <button type="button" class="btn-ghost" id="batalFoto">Batal</button>
            </div>
        </form>

        @if($user->foto)
            <form method="POST" action="{{ route('profil.foto.hapus') }}" id="formHapusFoto">
                @csrf @method('DELETE')
                <button type="button" class="btn-ghost w-100 mt-3" id="hapusFoto"><i class="bi bi-trash3 me-1"></i>Hapus foto</button>
            </form>
        @endif

        <p class="pf-note">Format JPG, PNG, atau WEBP, maksimal 2 MB. Tanpa foto, inisial nama Anda yang tampil.</p>
    </div>

    <div>
        {{-- ===== Data diri ===== --}}
        <div class="panel">
            <h3 class="pf-sec"><i class="bi bi-person-vcard"></i>Data diri</h3>

            @if($errors->profil->any())
                <div class="alert-bpn err"><ul class="mb-0 ps-3">@foreach($errors->profil->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('profil.update') }}" class="pf-form">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="lbl" for="nama_lengkap">Nama lengkap</label>
                        <div class="ig"><i class="bi bi-person lead"></i>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" placeholder="Nama sesuai identitas" required maxlength="100"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="jabatan">Jabatan</label>
                        <div class="ig"><i class="bi bi-briefcase lead"></i>
                            <input type="text" class="form-control" id="jabatan" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" placeholder="mis. Staf Pemetaan" maxlength="100"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="email">Email</label>
                        <div class="ig"><i class="bi bi-envelope lead"></i>
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" placeholder="nama@contoh.go.id" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="no_hp">Nomor HP / WhatsApp</label>
                        <div class="ig"><i class="bi bi-whatsapp lead"></i>
                            <input type="tel" inputmode="tel" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp', $hpTampil) }}" placeholder="081234567890" required></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="tempat_lahir">Tempat lahir</label>
                        <div class="ig"><i class="bi bi-geo-alt lead"></i>
                            <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}" placeholder="mis. Medan" maxlength="100"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="tanggal_lahir">Tanggal lahir</label>
                        <div class="ig"><i class="bi bi-calendar-event lead"></i>
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($user->tanggal_lahir)->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="username">Username <small class="text-secondary fw-normal">(untuk login)</small></label>
                        <div class="ig"><i class="bi bi-person-badge lead"></i>
                            <input type="text" class="form-control" id="username" value="{{ $user->username }}" readonly></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="seksi">Seksi</label>
                        <div class="ig"><i class="bi bi-building lead"></i>
                            <input type="text" class="form-control" id="seksi" value="{{ $isAdmin ? 'Administrator' : $user->nama_seksi }}" readonly></div>
                    </div>
                </div>
                <div class="text-end mt-4">
                    <button type="submit" class="btn-bpn"><i class="bi bi-save me-1"></i>Simpan perubahan</button>
                </div>
            </form>
        </div>

        {{-- ===== Ganti password ===== --}}
        <div class="panel">
            <h3 class="pf-sec"><i class="bi bi-shield-lock"></i>Ganti password</h3>

            @if($errors->password->any())
                <div class="alert-bpn err"><ul class="mb-0 ps-3">@foreach($errors->password->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('profil.password') }}" class="pf-form" autocomplete="off">
                @csrf
                <div class="mb-3">
                    <label class="lbl" for="password_lama">Password lama</label>
                    <div class="ig"><i class="bi bi-lock lead"></i>
                        <input type="password" class="form-control has-eye" id="password_lama" name="password_lama" required autocomplete="current-password">
                        <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button></div>
                </div>
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label class="lbl" for="password">Password baru</label>
                        <div class="ig"><i class="bi bi-key-fill lead"></i>
                            <input type="password" class="form-control has-eye" id="password" name="password" required autocomplete="new-password">
                            <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button></div>
                    </div>
                    <div class="col-md-6">
                        <label class="lbl" for="confirm_password">Ulangi password baru</label>
                        <div class="ig"><i class="bi bi-shield-lock-fill lead"></i>
                            <input type="password" class="form-control has-eye" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                            <button type="button" class="eye" aria-label="Tampilkan password"><i class="bi bi-eye-slash-fill"></i></button></div>
                    </div>
                </div>
                @include('partials.password-rules')
                <div class="text-end">
                    <button type="submit" class="btn-bpn"><i class="bi bi-key me-1"></i>Ganti password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('modals')
    @if(!$isAdmin && $isSeksiSatu)
        @include('partials.modal-upload')
    @endif
@endsection

@push('scripts')
<script>
    @if(session('success'))
    Swal.fire({ title: 'Berhasil', text: @json(session('success')), icon: 'success' });
    @endif

    // Tampilkan / sembunyikan password
    document.querySelectorAll('.eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('i').className = show ? 'bi bi-eye-fill' : 'bi bi-eye-slash-fill';
        });
    });

    // Pratinjau foto sebelum disimpan
    (function () {
        const input = document.getElementById('inputFoto'), avatar = document.getElementById('pfAvatar'),
              aksi = document.getElementById('aksiFoto'), batal = document.getElementById('batalFoto');
        const awal = avatar.innerHTML;
        input.addEventListener('change', function () {
            const f = input.files[0];
            if (!f) { return; }
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) {
                Swal.fire({ title: 'Format tidak didukung', text: 'Pilih foto JPG, PNG, atau WEBP.', icon: 'error' });
                input.value = ''; return;
            }
            if (f.size > 2 * 1024 * 1024) {
                Swal.fire({ title: 'Foto terlalu besar', text: 'Ukuran foto maksimal 2 MB.', icon: 'error' });
                input.value = ''; return;
            }
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f); img.alt = 'Pratinjau foto';
            avatar.innerHTML = ''; avatar.appendChild(img);
            aksi.hidden = false;
        });
        batal.addEventListener('click', function () {
            input.value = ''; avatar.innerHTML = awal; aksi.hidden = true;
        });
    })();

    // Konfirmasi hapus foto
    const tombolHapus = document.getElementById('hapusFoto');
    if (tombolHapus) {
        tombolHapus.addEventListener('click', function () {
            Swal.fire({ title: 'Hapus foto profil?', text: 'Yang tampil nanti adalah inisial nama Anda.', icon: 'question',
                showCancelButton: true, confirmButtonColor: '#c0392b', confirmButtonText: 'Ya, hapus',
                cancelButtonText: '<span style="color:#14243a;font-weight:700">Batal</span>', reverseButtons: true
            }).then(function (r) { if (r.isConfirmed) { document.getElementById('formHapusFoto').submit(); } });
        });
    }
</script>
@endpush
