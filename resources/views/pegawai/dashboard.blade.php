@extends('layouts.app')
@section('title', 'Daftar Arsip')
@section('heading', 'Daftar arsip PBT')
@section('sub', 'Cari dokumen, lihat posisi berkas fisik, dan ajukan peminjaman.')

@php
    $namaSeksi = strtolower(Auth::user()->nama_seksi);
    $isSeksiSatu = in_array($namaSeksi, ['seksi 1', 'pemetaan']);
    $total = $arsips->count();
    $dipinjam = $arsips->where('status_pinjam', 'Dipinjam')->count();
    $menunggu = $arsips->where('status_pinjam', 'Menunggu')->count();
    $tersedia = $total - $dipinjam - $menunggu;
    // Data otomatis untuk form "Pinjam fisik"
    $hariIni = now()->toDateString();                                     // zona waktu aplikasi (Asia/Jakarta)
    $namaOtomatis = Auth::user()->nama_lengkap ?? '';
    $waOtomatis = preg_replace('/^62/', '0', (string) Auth::user()->no_hp); // tampil 08xxxx, server tetap menormalkan ke 62xxxx
@endphp

@section('nav')
    @include('partials.nav-pegawai', ['aktif' => 'dashboard'])
@endsection

@section('actions')
    @if($isSeksiSatu)
        <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-plus-lg me-1"></i>Unggah arsip</button>
    @endif
@endsection

@section('content')
    <div class="stats">
        <button class="stat" data-filter="" title="Tampilkan semua"><b>{{ $total }}</b><span>Total arsip</span></button>
        <button class="stat c-water" data-filter="Tersedia"><b>{{ $tersedia }}</b><span>Tersedia di lemari</span></button>
        <button class="stat c-gold" data-filter="Menunggu"><b>{{ $menunggu }}</b><span>Menunggu persetujuan</span></button>
        <button class="stat c-rust" data-filter="Dipinjam"><b>{{ $dipinjam }}</b><span>Sedang dipinjam</span></button>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><i class="bi bi-folder2-open me-2"></i>Dokumen PBT</h2></div>
        <div class="table-responsive">
            <table id="tabelPBT" class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th class="text-center">No</th><th>Nomor surat</th><th>Tahun</th><th>Kecamatan</th>
                        <th>Status sistem</th><th>Status fisik</th><th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($arsips as $index => $arsip)
                    <tr id="row-{{ $arsip->id }}">
                        <td class="text-center num">{{ $index + 1 }}</td>
                        <td class="nomor-text"><strong>{{ $arsip->nomor }}</strong><span class="d-none">{{ $arsip->nomor }}/{{ $arsip->tahun }}</span></td>
                        <td class="tahun-text num">{{ $arsip->tahun }}</td>
                        <td class="kecamatan-text">{{ $arsip->kecamatan }}</td>
                        <td><span class="chip saved">Tersimpan</span></td>
                        <td>
                            @if($arsip->status_pinjam == 'Dipinjam')
                                @if($arsip->is_telat)<span class="chip late">Telat · dipinjam oleh {{ $arsip->peminjam }}</span>@else<span class="chip out">Dipinjam oleh {{ $arsip->peminjam }}</span>@endif
                            @elseif($arsip->status_pinjam == 'Menunggu')
                                <span class="chip wait">Menunggu ACC ({{ $arsip->peminjam }})</span>
                            @else
                                <span class="chip ok">Tersedia di lemari</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('arsip.view', ['id' => $arsip->id, 'v' => optional($arsip->updated_at)->timestamp]) }}" target="_blank" class="act view" title="Lihat dokumen" aria-label="Lihat dokumen"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('arsip.download', ['id' => $arsip->id, 'v' => optional($arsip->updated_at)->timestamp]) }}" class="act dl" title="Unduh file" aria-label="Unduh file"><i class="bi bi-download"></i></a>
                            @if($isSeksiSatu)
                                <button class="act edit btn-edit-pbt" data-id="{{ $arsip->id }}" data-nomor="{{ $arsip->nomor }}" data-tahun="{{ $arsip->tahun }}" data-kecamatan="{{ $arsip->kecamatan }}" data-kelurahan="{{ $arsip->kelurahan }}" title="Edit data" aria-label="Edit data"><i class="bi bi-pencil-square"></i></button>
                                <button class="act del btn-delete" data-id="{{ $arsip->id }}" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                            @else
                                @if($arsip->status_pinjam == 'Tersedia')
                                    <button class="btn-mini btn-pinjam ms-1" data-id="{{ $arsip->id }}"><i class="bi bi-hand-index-thumb me-1"></i>Pinjam fisik</button>
                                @elseif($arsip->dipinjamOleh(Auth::user()))
                                    <button class="btn-mini ok btn-kembali ms-1" data-id="{{ $arsip->id }}"><i class="bi bi-arrow-return-left me-1"></i>Kembalikan</button>
                                @endif
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('modals')
    @if($isSeksiSatu)
        @include('partials.modal-upload')
        @include('partials.modal-edit-pbt')
    @else
        <div class="modal fade" id="modalPinjam" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-journal-text me-2"></i>Pinjam berkas fisik</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <form id="formPinjam">
                        @csrf
                        <input type="hidden" id="pinjam_id">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6"><label class="lbl">Nama lengkap Anda</label><input type="text" class="form-control" name="nama_peminjam" required value="{{ $namaOtomatis }}" placeholder="Nama lengkap peminjam"></div>
                            <div class="col-md-6"><label class="lbl">Nomor WhatsApp aktif</label><input type="tel" class="form-control" name="no_wa" required value="{{ $waOtomatis }}" placeholder="081234567890"></div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6"><label class="lbl">Tanggal peminjaman</label><input type="date" class="form-control" name="tanggal_pinjam" id="pinjam_tanggal" required value="{{ $hariIni }}" min="{{ $hariIni }}"></div>
                            <div class="col-md-6"><label class="lbl">Durasi</label>
                                <select class="form-select" name="durasi_pinjam" id="pinjam_durasi" required>
                                    <option value="" disabled selected>Pilih durasi</option>
                                    <option value="1 Hari">1 Hari</option><option value="2 Hari">2 Hari</option><option value="3 Hari">3 Hari</option>
                                    <option value="1 Minggu">1 Minggu</option><option value="Lainnya">Lainnya (dihitung 7 hari)</option>
                                </select></div>
                        </div>
                        <div class="note mb-3" id="infoTempo" style="display:none"><i class="bi bi-calendar-check-fill"></i><span id="infoTempoTeks"></span></div>
                        <div class="mb-4"><label class="lbl">Keperluan</label><textarea class="form-control" name="keperluan" rows="3" required placeholder="Tuliskan keperluan meminjam berkas"></textarea></div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn-ghost" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-bpn">Kirim pengajuan</button>
                        </div>
                    </form>
                </div>
            </div></div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        const tbl = $('#tabelPBT').DataTable({ language: { searchPlaceholder: 'Cari nomor, tahun, atau kecamatan...' },
        columnDefs: [{ orderable: false, targets: 0 }]
    });
    tbl.on('order.dt search.dt draw.dt', function () {
            const info = tbl.page.info();
            tbl.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
                cell.innerHTML = info.start + i + 1;
            });
        }).draw();

        $('.stat').on('click', function () {
            const f = $(this).data('filter'), on = $(this).hasClass('is-on');
            $('.stat').removeClass('is-on');
            if (f === '' || on) { tbl.search('').draw(); }
            else { $(this).addClass('is-on'); tbl.search(f).draw(); }
        });

        @if(!$isSeksiSatu)
            // Lama pinjam (hari) - harus sama dengan RiwayatPinjam::hariDurasi() di server
            const HARI = { '1 Hari': 1, '2 Hari': 2, '3 Hari': 3, '1 Minggu': 7, 'Lainnya': 7 };
            const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            function tampilkanJatuhTempo() {
                const tgl = $('#pinjam_tanggal').val(), durasi = $('#pinjam_durasi').val();
                if (!tgl || !durasi) { $('#infoTempo').hide(); return; }
                const p = tgl.split('-').map(Number);
                const t = new Date(p[0], p[1] - 1, p[2] + HARI[durasi]);
                $('#infoTempoTeks').html('Berkas harus dikembalikan paling lambat <b>' + NAMA_HARI[t.getDay()] + ', ' + t.getDate() + ' ' + NAMA_BULAN[t.getMonth()] + ' ' + t.getFullYear() + '</b> (' + HARI[durasi] + ' hari sejak tanggal peminjaman).');
                $('#infoTempo').show();
            }
            $('#pinjam_durasi, #pinjam_tanggal').on('change input', tampilkanJatuhTempo);

            $(document).on('click', '.btn-pinjam', function () {
                $('#formPinjam')[0].reset(); if (document.querySelector('#pinjam_tanggal')._flatpickr) { document.querySelector('#pinjam_tanggal')._flatpickr.setDate(document.querySelector('#pinjam_tanggal').defaultValue, false); }        // kembali ke isian otomatis: nama, WhatsApp, tanggal hari ini
                $('#pinjam_id').val($(this).data('id'));
                $('#infoTempo').hide();
                $('#modalPinjam').modal('show');
            });
            $('#formPinjam').on('submit', function (e) {
                if ($('#pinjam_tanggal').val() < $('#pinjam_tanggal').attr('min')) {
                    e.preventDefault();
                    Swal.fire('Tanggal tidak valid', 'Tanggal peminjaman tidak boleh sebelum hari ini.', 'warning');
                    $('#pinjam_tanggal').val($('#pinjam_tanggal').attr('min')); if (document.querySelector('#pinjam_tanggal')._flatpickr) { document.querySelector('#pinjam_tanggal')._flatpickr.setDate($('#pinjam_tanggal').attr('min'), false); } tampilkanJatuhTempo();
                    e.stopImmediatePropagation(); return false;
                }
            });
            $('#formPinjam').on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('/pegawai/pinjam') }}/" + $('#pinjam_id').val(), type: 'POST', data: $(this).serialize(),
                    success: function () {
                        $('#modalPinjam').modal('hide');
                        Swal.fire('Pengajuan terkirim', 'Menunggu persetujuan Seksi 1.', 'success').then(() => location.reload());
                    },
                    error: function (xhr) {
                        Swal.fire('Gagal', xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan sistem.', 'error');
                    }
                });
            });
            $(document).on('click', '.btn-kembali', function () {
                const id = $(this).data('id');
                Swal.fire({ title: 'Kembalikan berkas fisik?', text: 'Pastikan berkas sudah dikembalikan ke lemari.', icon: 'info',
                    showCancelButton: true, confirmButtonColor: '#4f8a1c', confirmButtonText: 'Ya, sudah dikembalikan', cancelButtonText: 'Batal', reverseButtons: true
                }).then(r => { if (r.isConfirmed) $.post("{{ url('/pegawai/kembali') }}/" + id, function () {
                    Swal.fire('Berhasil', 'Berkas fisik telah dikembalikan.', 'success').then(() => location.reload()); }); });
            });
        @endif

        @if($isSeksiSatu)
            $(document).on('click', '.btn-delete', function () {
                const id = $(this).data('id');
                Swal.fire({ title: 'Hapus berkas ini?', text: 'Berkas akan dihapus permanen.', icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#4f8a1c', confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', reverseButtons: true
                }).then(r => { if (r.isConfirmed) $.ajax({ url: "{{ url('/pegawai/delete') }}/" + id, type: 'DELETE',
                    success: function (res) { if (res.status === 'success') Swal.fire('Terhapus', 'Arsip dihapus.', 'success').then(() => location.reload()); } }); });
            });
        @endif
    });
</script>
@endpush
