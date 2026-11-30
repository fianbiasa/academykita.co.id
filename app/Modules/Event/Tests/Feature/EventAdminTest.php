<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Tests\Feature;

use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengelolaan acara oleh staf: CRUD, pendaftar, ekspor, pengumuman.
 */
class EventAdminTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Seminar Keselamatan Konstruksi',
            'slug' => 'seminar-keselamatan-konstruksi',
            'type' => 'seminar',
            'delivery_mode' => 'offline',
            'location_name' => 'TUK KITA Banguntapan',
            'starts_at' => now()->addMonth()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addMonth()->addHours(4)->format('Y-m-d\TH:i'),
            'quota' => 60,
            'price' => 0,
            'status' => 'published',
        ], $overrides);
    }

    // --- CRUD ---------------------------------------------------------------

    #[Test]
    public function staff_can_create_an_event(): void
    {
        $this->actingAs($this->staff())
            ->post(route('admin.events.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('events', [
            'slug' => 'seminar-keselamatan-konstruksi',
            'status' => 'published',
        ]);
    }

    #[Test]
    public function a_participant_cannot_reach_the_event_admin(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.events.index'))
            ->assertForbidden();
    }

    /**
     * Acara tatap muka tanpa nama lokasi tidak dapat dihadiri, dan acara
     * daring tanpa tautan tidak dapat diikuti.
     */
    #[Test]
    public function an_offline_event_requires_a_location_and_an_online_one_a_link(): void
    {
        $this->actingAs($this->staff())
            ->post(route('admin.events.store'), $this->payload(['location_name' => null]))
            ->assertSessionHasErrors('location_name');

        $this->actingAs($this->staff())
            ->post(route('admin.events.store'), $this->payload([
                'delivery_mode' => 'online',
                'location_name' => null,
                'online_url' => null,
            ]))
            ->assertSessionHasErrors('online_url');
    }

    #[Test]
    public function an_event_cannot_end_before_it_starts(): void
    {
        $this->actingAs($this->staff())
            ->post(route('admin.events.store'), $this->payload([
                'ends_at' => now()->addMonth()->subHour()->format('Y-m-d\TH:i'),
            ]))
            ->assertSessionHasErrors('ends_at');
    }

    /**
     * Acara yang sudah punya pendaftar tidak boleh dihapus: tiketnya sudah
     * beredar. Staf membatalkannya lewat status, bukan menghapusnya.
     */
    #[Test]
    public function an_event_with_registrants_cannot_be_deleted(): void
    {
        $event = Event::factory()->create();
        EventRegistration::factory()->create(['event_id' => $event->id]);

        $this->actingAs($this->staff())
            ->delete(route('admin.events.destroy', $event))
            ->assertForbidden();

        $this->assertNotSoftDeleted($event);
    }

    #[Test]
    public function an_event_without_registrants_can_be_archived(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->staff())
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect();

        $this->assertSoftDeleted($event);
    }

    // --- Pendaftar ----------------------------------------------------------

    #[Test]
    public function staff_can_cancel_a_registration_and_free_the_seat(): void
    {
        $registration = EventRegistration::factory()->create();

        $this->actingAs($this->staff())
            ->post(route('admin.events.registrants.cancel', $registration))
            ->assertRedirect();

        $this->assertSame(
            EventRegistrationStatus::Cancelled,
            $registration->refresh()->status,
        );
    }

    #[Test]
    public function an_attendee_cannot_be_cancelled_after_checking_in(): void
    {
        $registration = EventRegistration::factory()->attended()->create();

        $this->actingAs($this->staff())
            ->post(route('admin.events.registrants.cancel', $registration))
            ->assertSessionHasErrors('registration');

        $this->assertSame(
            EventRegistrationStatus::Attended,
            $registration->refresh()->status,
        );
    }

    #[Test]
    public function the_attendance_export_lists_active_registrants_only(): void
    {
        $event = Event::factory()->create();
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'name' => 'Hadir Terus',
        ]);
        EventRegistration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'name' => 'Sudah Batal',
        ]);

        $response = $this->actingAs($this->staff())
            ->get(route('admin.events.registrants.download', $event))
            ->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Hadir Terus', $csv);
        $this->assertStringNotContainsString('Sudah Batal', $csv);
    }

    // --- Pengumuman ----------------------------------------------------------

    #[Test]
    public function an_announcement_reaches_active_registrants_but_not_cancelled_ones(): void
    {
        $event = Event::factory()->create();

        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'email' => 'aktif@contoh.test',
        ]);
        EventRegistration::factory()->cancelled()->create([
            'event_id' => $event->id,
            'email' => 'batal@contoh.test',
        ]);

        $this->actingAs($this->staff())
            ->post(route('admin.events.announcement', $event), [
                'subject' => 'Perubahan ruangan seminar',
                'body' => 'Seminar dipindahkan ke Ruang Melati, lantai dua gedung utama.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('email_messages', ['to' => 'aktif@contoh.test']);
        $this->assertDatabaseMissing('email_messages', ['to' => 'batal@contoh.test']);
    }

    #[Test]
    public function an_announcement_requires_a_subject_and_a_body(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->staff())
            ->post(route('admin.events.announcement', $event), [
                'subject' => 'Hai',
                'body' => 'Singkat.',
            ])
            ->assertSessionHasErrors(['subject', 'body']);

        $this->assertSame(0, EmailMessage::count());
    }
}
