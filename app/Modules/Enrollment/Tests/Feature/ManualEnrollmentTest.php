<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pendaftaran peserta oleh staf, satuan maupun massal lewat CSV.
 */
class ManualEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function batch(array $attributes = []): Batch
    {
        return Batch::factory()->create(array_merge([
            'status' => BatchStatus::Open,
            'quota' => 20,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeeks(2)->toDateString(),
        ], $attributes));
    }

    private function csv(string $contents, string $name = 'peserta.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    // --- Otorisasi --------------------------------------------------------

    #[Test]
    public function staf_dapat_membuka_halaman_pendaftaran_manual(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.enrollments.manual.create'))
            ->assertOk();
    }

    #[Test]
    public function peserta_tidak_dapat_mendaftarkan_orang_lain(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Budi',
                'email' => 'budi@contoh.test',
            ])
            ->assertForbidden();

        $this->assertSame(0, Enrollment::count());
    }

    /**
     * URI statis harus menang atas parameter, kalau tidak '/pendaftaran/manual'
     * akan dicari sebagai nomor pendaftaran dan selalu 404.
     */
    #[Test]
    public function rute_manual_tidak_tertimpa_rute_detail_pendaftaran(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/admin/pendaftaran/manual')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/enrollments/manual'));
    }

    // --- Satu peserta -----------------------------------------------------

    #[Test]
    public function staf_mendaftarkan_peserta_dan_akunnya_dibuatkan(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Budi Santoso',
                'email' => 'budi@contoh.test',
                'phone' => '081234567890',
            ])
            ->assertRedirect();

        $participant = User::where('email', 'budi@contoh.test')->sole();

        $this->assertSame(UserRole::Participant, $participant->role);
        $this->assertNotNull($participant->email_verified_at);
        $this->assertSame(EnrollmentSource::Manual, Enrollment::sole()->source);
    }

    /**
     * Kata sandi acak tidak pernah diberitahukan; peserta menetapkannya
     * sendiri lewat "Lupa kata sandi".
     */
    #[Test]
    public function akun_baru_tidak_memakai_kata_sandi_yang_dapat_ditebak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Budi Santoso',
                'email' => 'budi@contoh.test',
            ]);

        $participant = User::where('email', 'budi@contoh.test')->sole();

        foreach (['password', 'budi@contoh.test', 'Budi Santoso', '12345678'] as $guess) {
            $this->assertFalse(
                password_verify($guess, $participant->password),
                "Kata sandi akun baru tidak boleh berupa \"{$guess}\".",
            );
        }
    }

    #[Test]
    public function akun_yang_sudah_ada_dipakai_ulang_bukan_digandakan(): void
    {
        $batch = $this->batch();
        $existing = User::factory()->participant()->create(['email' => 'budi@contoh.test']);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Budi Santoso',
                'email' => 'budi@contoh.test',
            ]);

        $this->assertSame(1, User::where('email', 'budi@contoh.test')->count());
        $this->assertSame($existing->id, Enrollment::sole()->user_id);
    }

    #[Test]
    public function peserta_yang_sudah_terdaftar_di_batch_itu_ditolak(): void
    {
        $batch = $this->batch();
        $staff = User::factory()->staff()->create();

        $payload = [
            'batch_id' => $batch->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
        ];

        $this->actingAs($staff)->post(route('admin.enrollments.manual.store'), $payload);
        $this->actingAs($staff)->post(route('admin.enrollments.manual.store'), $payload)
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Enrollment::count());
    }

    /**
     * Peserta susulan yang sudah disepakati tetap harus bisa dimasukkan.
     */
    #[Test]
    public function staf_dapat_mendaftarkan_melebihi_kuota_dan_setelah_pendaftaran_ditutup(): void
    {
        $batch = $this->batch([
            'quota' => 1,
            'registration_closes_at' => now()->subDay(),
        ]);

        Enrollment::factory()->for($batch)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Peserta Susulan',
                'email' => 'susulan@contoh.test',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Enrollment::count());
    }

    #[Test]
    public function potongan_harga_diterapkan_pada_tagihan(): void
    {
        $batch = $this->batch(['price' => 5_000_000]);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->id,
                'name' => 'Budi',
                'email' => 'budi@contoh.test',
                'price' => 5_000_000,
                'discount_amount' => 500_000,
                'discount_note' => 'Harga korporat',
            ]);

        $this->assertSame('4500000.00', Enrollment::sole()->total_amount);
    }

    // --- Impor CSV --------------------------------------------------------

    #[Test]
    public function impor_csv_mendaftarkan_seluruh_baris(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv(
                    "nama,email,telepon\n".
                    "Budi Santoso,budi@contoh.test,0811\n".
                    "Siti Aminah,siti@contoh.test,0812\n",
                ),
            ])
            ->assertRedirect();

        $this->assertSame(2, Enrollment::count());
        $this->assertSame(2, User::where('role', UserRole::Participant)->count());
    }

    /**
     * Excel versi Indonesia menyimpan CSV dengan pemisah titik koma.
     */
    #[Test]
    public function impor_menerima_pemisah_titik_koma(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv("nama;email\nBudi;budi@contoh.test\n"),
            ]);

        $this->assertSame(1, Enrollment::count());
    }

    /**
     * Excel juga menambahkan BOM, yang membuat judul kolom pertama tidak
     * pernah cocok dan seluruh berkas terbaca kosong.
     */
    #[Test]
    public function impor_menerima_berkas_ber_bom(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv("\xEF\xBB\xBFnama,email\nBudi,budi@contoh.test\n"),
            ]);

        $this->assertSame(1, Enrollment::count());
    }

    /**
     * Staf yang mengunggah seratus nama tidak boleh kehilangan sembilan
     * puluh sembilan pendaftaran gara-gara satu salah ketik.
     */
    #[Test]
    public function baris_yang_gagal_tidak_membatalkan_baris_lain(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv(
                    "nama,email\n".
                    "Budi,budi@contoh.test\n".
                    "Email Rusak,bukan-email\n".
                    "Siti,siti@contoh.test\n",
                ),
            ])
            ->assertSessionHas('importFailures');

        $this->assertSame(2, Enrollment::count());
    }

    #[Test]
    public function baris_gagal_dilaporkan_beserta_nomor_barisnya(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv("nama,email\nBudi,budi@contoh.test\nRusak,bukan-email\n"),
            ]);

        $failures = session('importFailures');

        $this->assertCount(1, $failures);
        // Baris 1 adalah judul kolom, jadi data kedua ada di baris 3.
        $this->assertSame(3, $failures[0]['line']);
    }

    #[Test]
    public function berkas_tanpa_kolom_wajib_ditolak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv("judul,lain\nsatu,dua\n"),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Enrollment::count());
    }

    #[Test]
    public function berkas_kosong_ditolak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv(''),
            ])
            ->assertSessionHasErrors('file');
    }

    #[Test]
    public function baris_kosong_di_akhir_berkas_diabaikan(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'file' => $this->csv("nama,email\nBudi,budi@contoh.test\n\n\n"),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Enrollment::count());
        $this->assertSame([], session('importFailures'));
    }

    #[Test]
    public function perusahaan_yang_dipilih_berlaku_untuk_seluruh_baris(): void
    {
        $batch = $this->batch();
        $company = Company::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.enrollments.manual.import'), [
                'batch_id' => $batch->id,
                'company_id' => $company->id,
                'file' => $this->csv("nama,email\nBudi,budi@contoh.test\nSiti,siti@contoh.test\n"),
            ]);

        $this->assertSame(2, Enrollment::where('company_id', $company->id)->count());
    }
}
