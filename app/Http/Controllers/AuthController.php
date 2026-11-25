<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $request->validate([
            'nama_seksi' => 'required|in:Seksi 1,Seksi 2,Seksi 3,Seksi 4,Seksi 5',
            'username' => 'required|unique:users',
            'no_hp' => ['required', 'regex:/^08[0-9]{8,11}$/'],
            'email' => 'required|email|ends_with:@gmail.com|max:255|unique:users,email',
            'password' => ['required', new \App\Rules\PasswordKuat],
            'confirm_password' => 'required|same:password',
        ], [
            'no_hp.regex' => 'Nomor WhatsApp harus diawali 08 dan hanya berisi 10–13 digit.',
            'email.ends_with' => 'Email wajib menggunakan @gmail.com',
            'nama_seksi.in' => 'Pilih Seksi 1 sampai Seksi 5.',
            'username.unique' => 'Username sudah dipakai, silakan cari yang lain.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'confirm_password.same' => 'Konfirmasi password tidak cocok!'
        ]);

        // Nomor HP dirapikan ke format 62xxxxxxxxxx (dipakai untuk WhatsApp)
        $hp = \App\Models\RiwayatPinjam::normalisasiWa($request->no_hp);
        if (!$hp) {
            return back()->withInput()->withErrors(['no_hp' => 'Nomor HP tidak valid. Contoh: 081234567890']);
        }

        // Akun daftar mandiri selalu Pegawai. Administrator hanya satu akun dan tidak bisa didaftarkan dari sini.
        User::create([
            'nama_seksi' => $request->nama_seksi,
            'username' => $request->username,
            'no_hp' => $hp,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Password diamankan
            'role' => 'pegawai',
        ]);

        return redirect()->route('login')->with('success', 'Akun berhasil dibuat! Silakan Login.');
    }

    public function login(Request $request)
    {
        if (Auth::attempt(['username' => $request->username, 'password' => $request->password])) {
            $request->session()->regenerate();
            
            // Cek role untuk diarahkan ke dashboard yang benar
            if (Auth::user()->role == 'admin') {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->route('pegawai.dashboard');
        }
        return back()->withErrors(['username' => 'Username atau Password salah!']);
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    // ---------- Lupa password lewat email ----------
    public function showForgot() { return view('auth.forgot'); }

    public function sendResetLink(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        try {
            $status = \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['email' => 'Email belum bisa dikirim saat ini. Silakan hubungi administrator.']);
        }

        if ($status === \Illuminate\Support\Facades\Password::RESET_THROTTLED) {
            return back()->withInput()->withErrors(['email' => 'Terlalu sering meminta tautan. Coba lagi sebentar lagi.']);
        }

        // Pesan sama untuk email terdaftar maupun tidak, agar daftar email tidak bisa ditebak
        $pesan = 'Jika email tersebut terdaftar, tautan untuk membuat password baru sudah dikirim. Periksa kotak masuk atau folder spam.';

        // Hanya saat pengembangan (APP_ENV=local) dengan MAIL_MAILER=log: email TIDAK dikirim sungguhan,
        // jadi beri petunjuk di mana tautannya. Tidak tampil di server produksi.
        if (app()->environment('local') && config('mail.default') === 'log') {
            $pesan .= ' [Mode pengembangan: email belum dikirim sungguhan, tautan ada di storage/logs/laravel.log. Ubah MAIL_MAILER di .env agar email terkirim.]';
        }

        return back()->with('status', $pesan);
    }

    public function showReset(Request $request, $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', new \App\Rules\PasswordKuat],
            'confirm_password' => 'required|same:password',
        ], [
            'confirm_password.same' => 'Konfirmasi password tidak cocok!',
        ]);

        $status = \Illuminate\Support\Facades\Password::reset([
            'email' => $request->email,
            'password' => $request->password,
            'password_confirmation' => $request->confirm_password,
            'token' => $request->token,
        ], function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();
            event(new \Illuminate\Auth\Events\PasswordReset($user));
        });

        if ($status === \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.']);
    }
}
