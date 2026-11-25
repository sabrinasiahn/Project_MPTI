<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Arsip PBT ATR/BPN</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/arsip.css') }}">
</head>
<body>
<div class="au">
    <aside class="au-hero">
        @include('partials.kontur')
        <div class="au-veil"></div>

        <header class="au-brand">
            <img src="{{ asset('logo.png') }}" alt="Logo Kementerian ATR/BPN">
            <div><b>Kementerian Agraria dan Tata Ruang</b><span>Badan Pertanahan Nasional</span></div>
        </header>

        <div class="au-copy">
            <span class="eyebrow">Sistem Arsip Peta Bidang Tanah</span>
            <h1>Arsip PBT yang rapi, tercatat, dan terlacak.</h1>
            <p>Satu tempat untuk menyimpan dokumen PBT, meminjam berkas fisik antarseksi, dan memastikan setiap berkas kembali tepat waktu.</p>
            <ol class="flow">
                <li><span class="n">1</span><div><b>Unggah dan simpan arsip</b><small>Dokumen PBT tersimpan terpusat dan bisa dicari berdasarkan nomor, tahun, atau kecamatan.</small></div></li>
                <li><span class="n">2</span><div><b>Ajukan peminjaman fisik</b><small>Seksi 2 sampai 5 mengajukan secara online, Seksi 1 memberi persetujuan.</small></div></li>
                <li><span class="n">3</span><div><b>Pantau sampai kembali</b><small>Keterlambatan ditandai merah, dan peminjam bisa langsung dihubungi lewat WhatsApp.</small></div></li>
            </ol>
        </div>

        <footer class="au-foot">Melayani, Profesional, Terpercaya</footer>
    </aside>

    <main class="au-panel">
        <div class="au-card">@yield('form')</div>
        <p class="au-legal">© {{ date('Y') }} Kementerian ATR/BPN · Khusus pegawai</p>
    </main>
</div>
<script>
    document.querySelectorAll('.eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('i').className = show ? 'bi bi-eye-fill' : 'bi bi-eye-slash-fill';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });
</script>
@include('partials.tanggal-dmy')
    @stack('scripts')
</body>
</html>
