<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPinjam;
use App\Rules\PasswordKuat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function index()
    {
        return view('profil.index', ['user' => Auth::user()]);
    }

    // Simpan data diri
    public function update(Request $request)
    {
        $user = Auth::user();
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $request->validateWithBag('profil', [
            'nama_lengkap' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => 'required',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date|before:today',
            'jabatan' => 'nullable|string|max:100',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        // Nomor HP dirapikan ke format 62xxxxxxxxxx (dipakai untuk WhatsApp)
        $hp = RiwayatPinjam::normalisasiWa($request->no_hp);
        if (!$hp) {
            return back()->withInput()->withErrors(['no_hp' => 'Nomor HP tidak valid. Contoh: 081234567890'], 'profil');
        }

        $user->update([
            'nama_lengkap' => trim($request->nama_lengkap),
            'email' => $request->email,
            'no_hp' => $hp,
            'tempat_lahir' => $request->tempat_lahir ? trim($request->tempat_lahir) : null,
            'tanggal_lahir' => $request->tanggal_lahir ?: null,
            'jabatan' => $request->jabatan ? trim($request->jabatan) : null,
        ]);

        return redirect()->route('profil')->with('success', 'Data profil berhasil disimpan.');
    }

    // Upload / ganti foto profil
    public function uploadFoto(Request $request)
    {
        $request->validateWithBag('foto', [
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $file = $request->file('foto');
        $nama = 'user-' . $user->id . '-' . Str::random(10) . '.' . $file->guessExtension();

        $file->move(public_path('foto-profil'), $nama);
        $this->hapusFileFoto($user->foto);
        $user->update(['foto' => $nama]);

        return redirect()->route('profil')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto()
    {
        $user = Auth::user();
        $this->hapusFileFoto($user->foto);
        $user->update(['foto' => null]);

        return redirect()->route('profil')->with('success', 'Foto profil dihapus. Inisial nama akan ditampilkan.');
    }

    // Ganti password (wajib password lama)
    public function gantiPassword(Request $request)
    {
        $request->validateWithBag('password', [
            'password_lama' => 'required',
            'password' => ['required', new PasswordKuat],
            'confirm_password' => 'required|same:password',
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'confirm_password.same' => 'Konfirmasi password tidak cocok!',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->password_lama, $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.'], 'password');
        }
        if (Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'Password baru tidak boleh sama dengan password lama.'], 'password');
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('profil')->with('success', 'Password berhasil diganti.');
    }

    private function hapusFileFoto(?string $nama): void
    {
        if ($nama) {
            File::delete(public_path('foto-profil/' . basename($nama)));
        }
    }
}
