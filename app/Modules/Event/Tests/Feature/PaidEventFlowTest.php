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
use App\Modules\Event\Jobs\ReleaseUnpaidRegistrations;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Alur event berbayar: dari pendaftaran sampai tiket sah.
 *
 * Tiket acara berbayar adalah barang yang dijual. Seluruh berkas ini
 * menjaga satu hal: tiket itu baru sah setelah dibayar, dan begitu
 * dibayar pemegangnya benar-benar menerimanya.
 */
class PaidEventFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $email = 'budi@contoh.test'): array
    {
        return ['name' => 'Budi Santoso', 'email' => $email];
    }

    private function paidRegistration(?User $user = null): EventRegistration
    {
        $event = Event::factory()->paid()->create();

        return EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user?->getKey(),
        ]);
    }

    private function succeedPayment(EventRegistration $registration): void
    {
        $payment = Payment::factory()->create([
            'payable_type' => $registration->getMorphClass(),
            'payable_id' => $registration->getKey(),
            'status' => PaymentStatus::Paid,
        ]);

        $registration->update(['payment_id' => $payment->getKey()]);

        PaymentSucceeded::dispatch($payment);
    }

    // --- Tiket baru sah setelah lunas ---------------------------------------

    #[Test]
    public function an_unpaid_ticket_for_a_paid_event_is_not_valid(): void
    {
        $registration = $this->paidRegistration();

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('ticket.isValid', false));
    }

    /**
     * Tautan ruang daring adalah barang yang dijual pada webinar berbayar.
     */
    #[Test]
    public function an_unpaid_ticket_never_reveals_the_online_meeting_url(): void
    {
        $event = Event::factory()->paid()->online()->create();
        $registration = EventRegistration::factory()->create(['event_id' => $event->id]);

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertDontSee($event->online_url);
    }

    #[Test]
    public function an_unpaid_registrant_cannot_be_checked_in(): void
    {
        $registration = $this->paidRegistration();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('error'));

        $this->assertNull($registration->refresh()->checked_in_at);
    }

    #[Test]
    public function a_free_event_ticket_is_valid_straight_away(): void
    {
        $registration = EventRegistration::factory()->create([
            'event_id' => Event::factory()->free()->create()->id,
        ]);

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('ticket.isValid', true));
    }

    // --- E-tiket sampai ke pembayar ------------------------------------------

    /**
     * Tanpa ini, orang yang sudah membayar tidak punya cara apa pun membuka
     * tiketnya: tautannya hanya pernah ada di dalam email itu.
     */
    #[Test]
    public function paying_sends_the_ticket_email(): void
    {
        $registration = $this->paidRegistration();

        $this->succeedPayment($registration);

        $this->assertSame(
            EventRegistrationStatus::Confirmed,
            $registration->refresh()->status,
        );
        $this->assertDatabaseHas('email_messages', [
            'to' => $registration->email,
            'purpose' => 'event.ticket',
        ]);
    }

    #[Test]
    public function a_paid_ticket_becomes_valid(): void
    {
        $registration = $this->paidRegistration();
        $this->succeedPayment($registration);

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('ticket.isValid', true));
    }

    // --- Tamu tidak boleh terkunci -------------------------------------------

    /**
     * Pendaftaran event berbayar oleh tamu dulu tersimpan lebih dulu, lalu
     * dialihkan ke login tanpa tagihan apa pun. Begitu ia kembali dan
     * mendaftar ulang, pendaftaran lamanya menolak dengan "sudah terdaftar"
     * — tidak bisa bayar, tidak bisa ulang, dan kursinya hilang.
     */
    #[Test]
    public function a_guest_registering_for_a_paid_event_does_not_occupy_a_seat(): void
    {
        $event = Event::factory()->paid()->withQuota(1)->create();

        $this->post(route('events.register', $event), $this->payload())
            ->assertRedirect();

        $this->assertSame(0, EventRegistration::count());
        $this->assertSame(1, $event->fresh()->loadCount([
            'registrations as seats_taken' => fn ($q) => $q->occupyingSeat(),
        ])->seatsLeft());
    }

    #[Test]
    public function the_same_person_can_register_after_logging_in(): void
    {
        $event = Event::factory()->paid()->create();
        $user = User::factory()->participant()->create();

        $this->post(route('events.register', $event), $this->payload());

        $this->actingAs($user)
            ->post(route('events.register', $event), $this->payload())
            ->assertRedirect();

        $this->assertSame(1, EventRegistration::count());
        $this->assertNotNull(EventRegistration::firstOrFail()->payment_id);
    }

    /**
     * Staf dan mentor memang bukan peserta, tetapi mereka tidak boleh
     * menabrak layar 403 setelah kursinya terlanjur tersimpan.
     */
    #[Test]
    public function a_staff_account_is_told_why_instead_of_hitting_a_403(): void
    {
        $event = Event::factory()->paid()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('events.register', $event), $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertSame(0, EventRegistration::count());
    }

    // --- Kursi dilepas saat tagihan basi -------------------------------------

    /**
     * Tanpa pelepasan ini, lima puluh orang yang mengklik "Daftar & Bayar"
     * lalu tidak membayar membuat acaranya tampil penuh selamanya.
     */
    #[Test]
    public function an_expired_payment_releases_the_seat(): void
    {
        $registration = $this->paidRegistration();

        $payment = Payment::factory()->create([
            'payable_type' => $registration->getMorphClass(),
            'payable_id' => $registration->getKey(),
            'status' => PaymentStatus::Expired,
        ]);

        $registration->update(['payment_id' => $payment->getKey()]);

        (new ReleaseUnpaidRegistrations)->handle();

        $this->assertSame(
            EventRegistrationStatus::Cancelled,
            $registration->refresh()->status,
        );
    }

    #[Test]
    public function a_paid_registration_is_never_released(): void
    {
        $registration = $this->paidRegistration();
        $this->succeedPayment($registration);

        (new ReleaseUnpaidRegistrations)->handle();

        $this->assertSame(
            EventRegistrationStatus::Confirmed,
            $registration->refresh()->status,
        );
    }

    // --- Acara yang dibatalkan ------------------------------------------------

    /**
     * Membatalkan acara adalah jalur resmi KITA menghentikan sebuah acara —
     * penghapusannya sengaja dilarang. Pemegang tiket harus tahu.
     */
    #[Test]
    public function the_ticket_of_a_cancelled_event_is_not_valid(): void
    {
        $event = Event::factory()->free()->cancelled()->create();
        $registration = EventRegistration::factory()->create(['event_id' => $event->id]);

        $this->get(route('events.ticket', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('ticket.isValid', false));
    }

    #[Test]
    public function nobody_is_checked_in_to_a_cancelled_event(): void
    {
        $event = Event::factory()->free()->cancelled()->create();
        $registration = EventRegistration::factory()->create(['event_id' => $event->id]);

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('events.checkin.store', ['ticket' => $registration->ticket_code]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('error'));

        $this->assertNull($registration->refresh()->checked_in_at);
    }

    /**
     * Baris pendaftaran yang dibatalkan dipakai ulang berdasarkan
     * emailnya. Siapa pun yang mengetahui email seseorang dapat mendaftar
     * ulang sebagai tamu — pendaftarannya tidak boleh ikut tercatat atas
     * nama akun orang itu.
     */
    #[Test]
    public function a_reused_registration_row_does_not_keep_the_previous_owner(): void
    {
        $event = Event::factory()->free()->create();
        $owner = User::factory()->participant()->create(['email' => 'korban@contoh.test']);

        $this->actingAs($owner)
            ->post(route('events.register', $event), $this->payload('korban@contoh.test'));

        $registration = EventRegistration::firstOrFail();
        $this->assertSame($owner->getKey(), $registration->user_id);

        $registration->update(['status' => EventRegistrationStatus::Cancelled]);

        // actingAs bertahan untuk sisa pengujian; tanpa ini "tamu" di
        // bawah sebenarnya masih masuk sebagai pemilik akunnya sendiri.
        Auth::logout();

        $this->post(route('events.register', $event), [
            'name' => 'Orang Asing',
            'email' => 'korban@contoh.test',
        ])->assertRedirect();

        $this->assertNull($registration->refresh()->user_id);
    }
}
