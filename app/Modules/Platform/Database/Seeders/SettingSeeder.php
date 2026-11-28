<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Database\Seeders;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Data resmi lembaga, sumbernya Company Profile KITA.
 *
 * Nilai-nilai ini dipakai di footer, halaman Tentang Kami, invoice, dan
 * sertifikat. Disimpan sebagai pengaturan agar bisa diubah admin tanpa deploy.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->settings() as [$group, $key, $value, $type, $label]) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value, 'type' => $type, 'label' => $label],
            );
        }

        app(SettingStore::class)->flush();
    }

    /**
     * @return list<array{string, string, string, string, string}>
     */
    private function settings(): array
    {
        return [
            // Identitas lembaga
            ['company', 'company.name', 'Kompetensi Indonesia Training Academy', 'string', 'Nama kelembagaan'],
            ['company', 'company.short_name', 'KITA', 'string', 'Singkatan'],
            ['company', 'company.legal_name', 'PT Kompetensi Indonesia Training Academy', 'string', 'Nama badan hukum'],
            ['company', 'company.operational_status', 'Tempat Uji Pelatihan Sertifikasi & Pengembangan SDM Profesional', 'string', 'Status operasional'],
            ['company', 'company.tagline', 'Mencetak talenta unggul Indonesia lewat pelatihan berbasis praktik.', 'string', 'Tagline'],

            // Legalitas
            ['company', 'company.ahu_number', 'AHU-A112026.AH.01.30.TAHUN 2026', 'string', 'Pengesahan SK AHU'],
            ['company', 'company.nib', '14082600101990001', 'string', 'Nomor Induk Berusaha'],
            ['company', 'company.npwp', '1000 0000 1074 6132', 'string', 'NPWP perusahaan'],

            // Kontak
            ['contact', 'contact.address', 'Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Sorowajan, Banguntapan, Kec. Banguntapan, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55198', 'text', 'Alamat kantor & sarana uji'],
            ['contact', 'contact.city', 'Bantul', 'string', 'Kota'],
            ['contact', 'contact.province', 'Daerah Istimewa Yogyakarta', 'string', 'Provinsi'],
            ['contact', 'contact.postal_code', '55198', 'string', 'Kode pos'],
            ['contact', 'contact.email', 'kindoacademy@gmail.com', 'string', 'Email resmi'],
            ['contact', 'contact.phones', '[{"name":"Dayat","phone":"+628139449099"},{"name":"Nur","phone":"+6282330156376"},{"name":"Maulana","phone":"+6283100859409"}]', 'json', 'Kontak tim'],
            ['contact', 'contact.whatsapp', '+6282330156376', 'string', 'WhatsApp utama'],

            // Media sosial
            ['social', 'social.instagram', 'kitasafetyacademy', 'string', 'Instagram'],

            // Pembayaran
            ['payment', 'payment.bank_name', 'Bank Rakyat Indonesia (BRI)', 'string', 'Nama bank'],
            ['payment', 'payment.bank_account_number', '663201000013569', 'string', 'Nomor rekening'],
            ['payment', 'payment.bank_account_name', 'PT. Kompetensi Indonesia Training Academy', 'string', 'Atas nama'],

            // SEO
            ['seo', 'seo.title', 'KITA — Pelatihan & Uji Kompetensi K3 Bersertifikat', 'string', 'Judul situs'],
            ['seo', 'seo.description', 'Lembaga pelatihan dan Tempat Uji Kompetensi bidang K3. 17 skema sertifikasi, kurikulum 70% praktik, mentor praktisi berpengalaman.', 'text', 'Deskripsi situs'],
        ];
    }
}
