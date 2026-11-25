<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPinjam extends Model
{
    protected $fillable = [
        'arsip_id', 'user_id', 'nomor', 'tahun', 'kecamatan', 'peminjam', 'seksi', 'no_wa',
        'tanggal_pinjam', 'durasi_pinjam', 'jatuh_tempo', 'keperluan', 'status',
        'disetujui_at', 'dikembalikan_at',
    ];

    protected $casts = [
        'tanggal_pinjam' => 'date',
        'jatuh_tempo' => 'date',
        'disetujui_at' => 'datetime',
        'dikembalikan_at' => 'datetime',
    ];

    // Riwayat milik satu akun (data lama tanpa pemilik jatuh ke seksi yang sama)
    public function scopeMilikUser($q, User $u)
    {
        return $q->where(function ($w) use ($u) {
            $w->where('user_id', $u->id)
              ->orWhere(fn ($x) => $x->whereNull('user_id')->where('seksi', $u->nama_seksi));
        });
    }

    // Pilihan durasi -> jumlah hari ("Lainnya" dihitung 7 hari)
    public static function hariDurasi(?string $durasi): int
    {
        return ['1 Hari' => 1, '2 Hari' => 2, '3 Hari' => 3, '1 Minggu' => 7][$durasi] ?? 7;
    }

    // Rapikan nomor WA ke format 62xxxxxxxxxx; null jika tidak valid
    public static function normalisasiWa(?string $no): ?string
    {
        $d = preg_replace('/\D/', '', (string) $no);
        if (str_starts_with($d, '0')) { $d = '62' . substr($d, 1); }
        elseif (str_starts_with($d, '8')) { $d = '62' . $d; }
        return (str_starts_with($d, '62') && strlen($d) >= 10 && strlen($d) <= 15) ? $d : null;
    }

    // Berapa hari lewat dari jatuh tempo (0 jika belum lewat)
    public function selisihTelat(): int
    {
        if (!$this->jatuh_tempo) { return 0; }
        $ref = $this->status === 'Dikembalikan' ? ($this->dikembalikan_at ?? now()) : now();
        $hari = (int) floor(($ref->copy()->startOfDay()->timestamp - $this->jatuh_tempo->copy()->startOfDay()->timestamp) / 86400);
        return max(0, $hari);
    }

    public function getIsTelatAttribute(): bool
    {
        return $this->status === 'Dipinjam' && $this->selisihTelat() > 0;
    }

    public function getDikembalikanTelatAttribute(): bool
    {
        return $this->status === 'Dikembalikan' && $this->selisihTelat() > 0;
    }

    // Tautan WhatsApp dengan pesan permintaan pengembalian yang sudah terisi
    public function getWaLinkAttribute(): ?string
    {
        if (!$this->no_wa) { return null; }
        $jt = $this->jatuh_tempo ? $this->jatuh_tempo->locale('id')->translatedFormat('d F Y') : '-';
        $pesan = "Assalamualaikum Bapak/Ibu {$this->peminjam}, kami dari Seksi 1 (Arsip PBT). "
            . "Mohon berkenan mengembalikan berkas PBT No. {$this->nomor}/{$this->tahun} ({$this->kecamatan}) "
            . ($this->is_telat
                ? "yang sudah melewati batas pengembalian {$this->selisihTelat()} hari (jatuh tempo {$jt}). "
                : "yang jatuh tempo pada {$jt}. ")
            . "Terima kasih.";
        return 'https://wa.me/' . $this->no_wa . '?text=' . rawurlencode($pesan);
    }
}
