<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Mail;

class InvitationSender
{
    /**
     * Token aktivasi tetap dibuat oleh controller dan disimpan sebagai SHA-256.
     * Service ini hanya menentukan cara undangan dibagikan.
     *
     * Untuk pengujian LAN, admin bisa menyalin link ke WhatsApp dan
     * penerima membukanya pada Wi-Fi yang sama, tanpa hosting publik/SMTP.
     */
    public function send(User $recipient, string $url, string $role): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $mailer = (string) config('mail.default', 'log');

        // 127.0.0.1 dan localhost hanya menunjuk ke perangkatnya sendiri.
        if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1', ''], true)) {
            return 'Undangan berhasil dibuat, tetapi link masih menggunakan localhost. '
                .'Agar dapat dibuka dari HP pada Wi-Fi yang sama, ganti APP_URL di .env '
                .'menjadi http://IP-LAPTOP:8000, jalankan server dengan --host=0.0.0.0, '
                .'lalu klik Undang Ulang. Link terbaru akan ditampilkan untuk disalin.';
        }

        // IP privat (192.168.x.x / 10.x.x.x / 172.16-31.x.x).
        // Cukup untuk aktivasi pada jaringan lokal tanpa website publik.
        $isPrivateIpv4 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE) === false;

        if ($isPrivateIpv4) {
            return 'Undangan LAN berhasil dibuat untuk '.$recipient->name.'. '
                .'Salin tautan aktivasi di bawah dan kirim secara pribadi. '
                .'Penerima bisa membukanya dari HP yang terhubung ke Wi-Fi yang sama '
                .'dengan laptop Laravel. Tautan hanya berlaku 48 jam dan satu kali pakai. '
                .'Tidak perlu SMTP atau website publik untuk cara ini.';
        }

        // Di luar LAN, undangan sebaiknya menggunakan HTTPS sungguhan.
        if ($scheme !== 'https') {
            return 'Undangan dibuat tetapi alamat website bukan HTTPS. '
                .'Untuk pengiriman di luar jaringan lokal gunakan website HTTPS. '
                .'Tautan cadangan tetap ditampilkan satu kali.';
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            return 'Undangan dibuat. Email belum dikirim karena MAIL_MAILER masih log/array. '
                .'Salin tautan undangan dan kirim langsung kepada penerima.';
        }

        try {
            Mail::raw(
                "Halo {$recipient->name},\n\n"
                ."Anda diundang menjadi {$role} di Belanjain.\n\n"
                ."Buka tautan ini untuk membuat password akun Anda:\n{$url}\n\n"
                ."Tautan berlaku 48 jam dan hanya dapat dipakai sekali.\n"
                ."Jika Anda tidak meminta undangan ini, abaikan pesan ini.\n\nTim Belanjain",
                function ($message) use ($recipient, $role): void {
                    $message->to($recipient->email)
                        ->subject('Undangan Aktivasi '.ucfirst($role).' - Belanjain');
                }
            );

            return 'Undangan berhasil dikirim ke '.$recipient->email.'. '
                .'Tautan cadangan ditampilkan satu kali di bawah.';
        } catch (\Throwable $exception) {
            report($exception);
            return 'Undangan dan akun berhasil dibuat, tetapi email gagal dikirim. '
                .'Salin tautan undangan yang ditampilkan dan kirim secara pribadi.';
        }
    }
}