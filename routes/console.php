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
use App\Modules\Enrollment\Jobs\SendDocumentReminders;
use App\Modules\Enrollment\Jobs\SendWhatsAppBatchReminders;
use App\Modules\Enrollment\Jobs\SyncEnrollmentProgress;
use App\Modules\Event\Jobs\ReleaseUnpaidRegistrations;
use App\Modules\Platform\Jobs\SyncEmailStatus;
use App\Modules\Scheduling\Jobs\SyncBatchStatus;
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
 * Jamnya mengikuti zona waktu aplikasi, yaitu Asia/Jakarta, sehingga
 * "08:00" berarti pagi menurut peserta — bukan menurut server. Sebelumnya
 * aplikasi berjalan pada UTC dan kalimat itu tidak benar: pengingat
 * "pelatihan Anda besok pagi" menyala pukul 15:00 WIB.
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
    ->withoutOverlapping()
    ->name('billing:payment-due-reminders');

Schedule::job(new SendBatchStartReminders)
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->name('enrollment:batch-start-reminders');

/*
 * Status batch dan status pendaftaran dimajukan mengikuti tanggalnya.
 *
 * Pukul satu dini hari, sebelum pengingat pagi. Batch yang hari ini
 * dimulai sudah berstatus "Sedang Berjalan" ketika staf membuka area
 * kerjanya, dan pendaftaran yang pelatihannya berakhir kemarin sudah
 * terbaca "Selesai".
 *
 * Urutannya sengaja: batch lebih dulu, baru pendaftarannya. Keduanya
 * membaca tanggal yang sama, jadi urutan ini bukan syarat kebenaran —
 * hanya agar keadaan yang terbaca staf tidak pernah setengah jalan.
 */
Schedule::job(new SyncBatchStatus)
    ->dailyAt('01:10')
    ->withoutOverlapping()
    ->name('scheduling:sync-batch-status');

Schedule::job(new SyncEnrollmentProgress)
    ->dailyAt('01:20')
    ->withoutOverlapping()
    ->name('enrollment:sync-progress');

/*
 * Pengingat terakhir lewat WhatsApp, sehari sebelum mulai. Pukul
 * sembilan, bukan subuh: pesan WhatsApp yang datang terlalu pagi
 * dibaca sambil setengah bangun lalu dilupakan.
 */
Schedule::job(new SendWhatsAppBatchReminders)
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->name('enrollment:batch-whatsapp-reminders');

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
    ->withoutOverlapping()
    ->name('certification:mark-expired-certificates');

/*
 * Komisi afiliasi yang masa tahannya sudah lewat.
 *
 * Saldo afiliat dihitung dari kolom status, bukan dari perbandingan
 * tanggal saat dibaca. Bedanya penting: bila saldo dihitung langsung
 * dari `matures_at <= now()`, komisi matang sendiri di tengah malam
 * tanpa jejak, dan tidak ada tempat untuk menahan satu komisi yang
 * sedang disengketakan.
 *
 * Tiap pagi sebelum jam kerja — afiliat yang membuka halamannya pagi
 * hari sudah melihat saldo hari itu.
 */
Schedule::command('affiliate:mature-commissions')
    ->dailyAt('03:00')
    ->runInBackground()
    ->withoutOverlapping()
    ->name('affiliate:mature-commissions');

/*
 * Gambar editor yang tidak dirujuk isi mana pun.
 *
 * Satu-satunya pekerjaan terjadwal yang berupa perintah Artisan, bukan
 * job. Alasannya ada di docblock PurgeOrphanedEditorImages: perintah ini
 * menghapus berkas, jadi operator harus dapat memeriksanya lebih dulu
 * dengan `php artisan editor:purge-images --dry-run`.
 *
 * runInBackground() menjaga agar pemindaian enam tabel tidak menahan
 * detak penjadwal, yaitu alasan yang sama mengapa pekerjaan lain memakai
 * antrean.
 *
 * Sekali sepekan sudah cukup: berkas yatim tidak merusak apa pun, hanya
 * memakan ruang disk, dan jeda 24 jam bawaannya memastikan tulisan yang
 * sedang disusun staf tidak ikut kehilangan gambarnya.
 */
Schedule::command('editor:purge-images')
    ->weeklyOn(0, '02:00')
    ->runInBackground()
    ->withoutOverlapping()
    ->name('editor:purge-images');

// Kursi acara yang tagihannya basi dilepas tiap jam, mengikuti irama
// ExpireStalePayments yang menutup tagihannya. Lebih jarang dari itu
// membuat acara tampil penuh padahal kursinya sudah bebas.
Schedule::job(new ReleaseUnpaidRegistrations)
    ->hourly()
    ->withoutOverlapping()
    ->name('event:release-unpaid-registrations');

/*
 * Status email yang tertinggal disamakan tiap jam.
 *
 * Webhook bisa hilang — rahasia penanda tangan yang basi pernah menelan
 * lima jam peristiwa pengiriman — dan ketika itu terjadi halaman admin
 * menampilkan "Dalam Antrean" untuk email yang sudah dibaca penerimanya.
 * Tiap jam sudah cukup: yang dipulihkan adalah catatan, bukan email itu
 * sendiri, dan emailnya sendiri tidak pernah tertahan.
 */
Schedule::job(new SyncEmailStatus)
    ->hourly()
    ->withoutOverlapping()
    ->name('platform:sync-email-status');

/*
 * Pengingat berkas bagi yang sudah membayar.
 *
 * Sekali sehari pada jam kerja sudah cukup: yang dikejar bukan menit,
 * melainkan peserta yang lupa selama berhari-hari. Jamnya sengaja pagi
 * agar pesannya terbaca saat orang masih sempat mengurusnya, bukan
 * tengah malam.
 */
Schedule::job(new SendDocumentReminders)
    ->dailyAt('09:30')
    ->withoutOverlapping()
    ->name('enrollment:document-reminders');
