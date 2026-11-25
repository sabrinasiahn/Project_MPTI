<?php
namespace App\Services;

use App\Models\{Arsip, RiwayatPinjam, User};
use Illuminate\Support\Facades\Validator;

class PbtTools
{
    public function __construct(private User $user, private ?float $deadline = null) {}

    public function seksiSatu(): bool
    {
        return in_array(strtolower($this->user->nama_seksi), ['seksi 1', 'pemetaan']);
    }

    public static function declarations(): array
    {
        $definitions = [
            'baca_dokumen' => ['Baca isi satu dokumen yang sudah tersimpan. Cari dahulu dengan cari_pbt lalu gunakan arsip_id pilihan pengguna; jika ambigu minta pengguna memilih. Hasil OCR permanen digunakan kembali selama berkas tidak berubah.', ['arsip_id']],
            'cari_pbt' => ['Cari PBT sesuai filter, maksimal 20 hasil. Jika needs_filter, minta filter lebih spesifik tanpa mengklaim daftar ditampilkan.', ['nomor', 'tahun', 'kecamatan', 'kelurahan']],
            'status_pbt' => ['Periksa status PBT saat ini dan riwayat pengembalian. pernah_dikembalikan menunjukkan bukti pengembalian sebelumnya, bukan status saat ini; status_pinjam tetap menjadi acuan apakah arsip sedang dipinjam.', ['nomor', 'tahun']],
            'jumlah_arsip' => ['Hitung arsip, khusus admin atau Seksi 1. Untuk tersedia gunakan status_pinjam Tersedia; untuk dipinjam gunakan Dipinjam; tanpa status menghitung semua.', ['tahun', 'status_pinjam']],
            'pengajuan_menunggu' => ['Daftar pengajuan menunggu persetujuan yang diajukan pada tanggal tertentu (default hari ini). Khusus Seksi 1.', ['tanggal']],
            'jatuh_tempo' => ['Daftar peminjam yang jatuh tempo pada tanggal tertentu (default hari ini). Khusus Seksi 1.', ['tanggal']],
            'jumlah_dipinjam' => ['Jumlah PBT yang saat ini sedang dipinjam.', []],
            'riwayat_peminjaman' => ['Riwayat pinjaman; Seksi 2-5 hanya akun sendiri, Seksi 1 semua.', []],
            'bantuan' => ['Panduan pinjam, kembali, profil, riwayat, kontak.', ['topik']],
        ];
        $tools = [];
        foreach ($definitions as $name => [$description, $fields]) {
            $tool = ['name' => $name, 'description' => $description];
            if ($fields) {
                $properties = [];
                foreach ($fields as $field) { $properties[$field] = ['type' => 'STRING']; }
                $tool['parameters'] = ['type' => 'OBJECT', 'properties' => $properties];
                if ($name === 'jumlah_arsip') { $tool['parameters']['properties']['status_pinjam']['enum'] = ['Tersedia', 'Dipinjam', '']; }
                if ($name === 'status_pbt') { $tool['parameters']['required'] = ['nomor']; }
            }
            $tools[] = $tool;
        }
        return $tools;
    }

    public function run(string $name, array $args): array
    {
        if ((in_array($name, ['pengajuan_menunggu', 'jatuh_tempo']) && !$this->seksiSatu()) ||
            ($name === 'jumlah_arsip' && !$this->seksiSatu() && $this->user->role !== 'admin')) {
            return ['error' => 'Akses ditolak. Fitur ini tidak tersedia untuk peran Anda.'];
        }
        $args = array_filter($args, fn ($value) => $value !== '' && $value !== null);
        $v = Validator::make($args, [
            'arsip_id' => 'sometimes|integer|min:1', 'status_pinjam' => 'sometimes|string|in:Tersedia,Dipinjam',
            'nomor' => 'sometimes|string|max:30', 'tahun' => 'sometimes|digits:4',
            'kecamatan' => 'sometimes|string|max:150', 'kelurahan' => 'sometimes|string|max:150',
            'tanggal' => 'sometimes|date_format:Y-m-d', 'topik' => 'sometimes|string|max:200',
        ]);
        if ($v->fails()) { return ['error' => 'Parameter pencarian tidak valid. Gunakan tanggal YYYY-MM-DD.']; }
        $args = $v->validated();
        if ($name === 'baca_dokumen') {
            if (!$this->user->exists || !isset($args['arsip_id'])) { return ['error'=>'Pilih satu arsip yang sudah terdaftar.']; }
            $archive = Arsip::find($args['arsip_id']);
            if (!$archive) { return ['error'=>'Arsip tidak ditemukan.']; }
            try { return app(DocumentReader::class)->read($archive, $this->deadline); }
            catch (\RuntimeException $e) {
                if (in_array($e->getCode(), [401, 403, 429, 504], true)) { throw $e; }
                return ['error'=>$e->getMessage()];
            }
        }
        if (in_array($name, ['cari_pbt', 'status_pbt'])) {
            if ($name === 'status_pbt' && empty($args['nomor'])) { return ['error' => 'Nomor PBT wajib disebutkan.']; }
            $q = Arsip::query();
            foreach (['nomor', 'tahun', 'kecamatan', 'kelurahan'] as $field) {
                if (!empty($args[$field])) { $q->where($field, $args[$field]); }
            }
            $count = (clone $q)->count();
            if ($count > 20) {
                return ['jumlah' => $count, 'data' => [], 'needs_filter' => true, 'truncated' => true, 'catatan' => 'Persempit pencarian dengan nomor, kecamatan, atau kelurahan. Daftar belum ditampilkan.'];
            }
            $rows = $q->orderBy('tahun')->orderBy('nomor')->limit(20)->get()->map(function ($a) use ($name) {
                $row = $a->only(['id', 'nomor', 'tahun', 'kecamatan', 'kelurahan', 'status_pinjam']);
                $row['arsip_id'] = (string) $a->id;
                $row['unduh'] = route('arsip.download', $a->id, false);
                if ($name === 'status_pbt') {
                    $row['pernah_dikembalikan'] = RiwayatPinjam::where('arsip_id', $a->id)
                        ->where('status', 'Dikembalikan')->exists();
                    $row['sudah_dikembalikan'] = $a->status_pinjam === 'Tersedia' && $row['pernah_dikembalikan'];
                }
                return $row;
            })->all();
            return ['jumlah' => count($rows), 'data' => $rows, 'catatan' => 'Data hanya mencakup arsip yang sudah dimasukkan ke sistem.'];
        }
        if ($name === 'jumlah_arsip') {
            return ['jumlah' => Arsip::when(!empty($args['tahun']), fn ($q) => $q->where('tahun', $args['tahun']))->when(isset($args['status_pinjam']), fn ($q) => $q->where('status_pinjam', $args['status_pinjam']))->count(), 'tahun' => $args['tahun'] ?? 'Semua tahun', 'status_pinjam' => $args['status_pinjam'] ?? 'Semua status'];
        }
        if ($name === 'jumlah_dipinjam') { return ['jumlah' => Arsip::where('status_pinjam', 'Dipinjam')->count(), 'tanggal' => now()->format('d/m/Y')]; }
        if (in_array($name, ['pengajuan_menunggu', 'jatuh_tempo', 'riwayat_peminjaman'])) {
            $q = RiwayatPinjam::query();
            $date = $args['tanggal'] ?? now()->toDateString();
            if ($name === 'pengajuan_menunggu') { $q->where('status', 'Menunggu')->whereDate('created_at', $date); }
            if ($name === 'jatuh_tempo') { $q->where('status', 'Dipinjam')->whereDate('jatuh_tempo', $date); }
            if ($name === 'riwayat_peminjaman' && !$this->seksiSatu()) { $q->milikUser($this->user); }
            $rows = $q->latest('id')->get()->map(fn ($r) => [
                'nomor' => $r->nomor, 'tahun' => $r->tahun, 'nama' => $r->peminjam, 'seksi' => $r->seksi,
                'tanggal_pinjam' => $r->tanggal_pinjam?->format('d/m/Y'), 'jatuh_tempo' => $r->jatuh_tempo?->format('d/m/Y'),
                'tanggal_kembali' => $r->dikembalikan_at?->format('d/m/Y'), 'status' => $r->status,
            ])->all();
            return ['jumlah' => count($rows), 'data' => $rows];
        }
        if ($name === 'bantuan') {
            return ['panduan' => [
                'pinjam' => 'Buka daftar PBT, cari dokumen berstatus Tersedia, klik Pinjam, isi nama peminjam, nomor WhatsApp, tanggal peminjaman, durasi, dan keperluan. Kirim pengajuan dan tunggu persetujuan Seksi 1.',
                'kembali' => 'Pada daftar PBT, akun peminjam memilih Kembalikan pada dokumen yang sedang dipinjam. Konfirmasikan pengembalian. Hubungi Seksi 1 untuk penyerahan berkas fisik.',
                'profil' => 'Klik nama/foto akun di sidebar untuk membuka Profil. Ubah data diri lalu Simpan. Foto dan kata sandi diubah pada bagian masing-masing.',
                'riwayat' => 'Buka Riwayat saya untuk melihat pengajuan dan pinjaman sendiri. Seksi 1 dapat membuka Riwayat peminjaman untuk seluruh peminjam.',
                'kontak' => 'Hubungi Seksi 1 (Pemetaan) untuk urusan arsip dan persetujuan; administrator untuk kendala akun atau sistem.',
            ]];
        }
        return ['error' => 'Alat tidak dikenal.'];
    }
}
