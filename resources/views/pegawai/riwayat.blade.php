@extends('layouts.app')
@section('title', 'Riwayat Pengembalian')
@section('heading', 'Riwayat peminjaman & pengembalian')
@section('sub', 'Pantau kapan berkas PBT dipinjam, kapan dikembalikan, dan siapa yang terlambat.')

@php
    $fmt = fn($d) => $d ? $d->locale('id')->format('d/m/Y') : '-';
    $telat = $riwayats->filter(fn($r) => $r->is_telat)->count();
    $aktif = $riwayats->where('status', 'Dipinjam')->count();
    $kembali = $riwayats->where('status', 'Dikembalikan')->count();
@endphp

@section('nav')
    @include('partials.nav-pegawai', ['aktif' => 'riwayat'])
@endsection

@section('content')
    @if($telat > 0)
        <div class="alert-bpn err"><i class="bi bi-exclamation-octagon-fill me-1"></i>
            <strong>{{ $telat }} berkas</strong> sudah melewati batas pengembalian. Klik tombol WhatsApp pada baris merah untuk menagih langsung.</div>
    @endif

    <div class="stats">
        <button class="stat" data-filter="" title="Tampilkan semua"><b>{{ $riwayats->count() }}</b><span>Total transaksi</span></button>
        <button class="stat c-red" data-filter="Terlambat"><b>{{ $telat }}</b><span>Telat dikembalikan</span></button>
        <button class="stat c-rust" data-filter="Sedang dipinjam"><b>{{ $aktif }}</b><span>Sedang dipinjam</span></button>
        <button class="stat c-leaf" data-filter="Dikembalikan"><b>{{ $kembali }}</b><span>Sudah dikembalikan</span></button>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><i class="bi bi-clock-history me-2"></i>Jejak peminjaman berkas</h2></div>
        <div class="table-responsive">
            <table id="tabelRiwayat" class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th class="text-center">No</th><th>Peminjam</th><th>Berkas PBT</th><th>Tgl pinjam</th>
                        <th>Jatuh tempo</th><th>Tgl kembali</th><th>Status</th><th class="text-center">Hubungi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayats as $i => $r)
                    <tr class="{{ $r->is_telat ? 'row-late' : '' }}">
                        <td class="text-center num">{{ $i + 1 }}</td>
                        <td><strong>{{ $r->peminjam }}</strong><br><small class="text-secondary">{{ $r->seksi ?? '-' }}</small></td>
                        <td><strong>{{ $r->nomor }}</strong>/{{ $r->tahun }}<br><small class="text-secondary">{{ $r->kecamatan }}</small></td>
                        <td class="num text-nowrap">{{ $fmt($r->tanggal_pinjam) }}</td>
                        <td class="num text-nowrap {{ $r->is_telat ? 'text-late fw-bold' : '' }}">{{ $fmt($r->jatuh_tempo) }}</td>
                        <td class="num text-nowrap">{{ $r->dikembalikan_at ? $fmt($r->dikembalikan_at) : '-' }}</td>
                        <td>
                            @if($r->is_telat)
                                <span class="chip late">Terlambat {{ $r->selisihTelat() }} hari</span>
                            @elseif($r->status === 'Dipinjam')
                                <span class="chip out">Sedang dipinjam</span>
                            @elseif($r->dikembalikan_telat)
                                <span class="chip wait">Dikembalikan · telat {{ $r->selisihTelat() }} hari</span>
                            @else
                                <span class="chip saved">Dikembalikan tepat waktu</span>
                            @endif
                        </td>
                        <td class="text-center text-nowrap">
                            @if($r->status === 'Dipinjam')
                                @if($r->wa_link)
                                    <a href="{{ $r->wa_link }}" target="_blank" rel="noopener" class="btn-wa {{ $r->is_telat ? 'solid' : '' }}"><i class="bi bi-whatsapp me-1"></i>{{ $r->is_telat ? 'Tagih' : 'Ingatkan' }}</a>
                                @else
                                    <small class="text-secondary">No. WA belum ada</small>
                                @endif
                            @else
                                <span class="text-secondary">—</span>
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
    @include('partials.modal-upload')
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        const tbl = $('#tabelRiwayat').DataTable({ order: [], language: { searchPlaceholder: 'Cari peminjam, seksi, atau nomor PBT...', emptyTable: 'Belum ada riwayat peminjaman.' } });
        $('.stat').on('click', function () {
            const f = $(this).data('filter'), on = $(this).hasClass('is-on');
            $('.stat').removeClass('is-on');
            if (f === '' || on) { tbl.search('').draw(); }
            else { $(this).addClass('is-on'); tbl.search(f).draw(); }
        });
    });
</script>
@endpush
