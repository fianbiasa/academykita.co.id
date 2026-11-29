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
use App\Modules\Enrollment\Exceptions\AlreadyEnrolled;
use App\Modules\Enrollment\Exceptions\SeatUnavailable;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\ParticipantProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mendaftarkan peserta atas nama staf, satu per satu maupun sekaligus.
 *
 * Dipakai bersama oleh entri manual dan impor CSV supaya aturannya tidak
 * bercabang: satu baris CSV diperlakukan persis seperti satu entri manual.
 *
 * Setiap baris berdiri sendiri. Satu baris yang gagal — email ganda, kuota
 * penuh — tidak membatalkan baris lain, karena staf yang mengunggah daftar
 * berisi seratus nama tidak boleh kehilangan sembilan puluh sembilan
 * pendaftaran hanya gara-gara satu salah ketik.
 */
class EnrollParticipants
{
    public function __construct(private readonly EnrollmentCreator $enrollments) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, failures: list<array{line: int, email: string, reason: string}>}
     */
    public function handle(Batch $batch, array $rows): array
    {
        $created = 0;
        $failures = [];

        foreach ($rows as $index => $row) {
            // Baris 1 adalah judul kolom pada berkas CSV, sehingga data
            // pertama berada di baris 2.
            $line = $index + 2;
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));

            if ($email === '' || $name === '') {
                $failures[] = [
                    'line' => $line,
                    'email' => $email,
                    'reason' => 'Nama dan email wajib diisi.',
                ];

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failures[] = [
                    'line' => $line,
                    'email' => $email,
                    'reason' => 'Format email tidak sah.',
                ];

                continue;
            }

            try {
                $participant = $this->participantFor($email, $name, $row);

                $this->enrollments->create($batch, $participant, [
                    'source' => EnrollmentSource::Manual,
                    'company_id' => $row['company_id'] ?? null,
                    'price' => $row['price'] ?? null,
                    'discount_amount' => $row['discount_amount'] ?? 0,
                    'discount_note' => $row['discount_note'] ?? null,
                    'notes' => $row['notes'] ?? null,
                ]);

                $created++;
            } catch (AlreadyEnrolled|SeatUnavailable $exception) {
                $failures[] = [
                    'line' => $line,
                    'email' => $email,
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        return ['created' => $created, 'failures' => $failures];
    }

    /**
     * Mengambil akun peserta yang sudah ada, atau membuatkannya.
     *
     * Akun baru dibuat dengan kata sandi acak yang tidak diberitahukan ke
     * siapa pun: peserta menetapkannya sendiri lewat "Lupa kata sandi".
     * Emailnya ditandai terverifikasi karena staf yang mendaftarkan sudah
     * memastikan identitasnya secara langsung.
     *
     * @param  array<string, mixed>  $row
     */
    private function participantFor(string $email, string $name, array $row): User
    {
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $this->trimmed($row['phone'] ?? null),
                'password' => Hash::make(Str::random(40)),
                'role' => UserRole::Participant,
                'is_active' => true,
            ]);

            // email_verified_at sengaja TIDAK fillable agar verifikasi tidak
            // dapat dipalsukan lewat mass assignment, jadi ditandai lewat
            // API resminya. Staf yang mendaftarkan sudah memastikan
            // identitas pesertanya secara langsung.
            $user->markEmailAsVerified();
        }

        $companyName = $this->trimmed($row['company_name'] ?? null);

        if ($companyName !== null) {
            ParticipantProfile::updateOrCreate(
                ['user_id' => $user->getKey()],
                ['company_name' => $companyName],
            );
        }

        return $user;
    }

    private function trimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
