<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Actions;

use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Events\EnrollmentCreated;
use App\Modules\Enrollment\Exceptions\AlreadyEnrolled;
use App\Modules\Enrollment\Exceptions\SeatUnavailable;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;

class CreateEnrollment implements EnrollmentCreator
{
    /**
     * Mendaftarkan peserta ke sebuah batch.
     *
     * Seluruh pemeriksaan kuota dan penyisipan baris berjalan di dalam satu
     * transaksi dengan baris batch terkunci. Tanpa penguncian, dua pendaftar
     * yang menekan tombol bersamaan sama-sama membaca "sisa 1 kursi" dan
     * keduanya berhasil masuk — kuota terjual lebih dari kapasitas.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(Batch $batch, User $participant, array $attributes = []): Enrollment
    {
        return DB::transaction(function () use ($batch, $participant, $attributes): Enrollment {
            $locked = Batch::whereKey($batch->getKey())->lockForUpdate()->firstOrFail();

            $this->guardRegistrationOpen($locked, $attributes);
            $this->guardNotAlreadyEnrolled($locked, $participant);
            $this->guardSeatAvailable($locked, $attributes);

            $price = $this->resolvePrice($locked, $attributes);
            $discount = (float) ($attributes['discount_amount'] ?? 0);

            $enrollment = Enrollment::create([
                'registration_number' => $this->nextRegistrationNumber(),
                'batch_id' => $locked->getKey(),
                'user_id' => $participant->getKey(),
                'company_id' => $attributes['company_id'] ?? $locked->company_id,
                'source' => $attributes['source'] ?? EnrollmentSource::Public,
                /*
                 * Pendaftaran publik langsung menunggu pembayaran: berkas
                 * dikumpulkan setelah peserta membayar. Menuntut KTP,
                 * ijazah, dan pas foto sebelum ia sempat membayar adalah
                 * titik peserta paling banyak berhenti — apalagi dari
                 * ponsel. Pagarnya tidak hilang, hanya pindah: transisi
                 * Paid → Verified tetap menuntut seluruh berkas disetujui.
                 */
                'status' => $attributes['status'] ?? EnrollmentStatus::PendingDocuments,
                'price' => $price,
                'discount_amount' => $discount,
                'total_amount' => max(0, $price - $discount),
                'discount_note' => $attributes['discount_note'] ?? null,
                'notes' => $attributes['notes'] ?? null,
            ]);

            EnrollmentCreated::dispatch($enrollment);

            return $enrollment;
        });
    }

    /**
     * Staf boleh mendaftarkan peserta ke batch yang pendaftarannya sudah
     * ditutup — misalnya peserta susulan yang sudah disepakati.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function guardRegistrationOpen(Batch $locked, array $attributes): void
    {
        if (($attributes['source'] ?? null) === EnrollmentSource::Manual) {
            return;
        }

        if (! $locked->status->acceptsRegistration()) {
            throw SeatUnavailable::forClosedRegistration($locked->code);
        }

        if ($locked->registration_closes_at !== null && $locked->registration_closes_at->isPast()) {
            throw SeatUnavailable::forClosedRegistration($locked->code);
        }
    }

    private function guardNotAlreadyEnrolled(Batch $locked, User $participant): void
    {
        $exists = Enrollment::where('batch_id', $locked->getKey())
            ->where('user_id', $participant->getKey())
            ->exists();

        if ($exists) {
            throw AlreadyEnrolled::inBatch($locked->code);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function guardSeatAvailable(Batch $locked, array $attributes): void
    {
        // Staf dapat menambah peserta melebihi kuota bila memang diputuskan,
        // tetapi pendaftaran mandiri tidak pernah boleh menembusnya.
        if (($attributes['source'] ?? null) === EnrollmentSource::Manual) {
            return;
        }

        $taken = Enrollment::where('batch_id', $locked->getKey())
            ->occupyingSeat()
            ->count();

        if ($taken >= $locked->quota) {
            throw SeatUnavailable::forFullBatch($locked->code);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolvePrice(Batch $locked, array $attributes): float
    {
        if (isset($attributes['price'])) {
            return (float) $attributes['price'];
        }

        return (float) $locked->effectivePrice();
    }

    /**
     * Nomor urut per tahun: REG-2026-000123.
     *
     * Dipanggil di dalam transaksi dengan baris batch terkunci, sehingga
     * dua pendaftaran bersamaan pada batch yang sama tidak dapat memperoleh
     * nomor yang identik. Kolomnya juga unik sebagai jaring pengaman.
     */
    private function nextRegistrationNumber(): string
    {
        $year = now()->year;
        $prefix = "REG-{$year}-";

        $last = Enrollment::where('registration_number', 'like', $prefix.'%')
            ->orderByDesc('registration_number')
            ->value('registration_number');

        $sequence = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
