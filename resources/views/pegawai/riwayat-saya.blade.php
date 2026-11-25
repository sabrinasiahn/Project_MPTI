@extends('layouts.app')
@section('title', 'Riwayat Peminjaman')
@section('heading', 'Riwayat peminjaman')
@section('sub', 'Catatan peminjaman berkas fisik PBT atas nama Anda (' . Auth::user()->nama_tampil . ').')

@php
    $fmt = fn($d) => $d ? $d->locale('id')->format('d/m/Y') : '-';
    $menunggu = $riwayats->where('status', 'Menunggu')->count();
    $dipinjam = $riwayats->where('status', 'Dipinjam')->count();
    $kembali = $riwayats->where('status', 'Dikembalikan')->count();
    $telat = $riwayats->filter(fn($r) => $r->is_telat)->count();
@endphp

@section('nav')
    @include('partials.nav-pegawai', ['aktif' => 'riwayat_saya'])
@endsection

@section('content')
    @if($telat > 0)
        <div class="alert-bpn err"><i class="bi bi-exclamation-octagon-fill me-1"></i>
            <strong>{{ $telat }} berkas</strong> sudah melewati batas pengembalian. Mohon segera dikembalikan ke Seksi 1.</div>
    @endif

    <div class="stats">
        <button class="stat" data-filter="" title="Tampilkan semua"><b>{{ $riwayats->count() }}</b><span>Total pengajuan</span></button>
        <button class="stat c-gold" data-filter="Menunggu"><b>{{ $menunggu }}</b><span>Menunggu persetujuan</span></button>
        <button class="stat c-rust" data-filter="Sedang dipinjam"><b>{{ $dipinjam }}</b><span>Sedang dipinjam</span></button>
        <button class="stat c-leaf" data-filter="Dikembalikan"><b>{{ $kembali }}</b><span>Sudah dikembalikan</span></button>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><i class="bi bi-clock-history me-2"></i>Riwayat peminjaman Anda</h2></div>
        <div class="table-responsive">
            <table id="tabelRiwayatSaya" class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th class="text-center">No</th><th>Peminjam</th><th>Berkas PBT</th><th>Tgl pinjam</th>
                        <th>Jatuh tempo</th><th>Tgl kembali</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayats as $i => $r)
                    <tr class="{{ $r->is_telat ? 'row-late' : '' }}">
                        <td class="text-center num">{{ $i + 1 }}</td>
                        <td><strong>{{ $r->peminjam }}</strong></td>
                        <td><strong>{{ $r->nomor }}</strong>/{{ $r->tahun }}<br><small class="text-secondary">{{ $r->kecamatan }}</small></td>
                        <td class="num text-nowrap">{{ $fmt($r->tanggal_pinjam) }}</td>
                        <td class="num text-nowrap {{ $r->is_telat ? 'text-late fw-bold' : '' }}">{{ $fmt($r->jatuh_tempo) }}</td>
                        <td class="num text-nowrap">{{ $r->dikembalikan_at ? $fmt($r->dikembalikan_at) : '-' }}</td>
                        <td>
                            @if($r->status === 'Menunggu')
                                <span class="chip wait">Menunggu persetujuan</span>
                            @elseif($r->status === 'Ditolak')
                                <span class="chip late">Ditolak</span>
                            @elseif($r->is_telat)
                                <span class="chip late">Terlambat {{ $r->selisihTelat() }} hari</span>
                            @elseif($r->status === 'Dipinjam')
                                <span class="chip out">Sedang dipinjam</span>
                            @elseif($r->dikembalikan_telat)
                                <span class="chip wait">Dikembalikan · telat {{ $r->selisihTelat() }} hari</span>
                            @else
                                <span class="chip saved">Dikembalikan tepat waktu</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        const tbl = $('#tabelRiwayatSaya').DataTable({ order: [], language: { searchPlaceholder: 'Cari nomor PBT atau peminjam...', emptyTable: 'Belum ada riwayat peminjaman.' } });
        $('.stat').on('click', function () {
            const f = $(this).data('filter'), on = $(this).hasClass('is-on');
            $('.stat').removeClass('is-on');
            if (f === '' || on) { tbl.search('').draw(); }
            else { $(this).addClass('is-on'); tbl.search(f).draw(); }
        });
    });
</script>
@endpush
