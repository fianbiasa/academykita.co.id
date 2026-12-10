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
    /**
     * Pengaturan yang nilainya dienkripsi dan tidak pernah ikut cache.
     *
     * @var list<string>
     */
    private const SECRET_KEYS = [
        'integration.kirim.api_key',
        'integration.kirim.notif_webhook_secret',
        'integration.kirim.email_webhook_secret',
        'integration.duitku.api_key',
        'integration.qris.api_key',
        'integration.qris.webhook_secret',
        'integration.wasend.api_key',
        'integration.turnstile.secret_key',
    ];

    public function run(): void
    {
        foreach ($this->settings() as [$group, $key, $value, $type, $label]) {
            $isSecret = in_array($key, self::SECRET_KEYS, true);

            $existing = Setting::where('key', $key)->first();

            /*
             * Nilai yang SUDAH ADA tidak pernah ditimpa, rahasia maupun
             * bukan.
             *
             * Dulu hanya rahasia yang dilindungi, dan menjalankan ulang
             * seeder ini di produksi mengembalikan seluruh pengaturan
             * biasa ke bawaannya: kode merchant Duitku, email pengirim,
             * nama session WaSend, id webhook — semuanya menjadi kosong
             * sekaligus, dan pembayaran, email, serta WhatsApp mati
             * bersamaan tanpa satu pun pesan galat.
             *
             * Seeder ini memang dimaksudkan dijalankan ulang setiap
             * penambahan pengaturan baru. Tugasnya MENGISI yang belum
             * ada, bukan mengembalikan yang sudah diatur Owner.
             */
            if ($existing !== null) {
                // Keterangan kolomnya milik kode, bukan milik Owner:
                // label dan tipe boleh disegarkan, nilainya tidak.
                $existing->update([
                    'group' => $group,
                    'type' => $type,
                    'is_secret' => $isSecret,
                    'label' => $label,
                ]);

                continue;
            }

            Setting::create([
                'key' => $key,
                'group' => $group,
                'value' => $isSecret ? null : $value,
                'type' => $type,
                'is_secret' => $isSecret,
                'label' => $label,
            ]);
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
            /*
             * Dikosongkan, bukan ditebak. Ikon Facebook dan LinkedIn di
             * topbar selama ini berupa <span> mati — tidak mengarah ke
             * mana pun. Menebak nama akunnya berarti mengganti tautan
             * mati dengan tautan ke halaman yang tidak ada, dan itu
             * lebih buruk: yang pertama tidak menjanjikan apa pun.
             * Ikonnya hanya tampil bila kolom ini diisi.
             */
            ['social', 'social.facebook', '', 'string', 'Facebook (nama pengguna)'],
            ['social', 'social.linkedin', '', 'string', 'LinkedIn (nama pengguna)'],

            // Pembayaran
            // Program afiliasi
            ['affiliate', 'affiliate.commission_rate', '10', 'string', 'Tarif komisi bawaan (persen)'],
            ['affiliate', 'affiliate.hold_days', '14', 'string', 'Masa tahan komisi sebelum dapat dicairkan (hari)'],
            ['affiliate', 'affiliate.cookie_days', '30', 'string', 'Umur penanda rujukan di peramban (hari)'],
            ['affiliate', 'affiliate.minimum_payout', '500000', 'string', 'Minimum pengajuan pencairan (Rupiah)'],
            ['affiliate', 'affiliate.tax_rate', '0', 'string', 'Potongan PPh atas komisi (persen, 0 = tidak memotong)'],
            ['affiliate', 'affiliate.terms', '', 'text', 'Syarat program afiliasi yang dibaca afiliat'],

            ['payment', 'payment.bank_name', 'Bank Rakyat Indonesia (BRI)', 'string', 'Nama bank'],
            ['payment', 'payment.bank_account_number', '663201000013569', 'string', 'Nomor rekening'],
            ['payment', 'payment.bank_account_name', 'PT. Kompetensi Indonesia Training Academy', 'string', 'Atas nama'],

            // Integrasi kirim.id — kunci API diisi lewat halaman pengaturan.
            // Nilai awal kosong agar aplikasi memakai pengganti kosong.
            ['integration', 'integration.kirim.api_key', '', 'string', 'Kunci API kirim.id'],
            ['integration', 'integration.kirim.sending_domain_id', '', 'string', 'ID domain pengirim'],
            ['integration', 'integration.kirim.from_email', '', 'string', 'Email pengirim'],
            ['integration', 'integration.kirim.from_name', 'Kompetensi Indonesia Training Academy', 'string', 'Nama pengirim'],
            ['integration', 'integration.kirim.reply_to', 'kindoacademy@gmail.com', 'string', 'Email balasan'],
            ['integration', 'integration.kirim.notif_site', '', 'string', 'Kode situs notifikasi'],
            ['integration', 'integration.kirim.notif_webhook_secret', '', 'string', 'Secret webhook notifikasi'],
            ['integration', 'integration.kirim.email_webhook_secret', '', 'string', 'Secret webhook email'],
            ['integration', 'integration.kirim.email_webhook_id', '', 'string', 'ID webhook email di kirim.id'],
            ['integration', 'integration.kirim.invoice_enabled', '0', 'boolean', 'Terbitkan invoice di kirim.id'],
            ['integration', 'integration.kirim.tracking_key', '', 'string', 'Kode pelacakan konversi'],
            ['integration', 'integration.kirim.tracking_domain', '', 'string', 'Domain pelacakan konversi'],
            ['integration', 'integration.duitku.merchant_code', '', 'string', 'Kode merchant Duitku'],
            ['integration', 'integration.duitku.api_key', '', 'string', 'Kunci API Duitku'],
            ['integration', 'integration.wasend.api_key', '', 'string', 'Kunci API WaSend'],
            ['integration', 'integration.turnstile.enabled', '0', 'boolean', 'Aktifkan Cloudflare Turnstile'],
            ['integration', 'integration.turnstile.site_key', '', 'string', 'Site key Turnstile'],
            ['integration', 'integration.turnstile.secret_key', '', 'string', 'Secret key Turnstile'],
            ['integration', 'integration.wasend.session', '', 'string', 'Nama session WaSend'],
            ['integration', 'integration.wasend.enabled', '0', 'string', 'Notifikasi WhatsApp aktif'],
            ['integration', 'integration.duitku.sandbox', '1', 'boolean', 'Duitku mode sandbox'],
            ['integration', 'integration.duitku.channels', '[]', 'json', 'Metode pembayaran Duitku yang ditawarkan'],

            /*
             * QRIS Gateway — https://qris.academykita.co.id/docs.
             *
             * Alamat dasarnya ikut disimpan, bukan ditulis keras: gateway
             * ini dapat dipasang sendiri di tempat lain, dan memindahkannya
             * tidak boleh menuntut deploy.
             */
            ['integration', 'integration.qris.base_url', 'https://qris.academykita.co.id/api/v1', 'string', 'Alamat API QRIS Gateway'],
            ['integration', 'integration.qris.api_key', '', 'string', 'Kunci API QRIS Gateway'],
            ['integration', 'integration.qris.webhook_secret', '', 'string', 'Webhook secret QRIS Gateway'],

            /*
             * Saklar tiap cara pembayaran. Bawaannya menyala, supaya
             * menjalankan seeder ini pada pemasangan yang sudah hidup
             * tidak mematikan pembayaran yang selama ini berjalan.
             */
            ['integration', 'integration.manual.enabled', '1', 'boolean', 'Tawarkan transfer manual'],
            ['integration', 'integration.duitku.enabled', '1', 'boolean', 'Tawarkan pembayaran Duitku'],
            ['integration', 'integration.qris.enabled', '1', 'boolean', 'Tawarkan pembayaran QRIS'],

            ['certificate', 'certificate.signed_place', 'Yogyakarta', 'string', 'Kota penerbitan sertifikat'],
            ['certificate', 'certificate.signatory_name', '', 'string', 'Nama penanda tangan sertifikat'],
            ['certificate', 'certificate.signatory_role', 'Direktur', 'string', 'Jabatan penanda tangan'],
            ['certificate', 'certificate.signatory_role_en', 'Executive Director', 'string', 'Jabatan penanda tangan (Inggris)'],

            // SEO
            ['seo', 'seo.title', 'KITA — Pelatihan & Uji Kompetensi K3 Bersertifikat', 'string', 'Judul situs'],
            ['seo', 'seo.description', 'Lembaga pelatihan dan Tempat Uji Kompetensi bidang K3. 17 skema sertifikasi, kurikulum 70% praktik, mentor praktisi berpengalaman.', 'text', 'Deskripsi situs'],
            /*
             * Gambar pratinjau tautan. Sementara memakai logo resmi —
             * rasionya 3:1, bukan 1,91:1 yang disarankan, jadi sebagian
             * platform akan memotongnya. Ganti dengan aset 1200×630 begitu
             * tersedia; tidak perlu menyentuh kode.
             */
            ['seo', 'seo.og_image', '/logo.png', 'string', 'Gambar pratinjau tautan (disarankan 1200×630)'],

            // Sertifikat. Format nomor resmi masih menunggu konfirmasi LSP
            // mitra; nilai awal di bawah ini jelas-jelas sementara.
            ['certificate', 'certificate.number_format', 'KITA/{KODE_SKEMA}/{TAHUN}/{URUT}', 'string', 'Format nomor sertifikat'],
            ['certificate', 'certificate.minimum_attendance', '80', 'number', 'Kehadiran minimum untuk sertifikat (%)'],
        ];
    }
}
