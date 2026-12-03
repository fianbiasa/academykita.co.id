<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Enums;

enum EnrollmentStatus: string
{
    case Draft = 'draft';
    case PendingDocuments = 'pending_documents';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Verified = 'verified';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingDocuments => 'Menunggu Berkas',
            self::PendingPayment => 'Menunggu Pembayaran',
            self::Paid => 'Sudah Dibayar',
            self::Verified => 'Terverifikasi',
            self::Active => 'Sedang Berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Refunded => 'Dana Dikembalikan',
        };
    }

    /**
     * Status yang masih menempati kuota batch.
     *
     * Pendaftaran yang dibatalkan atau direfund melepaskan kursinya kembali.
     *
     * @return list<string>
     */
    public static function occupyingSeat(): array
    {
        return [
            self::PendingDocuments->value,
            self::PendingPayment->value,
            self::Paid->value,
            self::Verified->value,
            self::Active->value,
            self::Completed->value,
        ];
    }

    public function occupiesSeat(): bool
    {
        return in_array($this->value, self::occupyingSeat(), true);
    }

    /**
     * Sudah melewati gerbang verifikasi staf.
     *
     * "Selesai" ikut di sini: pendaftaran yang sudah ditutup tetap pernah
     * diverifikasi, dan sertifikatnya justru terbit pada tahap itu.
     */
    public function isVerified(): bool
    {
        return in_array($this, [self::Verified, self::Active, self::Completed], true);
    }

    /**
     * Belum ada satu rupiah pun yang masuk atas pendaftaran ini.
     *
     * Yang didaftar adalah sisi BELUM dibayar, bukan sisi sudah —
     * sengaja. Status baru yang kelak ditambahkan akan jatuh ke sisi
     * "sudah ada uangnya", sehingga bawaannya adalah yang aman:
     * pembatalannya harus lewat staf, bukan diserahkan kepada peserta.
     */
    public function isUnpaid(): bool
    {
        return in_array($this, [self::Draft, self::PendingDocuments, self::PendingPayment], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled, self::Refunded], true);
    }

    /**
     * Status berikutnya yang sah dari status ini.
     *
     * Mesin transisi ini mencegah lompatan tidak masuk akal, misalnya dari
     * "menunggu berkas" langsung ke "selesai" tanpa pernah dibayar.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingDocuments, self::Cancelled],
            self::PendingDocuments => [self::PendingPayment, self::Cancelled],
            self::PendingPayment => [self::Paid, self::Cancelled],
            self::Paid => [self::Verified, self::Refunded, self::Cancelled],
            self::Verified => [self::Active, self::Cancelled, self::Refunded],
            self::Active => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
