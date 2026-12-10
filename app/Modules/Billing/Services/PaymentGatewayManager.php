<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Services\Duitku\DuitkuClient;
use App\Modules\Billing\Services\Duitku\DuitkuGateway;
use App\Modules\Billing\Services\Qris\QrisClient;
use App\Modules\Billing\Services\Qris\QrisGateway;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function __construct(
        private readonly Container $container,
        private readonly SettingStore $settings,
    ) {}

    public function for(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::Manual => $this->container->make(ManualTransferGateway::class),
            PaymentProvider::Duitku => $this->duitku(),
            PaymentProvider::Qris => $this->qris(),
        };
    }

    /**
     * Duitku hanya dapat dipakai setelah kode merchant dan kunci API diisi
     * di halaman integrasi. Tanpa itu peserta harus diarahkan kembali ke
     * transfer manual, bukan dibiarkan menghadapi galat dari Duitku.
     */
    private function duitku(): PaymentGateway
    {
        $client = $this->container->make(DuitkuClient::class);

        if (! $client->isConfigured()) {
            throw new InvalidArgumentException(
                'Pembayaran online belum tersedia. Gunakan transfer manual.',
            );
        }

        return new DuitkuGateway($client);
    }

    /**
     * QRIS sama: tanpa kunci API tidak ada tagihan yang dapat diterbitkan.
     */
    private function qris(): PaymentGateway
    {
        $client = $this->container->make(QrisClient::class);

        if (! $client->isConfigured()) {
            throw new InvalidArgumentException(
                'Pembayaran QRIS belum tersedia. Gunakan transfer manual.',
            );
        }

        return $this->container->make(QrisGateway::class);
    }

    /**
     * Penyedia yang benar-benar dapat dipakai peserta saat ini.
     *
     * Dua syarat, dan keduanya harus terpenuhi: kredensialnya sudah diisi,
     * DAN saklarnya dinyalakan admin. Yang pertama mencegah peserta
     * menabrak galat dari penyedia yang belum disiapkan; yang kedua
     * memberi admin cara menutup satu jalur pembayaran — gateway yang
     * sedang bermasalah, promo yang berakhir — tanpa menghapus
     * kredensialnya dan tanpa deploy.
     *
     * @return list<PaymentProvider>
     */
    public function available(): array
    {
        $providers = [];

        foreach (PaymentProvider::cases() as $provider) {
            if ($this->isEnabled($provider) && $this->isConfigured($provider)) {
                $providers[] = $provider;
            }
        }

        /*
         * Tidak pernah kosong. Admin yang mematikan seluruh saklar — atau
         * menyalakan hanya penyedia yang kredensialnya belum diisi —
         * jika tidak akan membuat setiap pendaftaran berakhir pada
         * halaman tanpa satu pun cara membayar, tanpa petunjuk apa pun
         * tentang sebabnya. Transfer manual selalu dapat dilayani
         * sendiri oleh staf, jadi itulah jaring pengamannya.
         */
        return $providers === [] ? [PaymentProvider::Manual] : $providers;
    }

    /**
     * Apakah saklar penyedia ini dinyalakan admin.
     *
     * Bawaannya menyala: pengaturan yang belum pernah disimpan tidak
     * boleh mematikan pembayaran yang selama ini berjalan.
     */
    public function isEnabled(PaymentProvider $provider): bool
    {
        return (bool) $this->settings->get($provider->enabledSetting(), true);
    }

    /**
     * Apakah kredensial penyedia ini sudah terisi.
     *
     * Transfer manual tidak punya kredensial untuk diisi: nomor rekening
     * tujuannya adalah pengaturan biasa, dan tanpa itu pun tagihannya
     * tetap terbit.
     */
    public function isConfigured(PaymentProvider $provider): bool
    {
        return match ($provider) {
            PaymentProvider::Manual => true,
            PaymentProvider::Duitku => $this->container->make(DuitkuClient::class)->isConfigured(),
            PaymentProvider::Qris => $this->container->make(QrisClient::class)->isConfigured(),
        };
    }
}
