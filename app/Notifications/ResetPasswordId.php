<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordId extends ResetPassword
{
    public function toMail($notifiable)
    {
        $url = $this->resetUrl($notifiable);
        $menit = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Atur ulang password Arsip PBT ATR/BPN')
            ->greeting('Halo, ' . $notifiable->nama_seksi . '!')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun Arsip PBT Anda (username: ' . $notifiable->username . ').')
            ->action('Buat Password Baru', $url)
            ->line("Tautan ini berlaku selama {$menit} menit dan hanya bisa dipakai sekali.")
            ->line('Jika Anda tidak merasa memintanya, abaikan email ini. Password Anda tidak akan berubah.')
            ->salutation('Salam, Arsip PBT Kementerian ATR/BPN');
    }
}
