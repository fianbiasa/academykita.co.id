<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Tests\Feature;

use App\Modules\Event\Actions\RegisterForEvent;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Exceptions\EventRegistrationRejected;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pendaftaran event: kuota, email ganda, dan tamu tanpa akun.
 */
class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Route pendaftaran dibatasi 10 kiriman per menit; beberapa
        // pengujian di bawah mengirim lebih dari itu secara berurutan.
        Cache::flush();
    }

    /**
     * @return array{name: string, email: string, phone: string, company_name: string, job_title: string}
     */
    private function payload(string $email = 'budi@contoh.test'): array
    {
        return [
            'name' => 'Budi Santoso',
            'email' => $email,
            'phone' => '08123456789',
            'company_name' => 'PT Contoh Sejahtera',
            'job_title' => 'Safety Officer',
        ];
    }

    // --- Kuota --------------------------------------------------------------

    /**
     * Inti F5: kuota tidak boleh kelebihan.
     */
    #[Test]
    public function it_refuses_registration_once_the_quota_is_full(): void
    {
        $event = Event::factory()->free()->withQuota(2)->create();
        $action = app(RegisterForEvent::class);

        $action->handle($event, $this->payload('satu@contoh.test'));
        $action->handle($event, $this->payload('dua@contoh.test'));

        $this->expectException(EventRegistrationRejected::class);
        $action->handle($event, $this->payload('tiga@contoh.test'));
    }

    #[Test]
    public function a_cancelled_registration_releases_its_seat(): void
    {
        $event = Event::factory()->free()->withQuota(1)->create();
        $action = app(RegisterForEvent::class);

        $first = $action->handle($event, $this->payload('satu@contoh.test'));
        $first->update(['status' => EventRegistrationStatus::Cancelled]);

        $second = $action->handle($event, $this->payload('dua@contoh.test'));

        $this->assertSame(EventRegistrationStatus::Registered, $second->status);
        $this->assertSame(2, EventRegistration::count());
    }

    /**
     * Kuota kosong berarti tanpa batas — bukan nol kursi.
     */
    #[Test]
    public function an_event_without_a_quota_never_fills_up(): void
    {
        $event = Event::factory()->free()->unlimited()->create();
        $action = app(RegisterForEvent::class);

        foreach (range(1, 5) as $index) {
            $action->handle($event, $this->payload("peserta{$index}@contoh.test"));
        }

        $this->assertSame(5, EventRegistration::count());
        $this->assertNull($event->fresh()->seatsLeft());
    }

    // --- Email ganda --------------------------------------------------------

    /**
     * Inti F5: satu email tidak boleh mendaftar dua kali.
     */
    #[Test]
    public function the_same_email_cannot_register_twice(): void
    {
        $event = Event::factory()->free()->create();

        $this->post(route('events.register', $event), $this->payload())
            ->assertRedirect();

        $this->post(route('events.register', $event), $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertSame(1, EventRegistration::count());
    }

    #[Test]
    public function the_duplicate_check_ignores_letter_case(): void
    {
        $event = Event::factory()->free()->create();
        $action = app(RegisterForEvent::class);

        $action->handle($event, $this->payload('Budi@Contoh.Test'));

        $this->expectException(EventRegistrationRejected::class);
        $action->handle($event, $this->payload('budi@contoh.test'));
    }

    /**
     * Orang yang berubah pikiran dua kali tetap boleh kembali. Barisnya
     * dipakai ulang — indeks unik (event_id, email) menolak baris kedua.
     */
    #[Test]
    public function a_cancelled_registrant_may_register_again_with_a_new_ticket(): void
    {
        $event = Event::factory()->free()->create();
        $action = app(RegisterForEvent::class);

        $first = $action->handle($event, $this->payload());
        $originalTicket = $first->ticket_code;

        $first->update(['status' => EventRegistrationStatus::Cancelled]);

        $second = $action->handle($event, $this->payload());

        $this->assertSame($first->getKey(), $second->getKey());
        $this->assertSame(EventRegistrationStatus::Registered, $second->status);
        $this->assertNotSame($originalTicket, $second->ticket_code);
        $this->assertSame(1, EventRegistration::count());
    }

    #[Test]
    public function the_same_email_may_register_for_a_different_event(): void
    {
        $action = app(RegisterForEvent::class);

        $action->handle(Event::factory()->free()->create(), $this->payload());
        $action->handle(Event::factory()->free()->create(), $this->payload());

        $this->assertSame(2, EventRegistration::count());
    }

    // --- Pendaftaran tertutup ------------------------------------------------

    #[Test]
    public function a_draft_event_is_not_visible_and_does_not_accept_registration(): void
    {
        $event = Event::factory()->draft()->create();

        $this->get(route('events.show', $event))->assertNotFound();

        $this->post(route('events.register', $event), $this->payload())
            ->assertNotFound();
    }

    #[Test]
    public function registration_closes_at_the_deadline(): void
    {
        $event = Event::factory()->free()->create([
            'registration_closes_at' => now()->subHour(),
        ]);

        $this->post(route('events.register', $event), $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertSame(0, EventRegistration::count());
    }

    /**
     * Acara yang sudah berlalu ditolak walau statusnya belum sempat diubah
     * staf. Tanpa ini, event lama yang terlupakan terus menerima pendaftar.
     */
    #[Test]
    public function a_past_event_refuses_registration_even_when_still_published(): void
    {
        $event = Event::factory()->free()->create([
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHours(4),
            'registration_closes_at' => null,
        ]);

        $this->expectException(EventRegistrationRejected::class);
        app(RegisterForEvent::class)->handle($event, $this->payload());
    }

    // --- Tamu dan akun ------------------------------------------------------

    #[Test]
    public function a_guest_without_an_account_may_register_for_a_free_event(): void
    {
        $event = Event::factory()->free()->create();

        $this->post(route('events.register', $event), $this->payload())
            ->assertRedirect();

        $registration = EventRegistration::firstOrFail();

        $this->assertNull($registration->user_id);
        $this->assertSame('budi@contoh.test', $registration->email);
    }

    #[Test]
    public function the_archive_shows_past_events_and_the_list_shows_upcoming_ones(): void
    {
        $upcoming = Event::factory()->create(['title' => 'Seminar Mendatang']);
        $past = Event::factory()->past()->create(['title' => 'Seminar Lampau']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.slug', $upcoming->slug));

        $this->get(route('events.index', ['arsip' => '1']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.slug', $past->slug));
    }

    /**
     * Tautan ruang daring hanya milik pendaftar; halaman acaranya terbuka
     * untuk siapa pun.
     */
    #[Test]
    public function the_online_meeting_url_never_reaches_the_public_page(): void
    {
        $event = Event::factory()->free()->online()->create();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee($event->online_url);
    }
}
