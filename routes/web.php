<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Http\Controllers\Admin\BatchSessionController;
use App\Http\Controllers\Admin\EditorImageController;
use App\Http\Controllers\Admin\KanalDuitkuController;
use App\Http\Controllers\Admin\KesehatanQrisController;
use App\Http\Controllers\Admin\KontenHalamanController;
use App\Http\Controllers\Admin\KopSertifikatController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Mentor\AssessmentController as MentorAssessmentController;
use App\Http\Controllers\Mentor\BatchController as MentorBatchController;
use App\Http\Controllers\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\Mentor\GradingController as MentorGradingController;
use App\Http\Controllers\Mentor\QuestionController as MentorQuestionController;
use App\Http\Controllers\Mentor\QuizController as MentorQuizController;
use App\Http\Controllers\Mentor\SessionController as MentorSessionController;
use App\Http\Controllers\Participant\SessionCheckInController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\BatchController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\CorporateController;
use App\Http\Controllers\Public\CourseController;
use App\Http\Controllers\Public\DaftarAkunController;
use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\FeedController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\MentorController;
use App\Http\Controllers\Public\PartnerController;
use App\Http\Controllers\Public\PendaftaranBatchController;
use App\Http\Controllers\Public\SearchController as PublicSearchController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TestimonialController;
use App\Http\Controllers\Public\TrainingSchemeController;
use App\Modules\Shared\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

/*
 * Halaman publik. Controller-nya berada di composition root
 * (app/Http/Controllers/Public) karena sebagian besar memadukan data dari
 * beberapa modul sekaligus; menaruhnya di dalam modul akan memaksa modul
 * saling bergantung hanya demi kebutuhan tampilan.
 *
 * Route area kerja (admin, mentor, peserta) dimuat oleh modul
 * masing-masing. Lihat dokumentasi/ARSITEKTUR.md §4.
 */

Route::get('/', HomeController::class)->name('home');
Route::get('tentang-kami', AboutController::class)->name('about');

Route::get('pelatihan', [TrainingSchemeController::class, 'index'])->name('schemes.index');
Route::get('pelatihan/{scheme}', [TrainingSchemeController::class, 'show'])->name('schemes.show');

Route::get('kelas', [CourseController::class, 'index'])->name('courses.index');
Route::get('kelas/{course}', [CourseController::class, 'show'])->name('courses.show');
Route::get('kelas/{course}/pratinjau/{lesson}', [CourseController::class, 'preview'])
    ->name('courses.preview');

Route::get('jadwal', [BatchController::class, 'index'])->name('batches.index');
Route::get('jadwal/{batch}', [BatchController::class, 'show'])->name('batches.show');

/*
 * Pendaftaran pelatihan dalam satu halaman.
 *
 * Halaman formulirnya sengaja TERBUKA tanpa auth: menuntut login sebelum
 * orang sempat melihat apa yang diminta adalah tembok pertama dari tiga
 * yang dulu membuat pendaftar menyerah. Akunnya lahir dari formulir ini.
 *
 * Yang dijaga ketat justru dua langkah berikutnya. Pembuatan akun dan
 * pengiriman kode dibatasi lajunya karena keduanya mengirim pesan
 * WhatsApp sungguhan atas permintaan siapa pun dari internet; tanpa
 * batas itu, formulir ini menjadi mesin pengirim pesan gratis.
 */
Route::get('jadwal/{batch}/daftar', [PendaftaranBatchController::class, 'form'])
    ->name('batches.register.form');

Route::post('jadwal/{batch}/daftar/akun', [PendaftaranBatchController::class, 'akun'])
    ->middleware('throttle:5,1')
    ->name('batches.register.account');

Route::post('jadwal/{batch}/daftar/kode-ulang', [PendaftaranBatchController::class, 'kirimUlang'])
    ->middleware('throttle:3,1')
    ->name('batches.register.resend');

Route::post('jadwal/{batch}/daftar/kode', [PendaftaranBatchController::class, 'kode'])
    ->middleware('throttle:10,1')
    ->name('batches.register.code');

Route::post('jadwal/{batch}/daftar/bayar', [PendaftaranBatchController::class, 'bayar'])
    ->middleware(['auth', 'verified', 'role:participant'])
    ->name('batches.register.pay');

/*
 * Satu testimoni, dengan alamat yang dapat dibagikan. Di beranda ia
 * hanya kutipan terpotong; di sini ia utuh beserta videonya.
 */
Route::get('testimoni/{testimonial}', TestimonialController::class)->name('testimonials.show');

Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/feed', FeedController::class)->name('blog.feed');
Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');

// URL publik memakai 'pengajar' karena '/mentor' sudah dipakai area kerja
// mentor di modul Shared. Dua route dengan URI sama akan saling menimpa
// tanpa peringatan — yang terdaftar belakangan menang.
Route::get('pengajar', [MentorController::class, 'index'])->name('mentors.index');
Route::get('pengajar/{mentor}', [MentorController::class, 'show'])->name('mentors.show');
Route::get('mitra', PartnerController::class)->name('partners.index');
Route::get('faq', FaqController::class)->name('faq');

/*
 * Pencarian publik. Batas lajunya longgar — ini fitur bantu, bukan
 * permukaan tebak-tebakan seperti verifikasi sertifikat — tetapi tetap
 * ada agar satu skrip tidak dapat menyapu katalog lewat kueri berulang.
 */
Route::get('cari', PublicSearchController::class)
    ->middleware('throttle:60,1')
    ->name('search');

/*
 * Pengalih bahasa. Sengaja GET dan sengaja memuat ulang halaman penuh,
 * bukan kunjungan Inertia: bahasa ikut menentukan atribut `lang` di
 * elemen <html> dan locale pemformat angka serta tanggal di sisi klien,
 * dan keduanya hanya ditetapkan ulang saat dokumennya sendiri dimuat.
 */
Route::get('bahasa/{locale}', LocaleController::class)->name('locale.switch');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('pelatihan-perusahaan', [CorporateController::class, 'index'])->name('corporate.index');
Route::post('pelatihan-perusahaan', [CorporateController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('corporate.store');

Route::get('kontak', [ContactController::class, 'index'])->name('contact.index');
Route::post('kontak', [ContactController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('contact.store');

Route::middleware(['auth', 'verified'])
    ->get('dashboard', DashboardRedirectController::class)
    ->name('dashboard');

/*
 * Area mentor. Controller-nya di composition root karena memadukan
 * Scheduling (batch, sesi) dengan Enrollment (peserta, kehadiran).
 */
Route::middleware(['auth', 'verified', 'role:mentor'])
    ->prefix('mentor')
    ->name('mentor.')
    ->group(function (): void {
        Route::get('/', MentorDashboardController::class)->name('dashboard');
        Route::get('batch', [MentorBatchController::class, 'index'])->name('batches.index');
        Route::get('batch/{batch:id}', [MentorBatchController::class, 'show'])->name('batches.show');

        Route::put('sesi/{session:id}', [MentorSessionController::class, 'update'])->name('sessions.update');
        Route::post('sesi/{session:id}/presensi', [MentorSessionController::class, 'attendance'])
            ->name('sessions.attendance');
        Route::get('sesi/{session:id}/qr', [MentorSessionController::class, 'qr'])->name('sessions.qr');
        Route::get('sesi/{session:id}/materi', [MentorSessionController::class, 'material'])
            ->name('sessions.material');

        Route::get('asesmen', [MentorAssessmentController::class, 'index'])->name('assessments.index');
        Route::post('asesmen/{enrollment:id}', [MentorAssessmentController::class, 'store'])
            ->name('assessments.store');
        Route::put('asesmen/catatan/{assessment:id}', [MentorAssessmentController::class, 'update'])
            ->name('assessments.update');
    });

/*
 * Penyusun kuis dan penilaian esai — Owner, Staf, maupun Mentor.
 *
 * Dipisahkan dari grup mentor karena kewenangannya lebih luas. Dengan
 * mentor saja, kelas yang skemanya belum punya batch berpengajar —
 * atau kelas mandiri tanpa skema — tidak dapat disentuh siapa pun:
 * kuisnya mustahil disusun, dan esai yang terlanjur dikerjakan peserta
 * menunggu penilaian selamanya.
 *
 * Asesmen kompetensi TIDAK ikut diperluas. Menetapkan hasil Kompeten
 * menuntut lisensi asesor, dan itu urusan orangnya, bukan jabatannya.
 *
 * Prefiks URL-nya tetap /mentor karena halaman dan nama route-nya
 * dipakai bersama; yang berubah hanya siapa yang boleh masuk.
 */
Route::middleware(['auth', 'verified', 'role:owner,staff,mentor'])
    ->prefix('mentor')
    ->name('mentor.')
    ->group(function (): void {
        Route::get('kuis', [MentorQuizController::class, 'index'])->name('quizzes.index');
        Route::post('kuis', [MentorQuizController::class, 'store'])->name('quizzes.store');
        Route::get('kuis/{quiz:id}', [MentorQuizController::class, 'show'])->name('quizzes.show');
        Route::put('kuis/{quiz:id}', [MentorQuizController::class, 'update'])->name('quizzes.update');
        Route::delete('kuis/{quiz:id}', [MentorQuizController::class, 'destroy'])->name('quizzes.destroy');

        Route::post('kuis/{quiz:id}/soal', [MentorQuestionController::class, 'store'])->name('questions.store');
        Route::put('soal/{question:id}', [MentorQuestionController::class, 'update'])->name('questions.update');
        Route::delete('soal/{question:id}', [MentorQuestionController::class, 'destroy'])->name('questions.destroy');

        Route::get('penilaian', [MentorGradingController::class, 'index'])->name('grading.index');
        Route::get('penilaian/{attempt:id}', [MentorGradingController::class, 'show'])->name('grading.show');
        Route::post('penilaian/jawaban/{answer:id}', [MentorGradingController::class, 'store'])
            ->name('grading.store');
    });

/*
 * Check-in mandiri lewat QR. Tanda tangannya kedaluwarsa di penghujung
 * hari sesi, sehingga foto QR yang beredar tidak berlaku esok harinya.
 */
Route::middleware(['auth', 'verified', 'signed'])
    ->get('peserta/presensi/{session:id}', SessionCheckInController::class)
    ->name('peserta.sessions.checkin');

/*
 * Laporan manajemen khusus Owner: angkanya memuat pendapatan, piutang,
 * dan beban kerja tiap mentor. Dirakit dari empat modul sekaligus,
 * sehingga controllernya tinggal di composition root.
 */
/*
 * Pencarian area kerja. Terbuka untuk staf maupun Owner: ini jalan
 * pintas ke halaman yang memang sudah boleh mereka buka, bukan pintu
 * baru ke data lain.
 */
Route::middleware(['auth', 'verified', 'role:owner,staff'])
    ->get('admin/cari', AdminSearchController::class)
    ->name('admin.search');

/*
 * Unggahan gambar dari dalam editor kaya. Dipakai enam formulir dari
 * modul berbeda, jadi route-nya di sini dan bukan di salah satu modul.
 * Haknya disamakan dengan formulir yang memanggilnya: hanya Owner dan
 * Staf yang boleh menulis kolom HTML, jadi hanya mereka yang boleh
 * menitipkan berkas ke disk publik.
 */
Route::middleware(['auth', 'verified', 'role:owner,staff', 'throttle:30,1'])
    ->post('admin/editor/gambar', EditorImageController::class)
    ->name('admin.editor.image');

Route::middleware(['auth', 'verified', 'role:owner'])
    ->prefix('admin/laporan')
    ->name('admin.reports.')
    ->group(function (): void {
        Route::get('/', [ReportController::class, 'summary'])->name('summary');
        Route::get('keuangan', [ReportController::class, 'finance'])->name('finance');
        Route::get('piutang', [ReportController::class, 'receivables'])->name('receivables');
        Route::get('operasional', [ReportController::class, 'operations'])->name('operations');
        Route::get('{laporan}/ekspor', [ReportController::class, 'export'])
            ->whereIn('laporan', ['keuangan', 'operasional', 'mentor'])
            ->name('export');
    });

require __DIR__.'/settings.php';

/*
 * Membuat akun peserta tanpa langsung mendaftar pelatihan.
 *
 * Untuk yang belum menemukan jadwal yang cocok — tanpa pintu ini ia harus
 * menunggu sampai ada batch dibuka hanya demi bisa punya akun.
 *
 * Dibatasi lajunya karena keduanya memicu pesan WhatsApp sungguhan atas
 * permintaan siapa pun dari internet.
 */
Route::get('register', [DaftarAkunController::class, 'form'])->name('register');

Route::post('register', [DaftarAkunController::class, 'simpan'])
    ->middleware('throttle:5,1')
    ->name('register.store');

Route::post('register/kode-ulang', [DaftarAkunController::class, 'kirimUlang'])
    ->middleware('throttle:3,1')
    ->name('register.resend');

Route::post('register/kode', [DaftarAkunController::class, 'kode'])
    ->middleware('throttle:10,1')
    ->name('register.code');

/*
 * Daftar kanal pembayaran Duitku untuk halaman Pengaturan Integrasi.
 *
 * Di composition root, bukan di berkas route modul Platform: daftarnya
 * milik Billing, dan Platform tidak boleh bergantung padanya. Hak akses
 * dan prefiksnya disamakan dengan halaman yang memakainya.
 */
Route::middleware(['auth', 'verified', 'role:owner'])
    ->get('admin/integrasi/kanal-duitku', KanalDuitkuController::class)
    ->name('admin.duitku.channels');

/*
 * Kesiapan gateway QRIS untuk halaman Pengaturan Integrasi.
 *
 * Di composition root dengan alasan yang sama: gateway-nya milik
 * Billing, halamannya milik Platform, dan keduanya tidak boleh saling
 * bergantung.
 */
Route::middleware(['auth', 'verified', 'role:owner'])
    ->get('admin/integrasi/kesehatan-qris', KesehatanQrisController::class)
    ->name('admin.qris.health');

/*
 * Stempel dan tanda tangan sertifikat.
 *
 * Di composition root, bukan di berkas route modul Platform: berkasnya
 * milik Certification sedangkan halamannya milik Platform, dan keduanya
 * tidak boleh saling bergantung.
 *
 * Penghapusan memakai POST, bukan DELETE — hosting memblokir DELETE,
 * PUT, dan PATCH. Lihat commit e31f3db.
 */
Route::middleware(['auth', 'verified', 'role:owner'])
    ->prefix('admin/pengaturan/kop-sertifikat')
    ->name('admin.kop.')
    ->group(function (): void {
        Route::post('/', [KopSertifikatController::class, 'store'])->name('store');
        Route::post('hapus', [KopSertifikatController::class, 'destroy'])->name('destroy');
    });

/*
 * Konten halaman publik.
 *
 * Di composition root bersama registry kolomnya: teksnya milik halaman
 * publik yang juga tinggal di sini, sementara penyimpanannya milik
 * Platform. Khusus Owner — ini mengubah apa yang dibaca pengunjung di
 * halaman depan.
 */
Route::middleware(['auth', 'verified', 'role:owner'])
    ->prefix('admin/pengaturan/konten')
    ->name('admin.konten.')
    ->group(function (): void {
        Route::get('/', [KontenHalamanController::class, 'index'])->name('index');
        Route::get('{halaman}', [KontenHalamanController::class, 'edit'])->name('edit');
        Route::put('{halaman}', [KontenHalamanController::class, 'update'])->name('update');
    });

/*
 * Sesi (pertemuan) sebuah batch.
 *
 * Di composition root, bukan di berkas route modul Scheduling: sesinya
 * milik Scheduling sedangkan presensinya milik Enrollment, dan
 * Scheduling hanya boleh bergantung pada Catalog. Penghapusan sesi
 * harus memeriksa presensi lebih dulu, sehingga controllernya mau tak
 * mau menyentuh keduanya.
 */
Route::middleware(['auth', 'verified', 'role:owner,staff'])
    ->prefix('admin')
    ->name('admin.sessions.')
    ->group(function (): void {
        Route::get('batch/{batch:id}/sesi', [BatchSessionController::class, 'index'])->name('index');
        Route::post('batch/{batch:id}/sesi', [BatchSessionController::class, 'store'])->name('store');
        Route::post('batch/{batch:id}/sesi/buat-otomatis', [BatchSessionController::class, 'generate'])->name('generate');
        Route::put('sesi/{session:id}', [BatchSessionController::class, 'update'])->name('update');
        Route::delete('sesi/{session:id}', [BatchSessionController::class, 'destroy'])->name('destroy');
    });
