<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email "lupa sandi" berbahasa Indonesia. Tautan berlaku sesuai config auth.passwords.users.expire (60 menit). */
class ResetSandi extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $menit = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject("Atur ulang password Tiro's Gym")
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kami menerima permintaan untuk mengatur ulang password akunmu di aplikasi pembukuan Tiro\'s Gym.')
            ->action('Atur ulang password', $url)
            ->line("Tautan ini berlaku {$menit} menit dan hanya bisa dipakai sekali.")
            ->line('Kalau kamu tidak merasa memintanya, abaikan saja email ini. Password lamamu tetap aman.')
            ->salutation("Tiro's Gym");
    }
}
