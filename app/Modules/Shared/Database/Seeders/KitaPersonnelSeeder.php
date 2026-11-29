<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Tujuh personil KITA sesuai Company Profile bagian "Personil".
 *
 * Alamat email memakai pola sementara {nama}@academykita.co.id dan harus
 * dikonfirmasi ke KITA sebelum dipakai di lingkungan nyata.
 */
class KitaPersonnelSeeder extends Seeder
{
    /**
     * Kata sandi awal untuk lingkungan pengembangan.
     * Wajib diganti saat pertama kali masuk di lingkungan nyata.
     */
    private const DEFAULT_PASSWORD = 'KataSandi#2026';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(
                'KitaPersonnelSeeder membuat akun berkata sandi seragam dan '
                .'tidak boleh dijalankan di produksi. Akun Owner pertama dibuat '
                .'lewat `php artisan tinker` — lihat DEPLOY.md bagian Pemasangan '
                .'pertama. Akun berikutnya dibuat dari panel admin.',
            );
        }

        foreach ($this->personnel() as $person) {
            User::updateOrCreate(
                ['email' => $person['email']],
                [
                    'name' => $person['name'],
                    'role' => $person['role'],
                    'job_title' => $person['job_title'],
                    'password' => Hash::make(self::DEFAULT_PASSWORD),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return list<array{name: string, email: string, role: UserRole, job_title: string}>
     */
    private function personnel(): array
    {
        return [
            [
                'name' => 'Muhammad Rizki Rahmat Hidayat, S.T',
                'email' => 'rizki.hidayat@academykita.co.id',
                'role' => UserRole::Owner,
                'job_title' => 'Ketua / Executive Director',
            ],
            [
                'name' => 'Rizki Maulana Barokah, S.Si',
                'email' => 'maulana@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Kepala Bidang Teknis Pelatihan',
            ],
            [
                'name' => 'Ade Nur Rohmad, S.Psi',
                'email' => 'nur@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Kepala Bidang Helpdesk & Layanan Informasi',
            ],
            [
                'name' => 'Ade Surya Anggara Putra',
                'email' => 'surya@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Kepala Bidang Teknis Perhubungan',
            ],
            [
                'name' => 'Elafara Safitri Widodo, S.I.Kom',
                'email' => 'elafara@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Personalia / Human Resources Development',
            ],
            [
                'name' => 'Reza Apriyanti, S.Tr.T',
                'email' => 'reza@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Bidang Manajemen Mutu',
            ],
            [
                'name' => 'Ria Ari Fiyanti',
                'email' => 'ria@academykita.co.id',
                'role' => UserRole::Staff,
                'job_title' => 'Administrasi',
            ],
        ];
    }
}
