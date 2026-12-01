<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Duitku;

use App\Modules\Billing\Exceptions\DuitkuRequestFailed;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Support\Facades\Log;

/**
 * Kanal pembayaran Duitku yang boleh ditawarkan kepada peserta.
 *
 * Duitku mengaktifkan lusinan kanal di satu akun merchant — kartu kredit,
 * paylater, belasan virtual account bank yang tidak dipakai siapa pun di
 * sini. Menyodorkan semuanya membuat peserta memilih di antara pilihan
 * yang tidak dimengertinya, dan sebagian di antaranya berbiaya lebih
 * mahal bagi lembaga.
 *
 * Yang ditawarkan ditentukan pengaturan admin. Selama pengaturannya
 * kosong, perilakunya tetap seperti sebelumnya: peserta diarahkan ke
 * halaman Duitku dan memilih di sana.
 */
class KanalDuitku
{
    public const SETTING = 'integration.duitku.channels';

    public function __construct(
        private readonly DuitkuClient $client,
        private readonly SettingStore $settings,
    ) {}

    /**
     * Kode kanal yang dipilih admin.
     *
     * @return list<string>
     */
    public function terpilih(): array
    {
        $nilai = $this->settings->get(self::SETTING);

        if (is_string($nilai)) {
            $nilai = json_decode($nilai, true);
        }

        if (! is_array($nilai)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (mixed $kode): string => is_string($kode) ? $kode : '', $nilai),
            fn (string $kode): bool => $kode !== '',
        ));
    }

    /**
     * Seluruh kanal yang aktif di akun merchant untuk nominal tertentu.
     *
     * @return array<string, array{label: string, logo: ?string, fee: int}>
     */
    public function tersedia(int $nominal): array
    {
        if (! $this->client->isConfigured()) {
            return [];
        }

        try {
            $jawaban = $this->client->paymentMethods($nominal);
        } catch (DuitkuRequestFailed $exception) {
            /*
             * Daftar kanal adalah pelengkap, bukan syarat membayar.
             * Kegagalannya tidak boleh menutup jalan: peserta tetap dapat
             * diarahkan ke halaman Duitku seperti sebelum fitur ini ada.
             */
            Log::warning('Gagal membaca daftar kanal Duitku.', [
                'status' => $exception->statusCode,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $kanal = [];

        foreach ($jawaban['paymentFee'] ?? [] as $baris) {
            if (! is_array($baris)) {
                continue;
            }

            $kode = $baris['paymentMethod'] ?? null;
            $nama = $baris['paymentName'] ?? null;

            if (! is_string($kode) || $kode === '' || ! is_string($nama)) {
                continue;
            }

            $logo = $baris['paymentImage'] ?? null;

            $kanal[$kode] = [
                'label' => $nama,
                /*
                 * Logonya dihosting Duitku. Tidak diunduh ke sini:
                 * kanalnya berubah sendiri dari waktu ke waktu, dan
                 * salinan yang usang justru menampilkan bank yang sudah
                 * tidak dilayani.
                 */
                'logo' => is_string($logo) && $logo !== '' ? $logo : null,
                // Biaya layanan per kanal — peserta berhak tahu sebelum
                // memilih, bukan setelah mendarat di halaman Duitku.
                'fee' => (int) ($baris['totalFee'] ?? 0),
            ];
        }

        return $kanal;
    }

    /**
     * Kanal yang benar-benar ditawarkan: yang dipilih admin DAN masih
     * aktif di Duitku untuk nominal ini.
     *
     * Irisan, bukan sekadar daftar admin. Kanal yang sudah dinonaktifkan
     * di Duitku — atau yang batas nominalnya tidak memuat tagihan ini —
     * akan gagal saat dipakai, dan peserta baru mengetahuinya setelah
     * terlanjur memilih.
     *
     * @return array<string, array{label: string, logo: ?string, fee: int}>
     */
    public function ditawarkan(int $nominal): array
    {
        $terpilih = $this->terpilih();

        if ($terpilih === []) {
            return [];
        }

        return array_intersect_key($this->tersedia($nominal), array_flip($terpilih));
    }
}
