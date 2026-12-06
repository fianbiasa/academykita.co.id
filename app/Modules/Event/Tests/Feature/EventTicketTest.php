<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Tests\Feature;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * E-tiket, presensi QR, dan konfirmasi setelah pembayaran.
 */
class EventTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman tiket dibatasi 20 permintaan per menit.
        Cache::flush();
    }

    // --- E-tiket ------------------------------------------------------------

    #[Test]
    public function a_guest_can_open_their_ticket_with_the_code_alone(): void
    {
        $registration = EventRegistration::factory()->create(['name' => 'Budi Santoso']);

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/events/ticket')
                ->where('ticket.name', 'Budi Santoso')
                ->where('ticket.isValid', true));
    }

    #[Test]
    public function an_unknown_ticket_code_is_not_found(): void
    {
        $this->get(route('events.ticket', ['ticket' => 'TIDAKADA12345678']))
            ->assertNotFound();
    }

    /**
     * Kode tiket adalah satu-satunya kunci e-tiket. Tanpa batas laju,
     * 16 karakter itu dapat diadu coba.
     */
    #[Test]
    public function the_ticket_page_is_rate_limited(): void
    {
        $registration = EventRegistration::factory()->create();
        $url = route('events.ticket', ['ticket' => $registration->ticket_code]);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->get($url)->assertOk();
        }

        $this->get($url)->assertStatus(429);
    }

    #[Test]
    public function the_qr_endpoint_returns_a_scannable_svg(): void
    {
        $registration = EventRegistration::factory()->create();

        $response = $this->get(route('events.ticket.qr', [
            'ticket' => $registration->ticket_code,
        ]))->assertOk();

        $response->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', (string) $response->getContent());
    }

    /**
     * Tiket yang dibatalkan tetap dapat dibuka — pemegangnya perlu tahu
     * alasannya — tetapi QR-nya tidak lagi ditampilkan.
     */
    #[Test]
    public function a_cancelled_ticket_is_shown_as_invalid(): void
    {
        $registration = EventRegistration::factory()->cancelled()->create();

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('ticket.isValid', false));
    }

    // --- Presensi -----------------------------------------------------------

    #[Test]
    public function a_mentor_manning_the_desk_can_check_a_participant_in(): void
    {
        $registration = EventRegistration::factory()->create();

        $this->actingAs(User::factory()->mentor()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk();

        $registration->refresh();

        $this->assertSame(EventRegistrationStatus::Attended, $registration->status);
        $this->assertNotNull($registration->checked_in_at);
    }

    #[Test]
    public function a_participant_cannot_check_themselves_in(): void
    {
        $registration = EventRegistration::factory()->create();

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertForbidden();

        $this->assertNull($registration->refresh()->checked_in_at);
    }

    #[Test]
    public function a_guest_cannot_reach_the_check_in_page(): void
    {
        $registration = EventRegistration::factory()->create();

        $this->get(route('events.checkin', ['ticket' => $registration->ticket_code]))
            ->assertRedirect(route('login'));
    }

    /**
     * Antrean di meja registrasi membuat satu tiket kerap dipindai dua
     * kali. Jam masuk yang bergeser menghapus satu-satunya catatan kapan
     * orang itu benar-benar datang.
     */
    #[Test]
    public function a_second_scan_does_not_overwrite_the_first_arrival_time(): void
    {
        $registration = EventRegistration::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]));

        $firstArrival = $registration->refresh()->checked_in_at;

        $this->travel(10)->minutes();

        $this->actingAs($staff)
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('justCheckedIn', false));

        $this->assertTrue($firstArrival->equalTo($registration->refresh()->checked_in_at));
    }

    /**
     * Seluruh waktu yang tampil adalah WIB, apa adanya.
     *
     * Aplikasi berjalan pada Asia/Jakarta (config/app.php), jadi jam yang
     * diketik staf dan jam yang lahir dari now() berada pada zona yang
     * sama. Pengujian ini memagari hal itu: dikembalikan ke UTC, kedua
     * angka di bawah melenceng tujuh jam sekaligus.
     */
    #[Test]
    public function every_time_shown_is_jakarta_time(): void
    {
        /*
         * Dipatok sebagai waktu absolut (akhiran Z), bukan '10:01' polos.
         * String tanpa zona ditafsirkan menurut zona aplikasi dan ikut
         * bergeser bersamanya, sehingga pengujian ini akan tetap lulus
         * walau zonanya dikembalikan ke UTC — tidak menjaga apa pun.
         * 03:01 UTC adalah 10:01 di Jakarta.
         */
        $this->travelTo('2026-12-21T03:01:00Z');

        $event = Event::factory()->create([
            'starts_at' => '2026-12-21 09:00:00',
            'ends_at' => '2026-12-21 15:00:00',
        ]);
        $registration = EventRegistration::factory()->create(['event_id' => $event->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('registration.checkedInLabel', '21 Desember 2026 · 10:01')
                ->where('event.startsAtLabel', 'Senin, 21 Desember 2026 · 09:00'));
    }

    /**
     * schema.org menuntut ISO 8601 beserta offset zona waktunya. Offset
     * yang salah membuat Google menampilkan jam acara yang keliru di
     * hasil pencarian.
     */
    #[Test]
    public function the_event_schema_carries_the_jakarta_offset(): void
    {
        $event = Event::factory()->create(['starts_at' => '2026-12-21 09:00:00']);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('seo.schema.0.startDate', '2026-12-21T09:00:00+07:00'));
    }

    /**
     * Search Console menandai setiap field anjuran yang hilang sebagai
     * cacat. Keempatnya — performer, image, description, dan validFrom —
     * pernah kosong sekaligus dan membuat seluruh halaman acara
     * terlaporkan bermasalah.
     */
    #[Test]
    public function the_event_schema_carries_every_field_google_asks_for(): void
    {
        $event = Event::factory()->create([
            'cover_path' => 'events/sampul.webp',
            'speakers' => [['name' => 'Dr. Siti Aminah', 'title' => 'Ahli K3 Umum', 'bio' => 'Dua puluh tahun di lapangan.']],
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('seo.schema.0.performer.0.@type', 'Person')
                ->where('seo.schema.0.performer.0.name', 'Dr. Siti Aminah')
                ->where('seo.schema.0.performer.0.jobTitle', 'Ahli K3 Umum')
                ->where('seo.schema.0.image', url(media_url('events/sampul.webp')))
                ->where('seo.schema.0.description', fn (string $value): bool => $value !== '')
                ->where('seo.schema.0.offers.validFrom', $event->created_at->toIso8601String()));
    }

    /**
     * Acara tanpa pembicara, tanpa sampul, dan tanpa uraian tetap harus
     * terbit lengkap: penyelenggaranya menjadi pengisi acara, gambar
     * bawaan situs menggantikan sampul, dan deskripsinya dirakit dari
     * jadwalnya sendiri.
     */
    #[Test]
    public function a_bare_event_still_fills_performer_and_description(): void
    {
        $event = Event::factory()->create([
            'description' => null,
            'meta_description' => null,
            'cover_path' => null,
            'speakers' => [],
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('seo.schema.0.performer.0.@type', 'Organization')
                ->where('seo.schema.0.description', fn (string $value): bool => str_contains($value, $event->title)));
    }

    /**
     * Acara lampau yang dimasukkan belakangan untuk keperluan arsip
     * punya waktu pembuatan SETELAH pendaftarannya ditutup. Dibiarkan,
     * penawarannya terbit dengan rentang terbalik.
     */
    #[Test]
    public function the_offer_never_starts_after_it_ends(): void
    {
        $event = Event::factory()->create([
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMonths(2)->addHours(4),
            'registration_closes_at' => now()->subMonths(2)->subDay(),
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('seo.schema.0.offers.validFrom', $event->registration_closes_at->toIso8601String()));
    }

    #[Test]
    public function a_cancelled_registration_cannot_be_checked_in(): void
    {
        $registration = EventRegistration::factory()->cancelled()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('error'));

        $this->assertNull($registration->refresh()->checked_in_at);
    }

    // --- Event berbayar ------------------------------------------------------

    #[Test]
    public function paying_for_a_ticket_confirms_the_registration(): void
    {
        $event = Event::factory()->paid()->create();
        $registration = EventRegistration::factory()->create(['event_id' => $event->id]);

        $payment = Payment::factory()->create([
            'payable_type' => $registration->getMorphClass(),
            'payable_id' => $registration->getKey(),
            'status' => PaymentStatus::Paid,
        ]);

        PaymentSucceeded::dispatch($payment);

        $this->assertSame(
            EventRegistrationStatus::Confirmed,
            $registration->refresh()->status,
        );
    }

    /**
     * Callback yang datang terlambat tidak boleh menurunkan kembali
     * pendaftar yang sudah tercatat hadir.
     */
    #[Test]
    public function a_late_payment_callback_does_not_demote_an_attendee(): void
    {
        $registration = EventRegistration::factory()->attended()->create();

        $payment = Payment::factory()->create([
            'payable_type' => $registration->getMorphClass(),
            'payable_id' => $registration->getKey(),
            'status' => PaymentStatus::Paid,
        ]);

        PaymentSucceeded::dispatch($payment);

        $this->assertSame(
            EventRegistrationStatus::Attended,
            $registration->refresh()->status,
        );
    }
}
