<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Arsip;
use App\Models\User;
use App\Models\RiwayatPinjam;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    // ==========================================
    // KHUSUS ADMIN
    // ==========================================
    // Hak kelola PBT (unggah, ubah, hapus): Administrator atau Seksi 1 / Pemetaan
    private function bolehKelolaPbt(): bool {
        $u = Auth::user();
        return $u->role === 'admin' || in_array(strtolower($u->nama_seksi), ['seksi 1', 'pemetaan']);
    }

    // Khusus Seksi 1 / Pemetaan (menyetujui pengajuan, melihat pengajuan)
    private function seksiSatu(): bool {
        return in_array(strtolower(Auth::user()->nama_seksi), ['seksi 1', 'pemetaan']);
    }

    // Validasi berkas PBT: harus PDF atau gambar, maksimal 5 MB. Mengembalikan pesan error atau null jika aman.
    private function cekBerkas($file): ?string {
        if (!$file->isValid()) { return 'Berkas gagal terunggah. Coba lagi atau perkecil ukuran file.'; }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'Format berkas harus PDF atau gambar (JPG, PNG, WEBP, GIF).';
        }
        if ($file->getSize() > 5 * 1024 * 1024) { return 'Ukuran berkas maksimal 5 MB.'; }
        return null;
    }

    public function admin() {
        abort_unless(Auth::user()->role === 'admin', 403);
        $arsips = Arsip::all();
        $users = User::all();
        return view('admin.dashboard', compact('arsips', 'users'));
    }

    public function deleteUser($id) {
        abort_unless(Auth::user()->role === 'admin', 403);
        $user = User::findOrFail($id);

        // Akun administrator tidak boleh dihapus, begitu juga akun yang sedang dipakai
        if ($user->role === 'admin' || $user->id === Auth::id()) {
            return redirect()->route('admin.dashboard')->withErrors(['akun' => 'Akun administrator tidak bisa dihapus.']);
        }

        // Hapus foto profil jika ada
        if ($user->foto && is_file(public_path('foto-profil/' . $user->foto))) {
            @unlink(public_path('foto-profil/' . $user->foto));
        }
        $user->delete();
        return redirect()->route('admin.dashboard')->with('success', 'Akun berhasil dihapus');
    }

    // ADMIN: mengubah data akun pengguna (password opsional, kosongkan jika tidak diganti)
    public function updateUser(Request $request, $id) {
        abort_unless(Auth::user()->role === 'admin', 403);
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')->withErrors(['akun' => 'Akun administrator diubah lewat halaman Profil.']);
        }

        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $request->validate([
            'nama_seksi' => 'required|in:Seksi 1,Seksi 2,Seksi 3,Seksi 4,Seksi 5',
            'username' => 'required|unique:users,username,' . $user->id,
            'no_hp' => 'required',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', new \App\Rules\PasswordKuat],
        ], [
            'nama_seksi.in' => 'Pilih Seksi 1 sampai Seksi 5.',
            'username.unique' => 'Gagal! Username tersebut sudah digunakan.',
            'email.unique' => 'Gagal! Email tersebut sudah terdaftar.',
            'email.email' => 'Format email tidak valid.'
        ]);

        $hp = RiwayatPinjam::normalisasiWa($request->no_hp);
        if (!$hp) {
            return back()->withInput()->withErrors(['no_hp' => 'Nomor HP tidak valid. Contoh: 081234567890']);
        }

        $data = [
            'nama_seksi' => $request->nama_seksi,
            'username' => $request->username,
            'no_hp' => $hp,
            'email' => $request->email,
        ];
        if ($request->filled('password')) {
            $data['password'] = $request->password; // otomatis di-hash oleh cast 'hashed' di model User
        }
        $user->update($data);

        return redirect()->route('admin.dashboard')->with('success', 'Data akun berhasil diperbarui!');
    }

    // FUNGSI BARU: MENAMBAH AKUN OLEH ADMIN
    public function storeUser(Request $request) {
        abort_unless(Auth::user()->role === 'admin', 403);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        // Validasi input
        $request->validate([
            'nama_seksi' => 'required|in:Seksi 1,Seksi 2,Seksi 3,Seksi 4,Seksi 5',
            'username' => 'required|unique:users,username',
            'password' => ['required', new \App\Rules\PasswordKuat],
            'no_hp' => 'required',
            'email' => 'required|email|max:255|unique:users,email'
        ], [
            'username.unique' => 'Gagal! Username tersebut sudah digunakan.',
            'email.unique' => 'Gagal! Email tersebut sudah terdaftar.',
            'email.email' => 'Format email tidak valid.'
        ]);

        $hp = RiwayatPinjam::normalisasiWa($request->no_hp);
        if (!$hp) {
            return back()->withInput()->withErrors(['no_hp' => 'Nomor HP tidak valid. Contoh: 081234567890']);
        }

        // Simpan ke database (Administrator hanya satu akun, jadi akun baru selalu Pegawai)
        User::create([
            'nama_seksi' => $request->nama_seksi,
            'username' => $request->username,
            'password' => $request->password, // di-hash otomatis oleh cast 'hashed' di model User
            'no_hp' => $hp,
            'email' => $request->email,
            'role' => 'pegawai',
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Akun pengguna baru berhasil ditambahkan!');
    }

    // ==========================================
    // KHUSUS PEGAWAI (DASHBOARD & CRUD)
    // ==========================================
    public function pegawai() {
        $arsips = Arsip::orderBy('created_at', 'desc')->get(); 
        return view('pegawai.dashboard', compact('arsips'));
    }

    public function upload(Request $request) {
        abort_unless($this->bolehKelolaPbt(), 403);
        if(!$request->hasFile('file')) {
            return response()->json(['status' => 'error', 'message' => 'File tidak terdeteksi oleh server.'], 400);
        }

        // Cek kombinasi Nomor DAN Tahun
        $cek_dokumen = Arsip::where('nomor', $request->nomor)
                            ->where('tahun', $request->tahun)
                            ->first();
                            
        if ($cek_dokumen) {
            return response()->json(['status' => 'error', 'message' => "PBT Nomor {$request->nomor} Tahun {$request->tahun} sudah pernah diunggah!"], 400);
        }

        $file = $request->file('file');
        if ($pesan = $this->cekBerkas($file)) {
            return response()->json(['status' => 'error', 'message' => $pesan], 422);
        }
        $nomor = $request->nomor;
        $tahun = $request->tahun;
        $kecamatan = $request->kecamatan;
        $kelurahan = $request->kelurahan;
        $pengunggah = Auth::user()->nama_seksi;

        $filename = "PBT_" . $nomor . "_" . $tahun . "_" . time() . "." . $file->getClientOriginalExtension();

        try {
            $path = $file->storeAs('arsip', $filename, 'public');

            if (!$path) {
                return response()->json(['status' => 'error', 'message' => 'Gagal menulis file fisik!'], 500);
            }

            $arsip = Arsip::create([
                'nomor' => $nomor,
                'tahun' => $tahun,
                'kecamatan' => $kecamatan,
                'kelurahan' => $kelurahan,
                'nama_file' => $filename,
                'pengunggah' => $pengunggah,
            ]);

            return response()->json([
                'status' => 'success',
                'id' => $arsip->id,
                'nomor' => $nomor,
                'tahun' => $tahun,
                'kecamatan' => $kecamatan,
                'kelurahan' => $kelurahan,
                'nama_file' => $filename
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Sistem: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id) {
        abort_unless($this->bolehKelolaPbt(), 403);
        $arsip = Arsip::findOrFail($id);

        // Cek kombinasi Nomor DAN Tahun (kecuali ID file ini sendiri)
        $cek_dokumen = Arsip::where('nomor', $request->nomor)
                            ->where('tahun', $request->tahun)
                            ->where('id', '!=', $id)
                            ->first();
                            
        if ($cek_dokumen) {
            return response()->json(['status' => 'error', 'message' => "PBT Nomor {$request->nomor} Tahun {$request->tahun} sudah dipakai oleh dokumen lain!"], 400);
        }

        $data = [
            'nomor' => $request->nomor,
            'tahun' => $request->tahun,
            'kecamatan' => $request->kecamatan,
            'kelurahan' => $request->kelurahan,
        ];

        // Ganti berkas PDF/gambar (opsional). Kalau kosong, berkas lama tetap dipakai.
        $berkasLama = null;
        if ($request->file('file') !== null) { // bukan hasFile(): berkas yang gagal terunggah (kebesaran) tetap dilaporkan
            $file = $request->file('file');
            if ($pesan = $this->cekBerkas($file)) {
                return response()->json(['status' => 'error', 'message' => $pesan], 422);
            }
            $filename = "PBT_" . $request->nomor . "_" . $request->tahun . "_" . time() . "." . strtolower($file->getClientOriginalExtension());
            if (!$file->storeAs('arsip', $filename, 'public')) {
                return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan berkas baru.'], 500);
            }
            $berkasLama = $arsip->nama_file;
            $data['nama_file'] = $filename;
        }

        $arsip->update($data);

        // Berkas lama dihapus setelah data berhasil diperbarui
        if ($berkasLama) {
            Storage::disk('public')->delete('arsip/' . $berkasLama);
        }

        return response()->json(['status' => 'success', 'message' => $berkasLama ? 'Data dan berkas berhasil diperbarui' : 'Data berhasil diperbarui']);
    }

    public function destroy($id) {
        abort_unless($this->bolehKelolaPbt(), 403);
        $arsip = Arsip::find($id);
        
        if ($arsip) {
            // Hapus file fisik jika ada (disk 'public' -> storage/app/public/arsip)
            Storage::disk('public')->delete('arsip/' . $arsip->nama_file);
            // Hapus dari database
            $arsip->delete();
            return response()->json(['status' => 'success']);
        }
        
        return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
    }

    // Unduh berkas PBT (semua pengguna yang login). Nama file hasil unduhan dirapikan: PBT_nomor_tahun.ext
    public function download($id) {
        $arsip = Arsip::findOrFail($id);
        $path = storage_path('app/public/arsip/' . $arsip->nama_file);

        if (!is_file($path)) {
            abort(404, 'File fisik tidak ditemukan di server. Unggah ulang berkasnya.');
        }

        $ext = pathinfo($arsip->nama_file, PATHINFO_EXTENSION);
        $nama = preg_replace('/[^A-Za-z0-9_-]+/', '-', "PBT_{$arsip->nomor}_{$arsip->tahun}") . ($ext ? ".{$ext}" : '');
        $res = response()->download($path, $nama);
        $res->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        return $res;
    }

    public function viewFile($id) {
        $arsip = Arsip::find($id);
        
        if (!$arsip) {
            return response('<h2>Data tidak ditemukan di database.</h2>', 404);
        }

        $path = storage_path('app/public/arsip/' . $arsip->nama_file);
        
        if (!file_exists($path)) {
            return response("
                <div style='font-family:sans-serif; padding:20px; color:#d9534f;'>
                    <h2>ERROR: File Fisik Tidak Ditemukan!</h2>
                    <p>Data teks tercatat di sistem, namun file PDF/Gambar aslinya tidak ada di folder penyimpanan server.</p>
                    <p><b>Solusi:</b> Silakan kembali, klik tombol <b>Hapus (Trash)</b> pada dokumen ini di tabel, lalu unggah (upload) ulang berkasnya.</p>
                </div>
            ", 404);
        }

        // Larang cache supaya berkas yang baru diganti langsung tampil, bukan gambar lama
        $res = response()->file($path);
        $res->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        return $res;
    }

    // ==========================================
    // FITUR PEMINJAMAN & SISTEM APPROVAL
    // ==========================================

    // Seksi 2-5: Mengajukan Peminjaman
    public function pinjam(Request $request, $id) {
        $arsip = Arsip::findOrFail($id);

        // Mencegah double pinjam
        if ($arsip->status_pinjam === 'Dipinjam' || $arsip->status_pinjam === 'Menunggu') {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas ini sedang diproses atau sudah dipinjam!'
            ], 400);
        }

        // Validasi isian: nama, keperluan, durasi, dan tanggal (tidak boleh sebelum hari ini)
        if (!trim((string) $request->nama_peminjam)) {
            return response()->json(['status' => 'error', 'message' => 'Nama lengkap wajib diisi.'], 422);
        }
        if (!trim((string) $request->keperluan)) {
            return response()->json(['status' => 'error', 'message' => 'Keperluan wajib diisi.'], 422);
        }
        if (!in_array($request->durasi_pinjam, ['1 Hari', '2 Hari', '3 Hari', '1 Minggu', 'Lainnya'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Pilih durasi peminjaman.'], 422);
        }
        try {
            $tglPinjam = Carbon::createFromFormat('Y-m-d', (string) $request->tanggal_pinjam)->startOfDay();
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Tanggal peminjaman tidak valid.'], 422);
        }
        if ($tglPinjam->lt(now()->startOfDay())) {
            return response()->json(['status' => 'error', 'message' => 'Tanggal peminjaman tidak boleh sebelum hari ini.'], 422);
        }

        // Nomor WhatsApp wajib, supaya Seksi 1 bisa menagih pengembalian
        $wa = RiwayatPinjam::normalisasiWa($request->no_wa);
        if (!$wa) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890'
            ], 422);
        }

        $seksi = Auth::user()->nama_seksi;
        $jatuhTempo = Carbon::parse($request->tanggal_pinjam)->addDays(RiwayatPinjam::hariDurasi($request->durasi_pinjam));

        // Simpan pengajuan dengan status 'Menunggu' & tambahkan Nama Seksi
        $arsip->status_pinjam = 'Menunggu';
        $arsip->peminjam = $request->nama_peminjam . ' (' . $seksi . ')';
        $arsip->peminjam_user_id = Auth::id();
        $arsip->tanggal_pinjam = $request->tanggal_pinjam;
        $arsip->durasi_pinjam = $request->durasi_pinjam;
        $arsip->keperluan = $request->keperluan;
        $arsip->save();

        // Catat ke riwayat
        RiwayatPinjam::create([
            'arsip_id' => $arsip->id, 'user_id' => Auth::id(), 'nomor' => $arsip->nomor, 'tahun' => $arsip->tahun, 'kecamatan' => $arsip->kecamatan,
            'peminjam' => $request->nama_peminjam, 'seksi' => $seksi, 'no_wa' => $wa,
            'tanggal_pinjam' => $request->tanggal_pinjam, 'durasi_pinjam' => $request->durasi_pinjam,
            'jatuh_tempo' => $jatuhTempo, 'keperluan' => $request->keperluan, 'status' => 'Menunggu',
        ]);

        return response()->json(['status' => 'success']);
    }

    // Mengembalikan Berkas Fisik ke Lemari
    public function kembalikan($id) {
        $arsip = Arsip::findOrFail($id);

        // Hanya akun yang meminjam yang boleh mengembalikan
        if (!$arsip->dipinjamOleh(Auth::user())) {
            return response()->json(['status' => 'error', 'message' => 'Hanya peminjam berkas ini yang dapat mengembalikannya.'], 403);
        }

        RiwayatPinjam::where('arsip_id', $arsip->id)->where('status', 'Dipinjam')
            ->update(['status' => 'Dikembalikan', 'dikembalikan_at' => now()]);

        $arsip->status_pinjam = 'Tersedia';
        $arsip->peminjam = null;
        $arsip->peminjam_user_id = null;
        $arsip->tanggal_pinjam = null;
        $arsip->durasi_pinjam = null;
        $arsip->keperluan = null;
        $arsip->save();

        return response()->json(['status' => 'success']);
    }

    // Seksi 1: Melihat Daftar Pengajuan yang Menunggu ACC
    public function daftarPengajuan() {
        abort_unless($this->seksiSatu(), 403);
        $pengajuans = Arsip::where('status_pinjam', 'Menunggu')->orderBy('updated_at', 'desc')->get();
        return view('pegawai.pengajuan', compact('pengajuans'));
    }

    // Seksi 1: Menyetujui Pengajuan
    public function approvePinjam($id) {
        abort_unless($this->seksiSatu(), 403);
        $arsip = Arsip::findOrFail($id);
        $arsip->status_pinjam = 'Dipinjam';
        $arsip->save();

        RiwayatPinjam::where('arsip_id', $arsip->id)->where('status', 'Menunggu')
            ->update(['status' => 'Dipinjam', 'disetujui_at' => now()]);

        return response()->json(['status' => 'success']);
    }

    // Seksi 1: Menolak Pengajuan
    public function rejectPinjam($id) {
        abort_unless($this->seksiSatu(), 403);
        $arsip = Arsip::findOrFail($id);

        RiwayatPinjam::where('arsip_id', $arsip->id)->where('status', 'Menunggu')
            ->update(['status' => 'Ditolak']);

        $arsip->status_pinjam = 'Tersedia';
        $arsip->peminjam = null;
        $arsip->peminjam_user_id = null;
        $arsip->tanggal_pinjam = null;
        $arsip->durasi_pinjam = null;
        $arsip->keperluan = null;
        $arsip->save();

        return response()->json(['status' => 'success']);
    }

    // Seksi 2-5: Riwayat peminjaman milik akun yang sedang login saja (semua status)
    public function riwayatSaya() {
        abort_if(Auth::user()->role === 'admin', 403);
        $riwayats = RiwayatPinjam::milikUser(Auth::user())
            ->orderByDesc('created_at')->get();
        return view('pegawai.riwayat-saya', compact('riwayats'));
    }

    // Seksi 1: Riwayat peminjaman & pengembalian (termasuk yang telat)
    public function riwayat() {
        abort_unless($this->bolehKelolaPbt(), 403);

        $riwayats = RiwayatPinjam::whereIn('status', ['Dipinjam', 'Dikembalikan'])->get()
            ->sortBy(function ($r) {
                $rank = $r->is_telat ? 0 : ($r->status === 'Dipinjam' ? 1 : 2);
                $ts = $r->status === 'Dikembalikan'
                    ? 1e10 - optional($r->dikembalikan_at)->timestamp
                    : optional($r->jatuh_tempo)->timestamp;
                return $rank * 1e11 + $ts;
            })->values();

        return view('pegawai.riwayat', compact('riwayats'));
    }

}
