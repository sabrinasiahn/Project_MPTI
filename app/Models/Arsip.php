<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Arsip extends Model
{
    protected $fillable = [
        'nomor', 'tahun', 'kecamatan', 'kelurahan', 'nama_file', 'pengunggah',
        'status', 'status_pinjam', 'peminjam', 'peminjam_user_id', 'tanggal_pinjam', 'durasi_pinjam', 'keperluan'
    ];

    // Apakah berkas ini sedang dipinjam oleh akun tersebut (hanya peminjam yang boleh mengembalikan)
    public function dipinjamOleh(User $u): bool
    {
        if ($this->status_pinjam !== 'Dipinjam') { return false; }
        if ($this->peminjam_user_id) { return (int) $this->peminjam_user_id === (int) $u->id; }
        // Data lama yang belum terikat akun: pakai pencocokan nama seksi seperti sebelumnya
        return str_contains(strtolower((string) $this->peminjam), strtolower($u->nama_seksi));
    }

    // Tanggal jatuh tempo pengembalian berkas yang sedang dipinjam
    public function getJatuhTempoAttribute()
    {
        if (!$this->tanggal_pinjam) { return null; }
        return Carbon::parse($this->tanggal_pinjam)->addDays(RiwayatPinjam::hariDurasi($this->durasi_pinjam));
    }

    public function getIsTelatAttribute(): bool
    {
        return $this->status_pinjam === 'Dipinjam' && $this->jatuh_tempo && now()->startOfDay()->gt($this->jatuh_tempo->startOfDay());
    }
}
