@php
    $__seksiSatu = in_array(strtolower(Auth::user()->nama_seksi), ['seksi 1', 'pemetaan']);
    $__aktif = $aktif ?? '';
@endphp
<a href="{{ route('pegawai.dashboard') }}" class="nav-i {{ $__aktif === 'dashboard' ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i>Daftar Peminjaman</a>
@if($__seksiSatu)
    {{-- Menu khusus Seksi 1 --}}
    <a href="{{ route('pegawai.pengajuan') }}" class="nav-i {{ $__aktif === 'pengajuan' ? 'active' : '' }}"><i class="bi bi-card-checklist"></i>Daftar Pengajuan</a>
    <a href="{{ route('pegawai.riwayat') }}" class="nav-i {{ $__aktif === 'riwayat' ? 'active' : '' }}"><i class="bi bi-clock-history"></i>Riwayat Pengembalian</a>
    <a href="#" class="nav-i" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-arrow-up-fill"></i>Upload Arsip Baru</a>
@else
    {{-- Seksi 2-5: hanya Daftar Peminjaman dan Riwayat Peminjaman milik seksinya --}}
    <a href="{{ route('pegawai.riwayat_saya') }}" class="nav-i {{ $__aktif === 'riwayat_saya' ? 'active' : '' }}"><i class="bi bi-clock-history"></i>Riwayat Peminjaman</a>
@endif
