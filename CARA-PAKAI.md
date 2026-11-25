# Arsip BPN — source, SQL, berkas, dan OCR lokal

## Isi paket
- Source Laravel yang telah diperbarui.
- `database/current.sql`: snapshot database serah-terima asli, bukan database yang berisi akun pengujian.
- Berkas arsip di `storage/app/public`, `storage/app/private`, dan `public/storage`.
- `database/FILE-MANIFEST.json`: 970 file yang tersedia beserta SHA-256; 49 rujukan file lama tidak tersedia pada sumber awal. Pembaruan OCR tidak menambah atau menghapus arsip bisnis.
- Mesin OCR Windows portabel di `tools/tesseract` dan `tools/ghostscript`; tidak memakai server pribadi pembuat.

## Menjalankan di Windows
1. Ekstrak paket ke folder milik sendiri. Sediakan PHP 8.2+ dengan ekstensi Laravel, Composer, dan MySQL/MariaDB.
2. Buka terminal dalam folder `arsip-BPN`, jalankan `composer install`.
3. Buat database sendiri, impor `database/current.sql`, lalu atur koneksi database di `.env`. Untuk instalasi baru jalankan `php artisan key:generate`; jangan mengganti APP_KEY instalasi lama tanpa rencana migrasi data terenkripsi.
4. Jalankan `php artisan migrate --force` untuk tabel penyimpanan hasil pembacaan dokumen. Jangan menjalankan `migrate:fresh` atau `db:wipe` karena akan menghapus data.
5. Jalankan `php artisan storage:link` dan `php artisan optimize:clear`.
6. Jalankan `php artisan serve` lalu buka alamat yang ditampilkan.
7. `tools/` harus tetap berada dalam folder aplikasi; proses PHP perlu izin menulis folder sementara dan `storage/`.
8. Adapter OpenAI-compatible (9Router pada paket ini) memakai sertifikat CA bawaan `tools/cacert.pem` untuk memverifikasi HTTPS. Jangan menghapus berkas ini atau menonaktifkan verifikasi sertifikat. Adapter tidak memerlukan perubahan `php.ini`; jika aplikasi PHP lain memerlukan CA, periksa konfigurasi aktif dengan `php --ini`.

## Cara membaca dokumen
- Pencarian daftar arsip tidak menjalankan OCR.
- Di Asisten PBT, tulis permintaan baca secara eksplisit, misalnya `baca dokumen arsip 111` atau `baca dokumen nomor 61 tahun 2022`.
- Permintaan yang tidak cukup jelas tidak boleh menebak berkas; gunakan ID arsip atau nomor dan tahun yang lengkap.
- Hasil dibaca dari berkas arsip yang dipilih, lalu disimpan pada tabel `document_readings` bersama hash berkas. Permintaan ulang memakai hasil tersimpan selama berkas tidak berubah.
- Pada `DOCUMENT_OCR_ENGINE=local`, PDF dengan teks dibaca langsung; PDF scan/gambar dibaca dengan Tesseract. Pada `auto` dengan key 9Router, PDF dirasterisasi dan gambar halaman dikirim ke model visual. Pembacaan scan/visual dibatasi 10 halaman per dokumen; berkas melebihi batas ditolak, bukan disimpan sebagai hasil parsial. Kegagalan jaringan atau hasil model yang tidak valid dilaporkan; fallback lokal dipakai ketika mode lokal dipilih, key kosong, atau akses provider ditolak.
- Hasil OCR bisa salah jika scan buram, miring, tulisan tangan, atau nomor/garis peta bertumpuk. Cocokkan kembali dengan dokumen asli. Data hasil baca bukan perubahan otomatis atas data arsip.

## Chatbot dan OCR lewat 9Router (paket privat berizin)
Paket privat ini menyertakan credential API 9Router milik Leo hanya di backend `.env`, sesuai izin khusus Leo untuk ZIP ini. Ini pengecualian untuk paket ini saja, bukan izin menyertakan key pada paket berikutnya. Jangan memublikasikan ZIP, `.env`, atau key; jangan menaruh key di JavaScript/frontend maupun Git. `.env.example` tetap tanpa credential.

Konfigurasi aktif:
```
OMNIROUTE_BASE_URL=https://9router.seikouverse.com/v1
OMNIROUTE_MODEL=cx/gpt-6-luna
DOCUMENT_OCR_ENGINE=auto
```
`OMNIROUTE_API_KEY` sudah diisi di `.env`; tidak dicetak di panduan ini. Nama `OMNIROUTE_*` dan `services.omniroute` merupakan nama konfigurasi lama adapter OpenAI-compatible, tetapi endpoint dan credential paket ini adalah 9Router, BUKAN OmniRoute. Pesan galat lama mungkin masih menyebut OmniRoute.

Chat AI dan OCR visual memerlukan internet serta ketersediaan gateway 9Router milik Leo dan providernya. Endpoint HTTPS publik ini tidak memerlukan Tailscale. Key dapat dicabut, kuota dapat habis, dan provider/jaringan dapat gagal; akses bukan jaminan layanan gratis atau permanen. Setelah mengubah `.env`, jalankan `php artisan optimize:clear`.

Model telah diuji untuk chat nonstreaming, pemanggilan alat beserta balasan lanjut, dan gambar sintetis. Pada `auto`, gambar/halaman scan yang diminta untuk dibaca dapat dikirim ke 9Router/provider; gunakan hanya jika berwenang mengirim dokumen tersebut. Untuk OCR lokal tanpa mengirim gambar, pilih `DOCUMENT_OCR_ENGINE=local`; mesin Windows di `tools/` tetap tersedia. Chat AI tetap memerlukan jaringan. Batas scan tetap 10 halaman. Cocokkan jawaban AI dengan dokumen asli; mengganti provider tidak membaca ulang hasil lama secara otomatis.

Google AI Studio tidak diperlukan. Perubahan paket hanya konfigurasi `.env`, kedua panduan, dan hash entri terkait di `MANIFEST.json`; source, SQL, dan berkas arsip tidak diubah.

## Lisensi dependensi
Tesseract dan model bahasanya mengikuti lisensi bawaan masing-masing. Ghostscript mengikuti lisensi AGPL/komersial yang disertakan pada `tools/ghostscript/LICENSE`; tinjau ketentuan tersebut sebelum mendistribusikan ulang untuk kebutuhan komersial. Semua source dan lisensi asli dependensi tetap berlaku.
