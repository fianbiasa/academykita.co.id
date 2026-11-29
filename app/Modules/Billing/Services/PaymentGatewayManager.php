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
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function __construct(private readonly Container $container) {}

    public function for(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::Manual => $this->container->make(ManualTransferGateway::class),
            PaymentProvider::Duitku => $this->duitku(),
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
     * Penyedia yang benar-benar dapat dipakai peserta saat ini.
     *
     * @return list<PaymentProvider>
     */
    public function available(): array
    {
        $providers = [PaymentProvider::Manual];

        if ($this->container->make(DuitkuClient::class)->isConfigured()) {
            $providers[] = PaymentProvider::Duitku;
        }

        return $providers;
    }
}
