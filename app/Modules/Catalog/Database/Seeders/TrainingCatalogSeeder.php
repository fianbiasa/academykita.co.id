<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Tiga bidang unggulan dan 17 skema pelatihan & sertifikasi yang berjalan.
 *
 * Sumber: Company Profile KITA bagian "Program Dibuka" dan
 * "Bidang Pelatihan Unggulan KITA".
 *
 * Deskripsi panjang, silabus, dan harga belum tersedia dari KITA — kolomnya
 * sengaja dibiarkan kosong, bukan diisi karangan.
 *
 * ## JANGAN dijalankan ulang di produksi
 *
 * `updateOrCreate` di bawah MENIMPA nama, nama Inggris, slug, lembaga
 * sertifikasi, metode pelaksanaan, masa berlaku sertifikat, tanda
 * unggulan, urutan, dan status terbit — seluruhnya kolom yang diubah
 * Owner lewat halaman admin. Kolom yang tidak disebut di sana (ringkasan,
 * deskripsi, prasyarat, kurikulum, harga, sampul, brosur) tidak tersentuh.
 *
 * Hal itu terjadi pada 2 Desember 2026: deploy memanggil `db:seed` tanpa
 * kelas, ketujuh belas skema tertimpa pukul 14:01:47, dan penyuntingan
 * terakhir di halaman admin tercatat 46 menit sebelumnya. Tidak ada galat,
 * tidak ada jejak audit untuk skema, dan tidak ada cadangan — apa yang
 * hilang tidak akan pernah bisa dipastikan.
 *
 * Sejak itu deploy.sh memanggil Database\Seeders\IsiBawaanSeeder, yang
 * sengaja tidak memuat seeder ini.
 */
class TrainingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Lembaga sertifikasi kini baris basis data, bukan case enum.
         * Migrasinya sudah menanam keempat lembaga bawaan; di sini id-nya
         * dipetakan per slug agar seeder tidak menebak angka.
         */
        $bodies = CertificationBody::pluck('id', 'slug');

        foreach ($this->fields() as $order => $field) {
            $model = TrainingField::updateOrCreate(
                ['slug' => $field['slug']],
                [
                    'name' => $field['name'],
                    'name_en' => $field['name_en'],
                    'description' => $field['description'],
                    'icon' => $field['icon'],
                    'sort_order' => $order,
                    'is_published' => true,
                ],
            );

            foreach ($field['schemes'] as $index => $scheme) {
                TrainingScheme::updateOrCreate(
                    ['code' => $scheme['code']],
                    [
                        'training_field_id' => $model->id,
                        'name' => $scheme['name'],
                        'name_en' => $scheme['name_en'],
                        'slug' => Str::slug($scheme['name']),
                        'certification_body_id' => $bodies[$scheme['body']],
                        'delivery_modes' => [DeliveryMode::Offline->value, DeliveryMode::Hybrid->value],
                        'certificate_validity_months' => 36,
                        'is_featured' => $scheme['featured'] ?? false,
                        'is_published' => true,
                        'sort_order' => $index,
                    ],
                );
            }
        }
    }

    /**
     * @return list<array{name: string, name_en: string, slug: string, description: string, icon: string, schemes: list<array<string, mixed>>}>
     */
    private function fields(): array
    {
        return [
            [
                'name' => 'K3 Umum & Migas',
                'name_en' => 'General & Oil Gas OHS',
                'slug' => 'k3-umum-migas',
                'description' => 'Keselamatan dan kesehatan kerja umum serta sektor minyak dan gas, termasuk kompetensi spesialis bekerja di ketinggian, pemadaman kebakaran, dan pertolongan pertama.',
                'icon' => 'hard-hat',
                'schemes' => [
                    ['code' => 'AK3U', 'name' => 'Ahli K3 Umum', 'name_en' => 'General OHS Expert', 'body' => 'kemnaker', 'featured' => true],
                    ['code' => 'PK3U', 'name' => 'Petugas K3 Umum', 'name_en' => 'General OHS Officer', 'body' => 'bnsp'],
                    ['code' => 'OK3U', 'name' => 'Operator K3 Umum', 'name_en' => 'General OHS Operator', 'body' => 'bnsp'],
                    ['code' => 'OK3M', 'name' => 'Operator K3 Migas', 'name_en' => 'Oil & Gas OHS Operator', 'body' => 'migas', 'featured' => true],
                    ['code' => 'H2S', 'name' => 'Petugas H2S', 'name_en' => 'H2S Officer', 'body' => 'migas'],
                    ['code' => 'AGT', 'name' => 'Authorized Gas Tester', 'name_en' => 'Authorized Gas Tester', 'body' => 'migas'],
                    ['code' => 'TKBT', 'name' => 'Teknisi K3 Bekerja di Ketinggian', 'name_en' => 'Work-at-Height OHS Technician', 'body' => 'kemnaker', 'featured' => true],
                    ['code' => 'P3K', 'name' => 'Petugas First Aid (P3K)', 'name_en' => 'First Aid Officer', 'body' => 'kemnaker'],
                    ['code' => 'FIRE', 'name' => 'Petugas Fire Safety', 'name_en' => 'Fire Safety Officer', 'body' => 'kemnaker'],
                ],
            ],
            [
                'name' => 'K3 Kelistrikan & Pertambangan',
                'name_en' => 'Electrical & Mining OHS',
                'slug' => 'k3-kelistrikan-pertambangan',
                'description' => 'Kompetensi keselamatan kerja instalasi listrik dan sistem manajemen K3 di sektor pertambangan.',
                'icon' => 'zap',
                'schemes' => [
                    ['code' => 'TK3L', 'name' => 'Teknisi K3 Listrik', 'name_en' => 'Electrical OHS Technician', 'body' => 'kemnaker'],
                    ['code' => 'AK3L', 'name' => 'Ahli K3 Listrik', 'name_en' => 'Electrical OHS Expert', 'body' => 'kemnaker', 'featured' => true],
                    ['code' => 'SMK3T', 'name' => 'SMK3 Tambang', 'name_en' => 'Mining OHS Management System', 'body' => 'bnsp'],
                ],
            ],
            [
                'name' => 'Alat Berat, Lifting & Scaffolding',
                'name_en' => 'Heavy Equipment, Lifting & Scaffolding',
                'slug' => 'alat-berat-lifting-scaffolding',
                'description' => 'Kompetensi operator alat berat, pengikatan beban, serta pemasangan dan pengawasan perancah.',
                'icon' => 'construction',
                'schemes' => [
                    ['code' => 'OPEXC', 'name' => 'Operator Excavator', 'name_en' => 'Excavator Operator', 'body' => 'kemnaker', 'featured' => true],
                    ['code' => 'OPFRK', 'name' => 'Operator Forklift', 'name_en' => 'Forklift Operator', 'body' => 'kemnaker', 'featured' => true],
                    ['code' => 'RIGGER', 'name' => 'Juru Ikat Beban', 'name_en' => 'Rigger', 'body' => 'kemnaker'],
                    ['code' => 'OPSCAF', 'name' => 'Operator Scaffolding', 'name_en' => 'Scaffolding Operator', 'body' => 'kemnaker'],
                    ['code' => 'PWSCAF', 'name' => 'Pengawas Scaffolding', 'name_en' => 'Scaffolding Supervisor', 'body' => 'kemnaker'],
                ],
            ],
        ];
    }
}
