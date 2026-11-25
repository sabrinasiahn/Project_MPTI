@extends('layouts.app')
@section('title', 'Administrator')
@section('unit', 'Ruang Admin Pusat')
@section('heading', 'Ruang administrator')
@section('sub', 'Tambah, ubah, dan hapus akun pengguna serta arsip PBT.')

@php
    $dipinjam = $arsips->where('status_pinjam', 'Dipinjam')->count();
    $menunggu = $arsips->where('status_pinjam', 'Menunggu')->count();
@endphp

@section('nav')
    <a href="{{ route('admin.dashboard') }}" class="nav-i active"><i class="bi bi-grid-1x2-fill"></i>Dashboard Admin</a>
    <a href="#" class="nav-i" data-bs-toggle="modal" data-bs-target="#modalTambahAkun"><i class="bi bi-person-plus-fill"></i>Tambah Akun Baru</a>
    <a href="#" class="nav-i" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-arrow-up-fill"></i>Upload Arsip PBT</a>
@endsection

@section('actions')
    <button class="btn-ghost me-2" data-bs-toggle="modal" data-bs-target="#modalTambahAkun"><i class="bi bi-person-plus me-1"></i>Tambah akun</button>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-plus-lg me-1"></i>Unggah PBT</button>
@endsection

@section('content')
    <div class="stats">
        <button class="stat"><b>{{ $users->count() }}</b><span>Akun pengguna</span></button>
        <button class="stat c-water"><b>{{ $arsips->count() }}</b><span>Arsip PBT</span></button>
        <button class="stat c-gold"><b>{{ $menunggu }}</b><span>Menunggu persetujuan</span></button>
        <button class="stat c-rust"><b>{{ $dipinjam }}</b><span>Sedang dipinjam</span></button>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><i class="bi bi-people-fill me-2"></i>Pengguna sistem</h2><div class="tools"><button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambahAkun"><i class="bi bi-person-plus me-1"></i>Tambah akun</button></div></div>
        <div class="table-responsive">
            <table class="table align-middle" id="tableUsers" style="width:100%">
                <thead><tr><th class="text-center">No</th><th>Seksi</th><th>Username</th><th>No. HP</th><th>Email</th><th>Role</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                    @foreach($users as $index => $user)
                    <tr>
                        <td class="text-center num">{{ $index + 1 }}</td>
                        <td><strong>{{ $user->nama_seksi }}</strong></td>
                        <td>{{ $user->username }}</td>
                        <td>{{ $user->no_hp ?? '-' }}</td>
                        <td>{{ $user->email ?? '-' }}</td>
                        <td><span class="chip role-{{ $user->role == 'admin' ? 'admin' : 'pegawai' }}">{{ $user->role == 'admin' ? 'Administrator' : 'Pegawai' }}</span></td>
                        <td class="text-center text-nowrap">
                            @if($user->role != 'admin')
                                <button class="act edit btn-edit-user" title="Edit akun" aria-label="Edit akun"
                                    data-id="{{ $user->id }}" data-seksi="{{ $user->nama_seksi }}" data-username="{{ $user->username }}"
                                    data-hp="{{ $user->no_hp }}" data-email="{{ $user->email }}"><i class="bi bi-pencil-square"></i></button>
                                <button class="act del btn-delete-user" title="Hapus akun" aria-label="Hapus akun"
                                    data-url="{{ route('admin.delete_user', $user->id) }}" data-nama="{{ $user->nama_seksi }} ({{ $user->username }})"><i class="bi bi-trash"></i></button>
                            @else
                                <span class="text-secondary small"><i class="bi bi-shield-check me-1"></i>Super admin</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><i class="bi bi-server me-2"></i>Seluruh arsip PBT</h2><div class="tools"><button class="btn-gold" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-plus-lg me-1"></i>Unggah PBT</button></div></div>
        <div class="table-responsive">
            <table class="table align-middle" id="tableArsip" style="width:100%">
                <thead><tr><th class="text-center">No</th><th>Nomor surat</th><th>Tahun</th><th>Kecamatan</th><th>Kelurahan</th><th>Pengunggah</th><th>Status fisik</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                    @foreach($arsips as $index => $arsip)
                    <tr>
                        <td class="text-center num">{{ $index + 1 }}</td>
                        <td><strong>{{ $arsip->nomor }}</strong><span class="d-none">{{ $arsip->nomor }}/{{ $arsip->tahun }}</span></td>
                        <td class="num">{{ $arsip->tahun }}</td>
                        <td>{{ $arsip->kecamatan ?? '-' }}</td>
                        <td>{{ $arsip->kelurahan ?? '-' }}</td>
                        <td>{{ $arsip->pengunggah }}</td>
                        <td>
                            @if($arsip->status_pinjam == 'Dipinjam')
                                <span class="chip out">Dipinjam ({{ $arsip->peminjam }})</span>
                            @elseif($arsip->status_pinjam == 'Menunggu')
                                <span class="chip wait">Menunggu ACC ({{ $arsip->peminjam }})</span>
                            @else
                                <span class="chip ok">Tersedia di lemari</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('arsip.view', ['id' => $arsip->id, 'v' => optional($arsip->updated_at)->timestamp]) }}" target="_blank" class="act view" title="Lihat berkas" aria-label="Lihat berkas"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('arsip.download', ['id' => $arsip->id, 'v' => optional($arsip->updated_at)->timestamp]) }}" class="act dl" title="Unduh berkas" aria-label="Unduh berkas"><i class="bi bi-download"></i></a>
                            <button class="act edit btn-edit-pbt" data-id="{{ $arsip->id }}" data-nomor="{{ $arsip->nomor }}" data-tahun="{{ $arsip->tahun }}" data-kecamatan="{{ $arsip->kecamatan }}" data-kelurahan="{{ $arsip->kelurahan }}" title="Edit data" aria-label="Edit data"><i class="bi bi-pencil-square"></i></button>
                            <button class="act del btn-delete-pbt" data-id="{{ $arsip->id }}" data-nomor="{{ $arsip->nomor }}/{{ $arsip->tahun }}" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal fade" id="modalTambahAkun" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Tambah akun pengguna</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('admin.store_user') }}" method="POST">
                    @csrf
                    <div class="mb-3"><label class="lbl">Seksi</label>
                        <select class="form-select" name="nama_seksi" required>
                            <option value="" disabled selected>Pilih seksi</option>
                            @foreach(['Seksi 1','Seksi 2','Seksi 3','Seksi 4','Seksi 5'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                        </select></div>
                    <div class="mb-3"><label class="lbl">Username</label><input type="text" class="form-control" name="username" required placeholder="Tanpa spasi, contoh: pegawai01"></div>
                    <div class="mb-3"><label class="lbl">Nomor HP / WhatsApp</label><input type="tel" class="form-control" name="no_hp" required placeholder="081234567890"></div>
                    <div class="mb-3"><label class="lbl">Email</label><input type="email" class="form-control" name="email" required placeholder="nama@contoh.go.id"></div>
                    <div class="mb-3"><label class="lbl">Password</label><input type="password" class="form-control" name="password" required placeholder="Min. 7: huruf besar, kecil, angka, simbol"></div>
                    <div class="note mb-4"><i class="bi bi-info-circle-fill"></i><span>Akun baru otomatis berstatus Pegawai. Administrator hanya satu akun.</span></div>
                    <button type="submit" class="btn-gold w-100 py-3">Simpan akun</button>
                </form>
            </div>
        </div></div>
    </div>

    {{-- Edit akun pengguna --}}
    <div class="modal fade" id="modalEditAkun" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-gear me-2"></i>Edit akun pengguna</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <form id="formEditAkun" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3"><label class="lbl">Seksi</label>
                        <select class="form-select" name="nama_seksi" id="eu_seksi" required>
                            @foreach(['Seksi 1','Seksi 2','Seksi 3','Seksi 4','Seksi 5'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                        </select></div>
                    <div class="mb-3"><label class="lbl">Username</label><input type="text" class="form-control" name="username" id="eu_username" required></div>
                    <div class="mb-3"><label class="lbl">Nomor HP / WhatsApp</label><input type="tel" class="form-control" name="no_hp" id="eu_hp" required></div>
                    <div class="mb-3"><label class="lbl">Email</label><input type="email" class="form-control" name="email" id="eu_email" required></div>
                    <div class="mb-3"><label class="lbl">Password baru <span class="text-secondary fw-normal">(kosongkan jika tidak diganti)</span></label><input type="password" class="form-control" name="password" autocomplete="new-password" placeholder="Min. 7: huruf besar, kecil, angka, simbol"></div>
                    <button type="submit" class="btn-gold w-100 py-3">Simpan perubahan</button>
                </form>
            </div>
        </div></div>
    </div>

    {{-- Unggah PBT (memakai modal yang sama dengan Seksi 1) --}}
    @include('partials.modal-upload')

    {{-- Edit data PBT (bisa ganti file) --}}
    @include('partials.modal-edit-pbt')
@endsection

@push('scripts')
@if(session('success'))
<script>Swal.fire({ title: 'Berhasil', text: @json(session('success')), icon: 'success' });</script>
@endif
@if($errors->any())
<script>Swal.fire({ title: 'Gagal', text: @json($errors->first()), icon: 'error', confirmButtonColor: '#c0392b' });</script>
@endif
<script>
    $(document).ready(function () {
        $('#tableUsers').DataTable({ language: { searchPlaceholder: 'Cari seksi atau username...' } });
        $('#tableArsip').DataTable({ language: { searchPlaceholder: 'Cari nomor, tahun, atau kelurahan...' } });
        // ---- Akun pengguna ----
        $(document).on('click', '.btn-edit-user', function () {
            const d = $(this).data();
            $('#formEditAkun').attr('action', "{{ url('/admin/user') }}/" + d.id);
            $('#eu_seksi').val(d.seksi); $('#eu_username').val(d.username);
            $('#eu_hp').val(d.hp); $('#eu_email').val(d.email);
            $('#formEditAkun [name=password]').val('');
            $('#modalEditAkun').modal('show');
        });
        $(document).on('click', '.btn-delete-user', function () {
            const url = $(this).data('url'), nama = $(this).data('nama');
            Swal.fire({ title: 'Hapus akun pengguna?', text: 'Akses akun ' + nama + ' akan dihapus permanen.', icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#c0392b', confirmButtonText: 'Ya, hapus akun', cancelButtonText: 'Batal', reverseButtons: true
            }).then(r => {
                if (!r.isConfirmed) return;
                const f = $('<form method="POST"></form>').attr('action', url)
                    .append('<input type="hidden" name="_token" value="' + $('meta[name="csrf-token"]').attr('content') + '">')
                    .append('<input type="hidden" name="_method" value="DELETE">');
                $('body').append(f); f.trigger('submit');
            });
        });

        // ---- Arsip PBT ----
        $(document).on('click', '.btn-delete-pbt', function () {
            const id = $(this).data('id'), nomor = $(this).data('nomor');
            Swal.fire({ title: 'Hapus PBT ' + nomor + '?', text: 'Data dan berkas dokumen akan dihapus permanen.', icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#c0392b', confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', reverseButtons: true
            }).then(r => { if (r.isConfirmed) $.ajax({ url: "{{ url('/pegawai/delete') }}/" + id, type: 'DELETE',
                success: function (res) { if (res.status === 'success') Swal.fire('Terhapus', 'Arsip dihapus.', 'success').then(() => location.reload()); },
                error: function () { Swal.fire('Gagal', 'Arsip tidak dapat dihapus.', 'error'); } }); });
        });
    });
</script>
@endpush
