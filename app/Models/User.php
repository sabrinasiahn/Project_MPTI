<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
    'nama_seksi',
    'username',
    'password',
    'role',
    'no_hp',
    'email',
    'nama_lengkap',
    'tempat_lahir',
    'tanggal_lahir',
    'jabatan',
    'foto',
];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tanggal_lahir' => 'date',
            'password' => 'hashed',
        ];
    }

    // Email reset password memakai template berbahasa Indonesia
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordId($token));
    }

    // ---------- Profil: nama, inisial, foto ----------

    // Nama yang ditampilkan di sidebar. Kalau nama lengkap belum diisi, pakai username.
    public function getNamaTampilAttribute(): string
    {
        return $this->nama_lengkap ?: $this->username;
    }

    // Inisial dari nama: dua kata -> huruf pertama tiap kata, satu kata -> dua huruf pertama.
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/[\s._-]+/u', trim($this->nama_tampil), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $ini = count($kata) >= 2
            ? mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1)
            : mb_substr($kata[0], 0, 2);
        return mb_strtoupper($ini);
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (!$this->foto || !is_file(public_path('foto-profil/' . $this->foto))) { return null; }
        return asset('foto-profil/' . $this->foto) . '?v=' . filemtime(public_path('foto-profil/' . $this->foto));
    }
}
