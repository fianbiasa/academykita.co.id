<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Public;

use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Services\CourseAccess;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pembelian kelas online yang bertipe akses `purchasable`.
 *
 * Kelas yang dibeli langsung tidak menyertai batch pelatihan mana pun,
 * sehingga aksesnya tidak lahir dari verifikasi pendaftaran. Tagihannya
 * memakai kontrak Billing yang sama dengan pendaftaran dan tiket acara,
 * dan akses dibuka oleh GrantCourseAccessOnPurchase setelah lunas —
 * bukan di sini.
 *
 * Kelasnya sendiri yang menjadi `payable`. Tidak ada baris perantara
 * berstatus "menunggu bayar": satu-satunya penanda akses adalah baris
 * `course_enrollments`, dan membuatnya lebih dulu berarti membuka
 * kelasnya sebelum dibayar.
 */
class CoursePurchaseController
{
    public function __construct(
        private readonly PaymentCreator $payments,
        private readonly CourseAccess $access,
    ) {}

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);

        abort_unless(
            $course->access_type->requiresPayment() && (float) $course->price > 0,
            404,
        );

        $payer = $request->user();

        if ($payer === null) {
            /*
             * Tagihan menuntut akun: pembayaran perlu ditelusuri,
             * diverifikasi, dan dibuka kembali oleh pemiliknya.
             */
            return to_route('login')->with(
                'success',
                'Kelas ini berbayar. Masuk atau buat akun peserta terlebih dahulu, lalu beli kembali.',
            );
        }

        /*
         * Halaman tagihan hanya terbuka untuk peran peserta. Tanpa
         * pemeriksaan ini, staf atau mentor yang menekan Beli akan
         * menabrak 403 setelah tagihannya terlanjur terbit.
         */
        if (! $payer->hasRole(UserRole::Participant)) {
            return back()->withErrors([
                'purchase' => 'Akun '.$payer->role->label().' tidak dapat membeli kelas. Gunakan akun peserta.',
            ]);
        }

        if ($this->access->canViewCourse($payer, $course)) {
            return to_route('courses.show', $course)->with(
                'success',
                'Anda sudah memiliki akses ke kelas ini.',
            );
        }

        /*
         * Tagihan yang masih terbuka tidak ditumpuk — menekan Beli dua
         * kali adalah hal yang wajar ketika halaman pembayaran lambat
         * terbuka. Pemeriksaannya tidak di sini melainkan di dalam
         * CreatePayment, yang mengunci barisnya lebih dulu; menyalinnya
         * ke sini hanya menghasilkan dua tempat yang dapat berbeda
         * pendapat tentang tagihan mana yang masih berlaku.
         */
        $result = $this->payments->handle(
            payable: $course,
            payer: $payer,
            amount: (float) $course->price,
        );

        return to_route('peserta.payments.show', $result['payment'])->with(
            'success',
            'Tagihan diterbitkan. Kelas terbuka otomatis setelah pembayaran Anda lunas.',
        );
    }
}
