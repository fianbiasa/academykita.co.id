<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Billing\Jobs\ExpireStalePayments;
use App\Modules\Billing\Jobs\SendPaymentDueReminders;
use App\Modules\Billing\Jobs\SyncPaymentStatus;
use App\Modules\Certification\Jobs\MarkExpiredCertificates;
use App\Modules\Enrollment\Jobs\SendBatchStartReminders;
use App\Modules\Platform\Support\LocalTime;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Pekerjaan terjadwal.
 *
 * Seluruhnya dikirim sebagai job, bukan perintah Artisan, agar beban kerjanya
 * berpindah ke antrean dan penjadwal tidak tertahan oleh layanan luar yang
 * lambat.
 *
 * Setiap pekerjaan berjam tetap menyebut zonanya sendiri. Aplikasi berjalan
 * pada UTC (config/app.php), sehingga tanpa ->timezone() sebuah
 * dailyAt('08:00') menyala pukul 15:00 WIB — dan pengingat "pelatihan Anda
 * besok pagi" sampai di tangan peserta pada sore hari.
 *
 * withoutOverlapping() menjaga agar detak yang menumpuk — misalnya setelah
 * server sempat mati — tidak menjalankan pekerjaan yang sama berbarengan.
 */

// Tagihan basi ditutup tiap jam. Lebih jarang dari itu membuat laporan staf
// terus menampilkan kursi yang sebenarnya sudah dilepas.
Schedule::job(new ExpireStalePayments)
    ->hourly()
    ->withoutOverlapping()
    ->name('billing:expire-stale-payments');

// Pengingat cukup sekali sehari pada jam kerja. Menjalankannya tiap jam tidak
// menambah apa pun — penandanya sudah memastikan satu pengingat per tagihan —
// dan email tengah malam hanya mengganggu.
Schedule::job(new SendPaymentDueReminders)
    ->dailyAt('09:00')
    ->timezone(LocalTime::ZONE)
    ->withoutOverlapping()
    ->name('billing:payment-due-reminders');

Schedule::job(new SendBatchStartReminders)
    ->dailyAt('08:00')
    ->timezone(LocalTime::ZONE)
    ->withoutOverlapping()
    ->name('enrollment:batch-start-reminders');

// Rekonsiliasi pembayaran gateway yang callback-nya tidak pernah sampai.
// Seperempat jam sekali cukup: peserta yang sudah membayar menunggu paling
// lama selama itu, dan kuota permintaan ke Duitku tetap hemat.
Schedule::job(new SyncPaymentStatus)
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->name('billing:sync-payment-status');

// Masa berlaku sertifikat dihitung dalam hari, bukan jam. Sekali sehari
// sebelum jam kerja sudah cukup, dan halaman verifikasi publik tetap benar
// di antaranya karena memeriksa tanggalnya sendiri.
Schedule::job(new MarkExpiredCertificates)
    ->dailyAt('01:00')
    ->timezone(LocalTime::ZONE)
    ->withoutOverlapping()
    ->name('certification:mark-expired-certificates');
