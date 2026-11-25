@extends('layouts.app')
@section('title', 'Daftar Pengajuan')
@section('heading', 'Pengajuan peminjaman fisik')
@section('sub', count($pengajuans) . ' pengajuan menunggu keputusan Seksi 1.')

@section('nav')
    @include('partials.nav-pegawai', ['aktif' => 'pengajuan'])
@endsection

@section('content')
    <div class="panel">
        <div class="table-responsive">
            <table id="tabelPengajuan" class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th class="text-center">No</th><th>Peminjam</th><th>Nomor PBT</th><th>Tahun</th><th>Kecamatan</th>
                        <th>Tgl pinjam</th><th>Durasi</th><th>Keperluan</th><th class="text-center">Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengajuans as $index => $pengajuan)
                    <tr>
                        <td class="text-center num">{{ $index + 1 }}</td>
                        <td><strong>{{ $pengajuan->peminjam }}</strong></td>
                        <td>{{ $pengajuan->nomor }}</td>
                        <td class="num">{{ $pengajuan->tahun }}</td>
                        <td>{{ $pengajuan->kecamatan }}</td>
                        <td class="num text-nowrap">{{ $pengajuan->tanggal_pinjam ? \Carbon\Carbon::parse($pengajuan->tanggal_pinjam)->format('d/m/Y') : '-' }}</td>
                        <td class="text-nowrap">{{ $pengajuan->durasi_pinjam }}</td>
                        <td style="min-width:200px"><small class="text-secondary">{{ $pengajuan->keperluan }}</small></td>
                        <td class="text-center text-nowrap">
                            <button class="act ok solid btn-approve" data-id="{{ $pengajuan->id }}" title="Setujui" aria-label="Setujui"><i class="bi bi-check-lg"></i></button>
                            <button class="act no solid btn-reject ms-1" data-id="{{ $pengajuan->id }}" title="Tolak" aria-label="Tolak"><i class="bi bi-x-lg"></i></button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('modals')
    @include('partials.modal-upload')
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('#tabelPengajuan').DataTable({ language: { searchPlaceholder: 'Cari peminjam atau nomor PBT...', emptyTable: 'Belum ada pengajuan yang menunggu.' } });

        function konfirmasi(cls, url, opt) {
            $(document).on('click', cls, function () {
                const id = $(this).data('id');
                Swal.fire({ title: opt.title, text: opt.text, icon: opt.icon, showCancelButton: true, confirmButtonColor: opt.color,
                    confirmButtonText: opt.yes, cancelButtonText: 'Batal', reverseButtons: true
                }).then(r => { if (r.isConfirmed) $.post(url + id, function () {
                    Swal.fire(opt.done, opt.doneText, 'success').then(() => location.reload()); }); });
            });
        }
        konfirmasi('.btn-approve', "{{ url('/pegawai/approve') }}/", { title: 'Setujui peminjaman?', text: 'Berkas fisik akan diizinkan untuk dipinjam.', icon: 'question', color: '#4f8a1c', yes: 'Ya, setujui', done: 'Disetujui', doneText: 'Status berkas diperbarui.' });
        konfirmasi('.btn-reject', "{{ url('/pegawai/reject') }}/", { title: 'Tolak peminjaman?', text: 'Permintaan dihapus dan status berkas kembali ke Tersedia.', icon: 'warning', color: '#4f8a1c', yes: 'Ya, tolak', done: 'Ditolak', doneText: 'Permintaan peminjaman dibatalkan.' });
    });
</script>
@endpush
