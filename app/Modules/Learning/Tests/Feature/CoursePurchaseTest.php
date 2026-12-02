<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Jobs\IssueExternalInvoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pembelian kelas online yang bertipe `purchasable`.
 *
 * Sebelum alur ini ada, `purchasable` berperilaku persis seperti
 * `enrolled_only`: harganya dipajang di halaman publik, tetapi satu-
 * satunya jalan masuk tetap lewat verifikasi pendaftaran batch — dan
 * tombol di halamannya mengirim pengunjung mendaftar batch, tepat di
 * bawah harga kelas yang tidak bisa dibelinya.
 */
class CoursePurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function purchasableCourse(float $price = 1_500_000): Course
    {
        return Course::factory()->create([
            'is_published' => true,
            'access_type' => CourseAccessType::Purchasable,
            'price' => $price,
            'access_duration_days' => 180,
        ]);
    }

    #[Test]
    public function peserta_mendapat_tagihan_saat_membeli(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $this->actingAs($user)
            ->post(route('courses.purchase', $course))
            ->assertSessionHasNoErrors();

        $payment = Payment::sole();

        $this->assertSame($course->getMorphClass(), $payment->payable_type);
        $this->assertSame($course->id, $payment->payable_id);
        $this->assertSame(1_500_000.0, (float) $payment->total_amount);
    }

    /**
     * Membayar bukan berarti sudah boleh belajar — akses baru dibuka
     * setelah tagihannya lunas.
     */
    #[Test]
    public function akses_belum_terbuka_sebelum_lunas(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $this->actingAs($user)->post(route('courses.purchase', $course));

        $this->assertDatabaseCount('course_enrollments', 0);
        $this->actingAs($user)->get(route('peserta.courses.show', $course))->assertForbidden();
    }

    #[Test]
    public function akses_terbuka_setelah_pembayaran_lunas(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $payment = Payment::factory()->forPayable($course)->paid()->create([
            'user_id' => $user->id,
            'amount' => 1_500_000, 'fee_amount' => 0, 'total_amount' => 1_500_000,
        ]);

        PaymentSucceeded::dispatch($payment);

        $access = CourseEnrollment::sole();

        $this->assertSame($user->id, $access->user_id);
        $this->assertSame($payment->id, $access->payment_id);
        $this->assertNotNull($access->access_expires_at);
        $this->actingAs($user)->get(route('peserta.courses.show', $course))->assertOk();
    }

    /**
     * Webhook Duitku dapat tiba dua kali untuk tagihan yang sama.
     */
    #[Test]
    public function pelunasan_berulang_tidak_menggandakan_akses(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $payment = Payment::factory()->forPayable($course)->paid()->create(['user_id' => $user->id]);

        PaymentSucceeded::dispatch($payment);
        PaymentSucceeded::dispatch($payment);

        $this->assertDatabaseCount('course_enrollments', 1);
    }

    /**
     * Menekan Beli dua kali — wajar ketika halaman pembayaran lambat
     * terbuka — tidak boleh melahirkan dua tagihan.
     */
    #[Test]
    public function beli_dua_kali_memakai_ulang_tagihan_yang_terbuka(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $this->actingAs($user)->post(route('courses.purchase', $course));
        $this->actingAs($user)->post(route('courses.purchase', $course));

        $this->assertDatabaseCount('payments', 1);
    }

    /**
     * Kelas adalah payable yang dibagi banyak pembeli — tidak seperti
     * pendaftaran dan tiket acara, yang masing-masing milik satu orang.
     * Tagihan terbuka milik pembeli lain tidak boleh dipakai ulang: yang
     * membayarnya akan membuka kelas atas nama orang lain.
     */
    #[Test]
    public function pembeli_kedua_mendapat_tagihannya_sendiri(): void
    {
        $course = $this->purchasableCourse();
        $pertama = User::factory()->participant()->create();
        $kedua = User::factory()->participant()->create();

        $this->actingAs($pertama)->post(route('courses.purchase', $course));
        $this->actingAs($kedua)->post(route('courses.purchase', $course));

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(
            [$pertama->id, $kedua->id],
            Payment::query()->orderBy('id')->pluck('user_id')->all(),
        );
    }

    #[Test]
    public function tamu_dialihkan_ke_halaman_masuk_tanpa_tagihan(): void
    {
        $course = $this->purchasableCourse();

        $this->post(route('courses.purchase', $course))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function akun_bukan_peserta_tidak_dapat_membeli(): void
    {
        $course = $this->purchasableCourse();

        $this->actingAs(User::factory()->mentor()->create())
            ->post(route('courses.purchase', $course))
            ->assertSessionHasErrors('purchase');

        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function kelas_yang_tidak_dijual_tidak_dapat_dibeli(): void
    {
        $course = Course::factory()->create([
            'is_published' => true,
            'access_type' => CourseAccessType::EnrolledOnly,
            'price' => null,
        ]);

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('courses.purchase', $course))
            ->assertNotFound();
    }

    #[Test]
    public function kelas_belum_terbit_tidak_dapat_dibeli(): void
    {
        $course = $this->purchasableCourse();
        $course->update(['is_published' => false]);

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('courses.purchase', $course))
            ->assertNotFound();
    }

    /**
     * Membeli kelas yang sudah dimiliki tidak boleh menerbitkan tagihan
     * kedua.
     */
    #[Test]
    public function kelas_yang_sudah_dimiliki_tidak_ditagih_lagi(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        CourseEnrollment::create([
            'course_id' => $course->id,
            'user_id' => $user->id,
            'progress_percent' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('courses.purchase', $course))
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseCount('payments', 0);
    }

    /**
     * Halaman publiknya harus menawarkan tombol yang sesuai. Harga yang
     * dipajang bersama tombol "Daftar untuk Mengikuti" adalah cacat yang
     * melahirkan alur ini.
     */
    #[Test]
    public function halaman_publik_menandai_kelas_yang_dapat_dibeli(): void
    {
        $course = $this->purchasableCourse();

        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('course.isPurchasable', true)
                ->where('course.hasAccess', false),
            );
    }

    #[Test]
    public function halaman_publik_tidak_menawarkan_beli_untuk_kelas_batch(): void
    {
        $course = Course::factory()->create([
            'is_published' => true,
            'access_type' => CourseAccessType::EnrolledOnly,
        ]);

        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('course.isPurchasable', false));
    }

    #[Test]
    public function pembayaran_yang_gagal_tidak_membuka_akses(): void
    {
        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        Payment::factory()->forPayable($course)->create([
            'user_id' => $user->id,
            'status' => PaymentStatus::Expired,
        ]);

        $this->assertDatabaseCount('course_enrollments', 0);
    }

    /**
     * Pembeli kelas tidak pernah dikabari sama sekali.
     *
     * Pendaftaran batch dan tiket acara masing-masing punya suratnya
     * sendiri; pembelian kelas tidak. Pembelinya membayar, kelasnya
     * terbuka, dan satu-satunya petunjuk bahwa uangnya sampai adalah
     * halaman yang kadung ditutup setelah membayar.
     */
    #[Test]
    public function pembeli_menerima_email_konfirmasi(): void
    {
        Queue::fake();

        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();
        $payment = Payment::factory()->forPayable($course)->paid()->create(['user_id' => $user->id]);

        PaymentSucceeded::dispatch($payment);

        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->purpose === 'course.purchased',
        );
    }

    /**
     * Kabar WhatsApp-nya harus berbunyi tentang kelas, bukan pendaftaran.
     *
     * Teks lanjutannya dulu ditulis keras di dalam listener Billing
     * dengan nada pendaftaran batch, sehingga pembeli kelas online
     * disuruh melengkapi berkas persyaratan yang tidak pernah diminta
     * darinya lalu ditautkan ke halaman pendaftaran yang kosong.
     */
    #[Test]
    public function kabar_whatsapp_menyebut_kelas_bukan_berkas_pendaftaran(): void
    {
        Queue::fake();

        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create(['phone' => '628123456789']);
        $payment = Payment::factory()->forPayable($course)->paid()->create(['user_id' => $user->id]);

        PaymentSucceeded::dispatch($payment);

        Queue::assertPushed(SendWhatsApp::class, function (SendWhatsApp $job) use ($course): bool {
            return $job->purpose === 'payment.paid'
                && ! str_contains($job->text, 'berkas persyaratan')
                && str_contains($job->text, route('courses.show', $course));
        });
    }

    /**
     * Kelas harus sanggup menjelaskan dirinya di invoice.
     *
     * Tanpa itu IssueExternalInvoice berhenti diam-diam, dan pembelian
     * kelas menjadi satu-satunya jenis tagihan yang tidak pernah punya
     * invoice — persis yang terjadi di produksi.
     */
    #[Test]
    public function kelas_dapat_menjelaskan_dirinya_pada_invoice(): void
    {
        $course = $this->purchasableCourse(475_000);
        $user = User::factory()->participant()->create(['name' => 'Okta Yuliani']);

        $this->assertInstanceOf(
            Invoiceable::class,
            $course,
            'Kelas tidak Invoiceable — invoicenya tidak akan pernah terbit.',
        );

        $pelanggan = $course->invoiceCustomer($user);
        $baris = $course->invoiceLineItems();

        $this->assertSame('Okta Yuliani', $pelanggan['name']);
        $this->assertSame(475_000, $baris[0]['price']);
        $this->assertStringContainsString($course->title, $baris[0]['name']);
    }

    #[Test]
    public function penerbitan_invoice_dijadwalkan_saat_tagihan_terbit(): void
    {
        Queue::fake();

        $course = $this->purchasableCourse();
        $user = User::factory()->participant()->create();

        $this->actingAs($user)->post(route('courses.purchase', $course));

        Queue::assertPushed(IssueExternalInvoice::class);
    }
}
