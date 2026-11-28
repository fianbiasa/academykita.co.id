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
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function __construct(private readonly Container $container) {}

    public function for(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::Manual => $this->container->make(ManualTransferGateway::class),
            // Driver Duitku dipasang pada fase berikutnya, setelah
            // dependensi duitkupg/duitku-php disetujui.
            PaymentProvider::Duitku => throw new InvalidArgumentException(
                'Pembayaran online belum tersedia. Gunakan transfer manual.',
            ),
        };
    }

    /**
     * Penyedia yang benar-benar dapat dipakai peserta saat ini.
     *
     * @return list<PaymentProvider>
     */
    public function available(): array
    {
        return [PaymentProvider::Manual];
    }
}
