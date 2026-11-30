<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Actions;

use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Exceptions\EventRegistrationRejected;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterForEvent
{
    /**
     * Panjang kode tiket. Dua puluh karakter adalah batas kolomnya;
     * enam belas sudah jauh lebih dari cukup untuk tidak dapat ditebak,
     * dan masih muat dibacakan lewat telepon bila QR-nya gagal dipindai.
     */
    private const TICKET_LENGTH = 16;

    /**
     * Mendaftarkan satu kursi.
     *
     * Pemeriksaan kuota dan penyisipan barisnya berjalan dalam satu
     * transaksi dengan baris event terkunci. Tanpa penguncian, dua orang
     * yang menekan "Daftar" bersamaan sama-sama membaca "sisa 1 kursi"
     * dan keduanya masuk — kuota terlampaui tanpa ada yang tahu.
     *
     * @param  array{name: string, email: string, phone?: ?string, company_name?: ?string, job_title?: ?string}  $data
     */
    public function handle(Event $event, array $data, ?User $user = null): EventRegistration
    {
        return DB::transaction(function () use ($event, $data, $user): EventRegistration {
            $locked = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->acceptsRegistration()
                || $locked->ends_at->isPast()
                || $locked->registrationHasClosed()) {
                throw EventRegistrationRejected::becauseClosed($locked->title);
            }

            $email = mb_strtolower(trim($data['email']));
            $existing = $this->existingRegistration($locked, $email);

            if ($existing !== null && $existing->status->occupiesSeat()) {
                throw EventRegistrationRejected::becauseAlreadyRegistered($email);
            }

            $this->guardSeatAvailable($locked);

            $attributes = [
                /*
                 * TIDAK mewarisi user_id baris lama. Baris pendaftaran
                 * yang dibatalkan dipakai ulang berdasarkan emailnya, dan
                 * siapa pun yang mengetahui email itu dapat mendaftar
                 * ulang sebagai tamu — mewarisi pemiliknya akan
                 * mengaitkan pendaftaran orang asing ke akun korban.
                 */
                'user_id' => $user?->getKey(),
                'name' => trim($data['name']),
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'status' => EventRegistrationStatus::Registered,
            ];

            /*
             * Pendaftaran yang sudah dibatalkan dipakai ulang, bukan
             * disisipkan sebagai baris baru: indeks unik (event_id, email)
             * tidak membedakan status, sehingga baris kedua pasti ditolak.
             * Orang yang berubah pikiran dua kali tetap boleh kembali.
             *
             * Kode tiketnya sengaja diterbitkan ulang — tiket lama sudah
             * beredar dan pernah dinyatakan batal; membiarkannya hidup
             * kembali berarti dua lembar sah untuk satu kursi.
             */
            if ($existing !== null) {
                $existing->update($attributes + [
                    'ticket_code' => $this->nextTicketCode(),
                    'payment_id' => null,
                    'checked_in_at' => null,
                    'checked_in_by' => null,
                ]);

                return $existing->refresh();
            }

            try {
                return EventRegistration::create($attributes + [
                    'event_id' => $locked->getKey(),
                    'ticket_code' => $this->nextTicketCode(),
                ]);
            } catch (UniqueConstraintViolationException) {
                /*
                 * Indeks unik menolak kiriman kedua dari dua formulir yang
                 * berangkat bersamaan — keduanya lolos pemeriksaan di atas
                 * sebelum salah satunya sempat menyimpan. Diterjemahkan ke
                 * pesan yang sama agar pendaftar melihat kalimat yang masuk
                 * akal, bukan galat basis data.
                 */
                throw EventRegistrationRejected::becauseAlreadyRegistered($email);
            }
        });
    }

    private function existingRegistration(Event $locked, string $email): ?EventRegistration
    {
        return EventRegistration::where('event_id', $locked->getKey())
            ->where('email', $email)
            ->first();
    }

    private function guardSeatAvailable(Event $locked): void
    {
        if ($locked->quota === null) {
            return;
        }

        $taken = EventRegistration::where('event_id', $locked->getKey())
            ->occupyingSeat()
            ->count();

        if ($taken >= $locked->quota) {
            throw EventRegistrationRejected::becauseFull($locked->title);
        }
    }

    private function nextTicketCode(): string
    {
        do {
            $code = Str::upper(Str::random(self::TICKET_LENGTH));
        } while (EventRegistration::where('ticket_code', $code)->exists());

        return $code;
    }
}
