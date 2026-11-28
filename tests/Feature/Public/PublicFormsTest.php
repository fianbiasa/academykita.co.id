<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Corporate\Enums\InquiryStatus;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, TrainingCatalogSeeder::class]);
        RateLimiter::clear('');
    }

    #[Test]
    public function pesan_kontak_tersimpan(): void
    {
        $this->post('/kontak', [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'phone' => '+628123456789',
            'subject' => 'Tanya jadwal Ahli K3 Umum',
            'message' => 'Kapan batch berikutnya dibuka untuk Ahli K3 Umum?',
        ])->assertSessionHasNoErrors();

        $message = ContactMessage::sole();

        $this->assertSame('Budi Santoso', $message->name);
        $this->assertSame('new', $message->status->value);
    }

    #[Test]
    public function pesan_kontak_menolak_isian_tidak_lengkap(): void
    {
        $this->post('/kontak', ['name' => '', 'email' => 'bukan-email', 'message' => 'pendek'])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    #[Test]
    public function pesan_validasi_memakai_bahasa_indonesia(): void
    {
        $this->post('/kontak', [])->assertSessionHasErrors([
            'name' => 'Kolom nama wajib diisi.',
            'email' => 'Kolom email wajib diisi.',
            'message' => 'Kolom pesan wajib diisi.',
        ]);
    }

    #[Test]
    public function permintaan_korporat_tersimpan(): void
    {
        $scheme = TrainingScheme::where('code', 'AK3U')->sole();

        $this->post('/pelatihan-perusahaan', [
            'company_name' => 'PT Konstruksi Jaya',
            'contact_name' => 'Siti Rahayu',
            'contact_email' => 'siti@konstruksijaya.test',
            'contact_phone' => '+628123456789',
            'contact_position' => 'HSE Manager',
            'training_scheme_id' => $scheme->id,
            'participant_count' => 25,
            'delivery_mode' => 'offline',
        ])->assertSessionHasNoErrors();

        $inquiry = CorporateInquiry::sole();

        $this->assertSame('PT Konstruksi Jaya', $inquiry->company_name);
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertSame(25, $inquiry->participant_count);
    }

    #[Test]
    public function permintaan_korporat_menolak_skema_yang_belum_terbit(): void
    {
        $hidden = TrainingScheme::factory()->unpublished()->create();

        $this->post('/pelatihan-perusahaan', [
            'company_name' => 'PT Uji',
            'contact_name' => 'Nama',
            'contact_email' => 'a@b.test',
            'contact_phone' => '+628123456789',
            'training_scheme_id' => $hidden->id,
        ])->assertSessionHasErrors('training_scheme_id');

        $this->assertSame(0, CorporateInquiry::count());
    }

    #[Test]
    public function permintaan_korporat_menolak_tanggal_yang_sudah_lewat(): void
    {
        $this->post('/pelatihan-perusahaan', [
            'company_name' => 'PT Uji',
            'contact_name' => 'Nama',
            'contact_email' => 'a@b.test',
            'contact_phone' => '+628123456789',
            'preferred_start_date' => now()->subWeek()->toDateString(),
        ])->assertSessionHasErrors('preferred_start_date');
    }

    #[Test]
    public function form_kontak_dibatasi_enam_kirim_per_menit(): void
    {
        $payload = [
            'name' => 'Spammer',
            'email' => 'spam@contoh.test',
            'message' => 'Pesan berulang untuk menguji pembatasan.',
        ];

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/kontak', $payload)->assertSessionHasNoErrors();
        }

        $this->post('/kontak', $payload)->assertStatus(429);

        $this->assertSame(6, ContactMessage::count());
    }

    #[Test]
    public function form_korporat_dibatasi_enam_kirim_per_menit(): void
    {
        $payload = [
            'company_name' => 'PT Spam',
            'contact_name' => 'Nama',
            'contact_email' => 'spam@contoh.test',
            'contact_phone' => '+628123456789',
        ];

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/pelatihan-perusahaan', $payload)->assertSessionHasNoErrors();
        }

        $this->post('/pelatihan-perusahaan', $payload)->assertStatus(429);

        $this->assertSame(6, CorporateInquiry::count());
    }
}
