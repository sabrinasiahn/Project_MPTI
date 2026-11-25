<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Arsip PBT ATR/BPN</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/arsip.css') }}">
    <link rel="stylesheet" href="{{ asset('css/profil.css') }}">
</head>
<body>
    <aside class="side" id="side">
        <div class="side__brand">
            <img src="{{ asset('logo.png') }}" alt="Logo ATR/BPN">
            <div><strong>Arsip PBT</strong><span>@yield('unit', 'Kementerian ATR/BPN')</span></div>
        </div>
        <nav class="side__nav">@yield('nav')</nav>
        <div class="side__user">
            <a href="{{ route('profil') }}" class="side__me" title="Buka profil saya">
                <span class="avatar">@if(Auth::user()->foto_url)<img src="{{ Auth::user()->foto_url }}" alt="">@else{{ Auth::user()->inisial }}@endif</span>
                <div><b>{{ Auth::user()->nama_tampil }}</b><small>{{ Auth::user()->role == 'admin' ? 'Administrator' : Auth::user()->nama_seksi }}</small></div>
            </a>
            <a href="{{ route('logout') }}" id="tombolLogout" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <main class="main">
        <header class="top">
            <button class="burger" id="burger" aria-label="Buka menu"><i class="bi bi-list"></i></button>
            <div><h1>@yield('heading')</h1><p>@yield('sub')</p></div>
            <div class="top__actions">@yield('actions')</div>
        </header>
        @yield('content')
    </main>

    @yield('modals')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.Swal = Swal.mixin({ customClass: { popup: 'swal-bpn' }, confirmButtonColor: '#12355a', cancelButtonColor: '#dc3545' });
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
        $.extend(true, $.fn.dataTable.defaults, { pageLength: 10, language: {
            search: '', searchPlaceholder: 'Cari data...', lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ data', infoEmpty: 'Belum ada data',
            infoFiltered: '(disaring dari _MAX_ data)', zeroRecords: 'Tidak ada data yang cocok dengan pencarian Anda.',
            emptyTable: 'Belum ada data.', paginate: { previous: '‹', next: '›' } } });

        $('#tombolLogout').on('click', function (e) {
            e.preventDefault();
            const url = $(this).attr('href');
            Swal.fire({ title: 'Keluar dari akun?', text: 'Anda perlu masuk lagi untuk mengakses arsip.',
                icon: 'question', showCancelButton: true, confirmButtonColor: '#4f8a1c',
                confirmButtonText: 'Ya, keluar', cancelButtonText: '<span style="color:#ffffff;font-weight:530">Batal</span>', reverseButtons: true
            }).then(r => { if (r.isConfirmed) window.location.href = url; });
        });
        $('#burger, #scrim').on('click', function () { $('#side').toggleClass('open'); $('#scrim').toggleClass('show'); });
    </script>
    @include('partials.tanggal-dmy')
    @stack('scripts')
@auth
@include('partials.smart-pbt')
@endauth
</body>
</html>
