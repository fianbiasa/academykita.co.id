<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Contracts;

use App\Modules\Shared\Models\User;

/**
 * Objek yang dapat dibayar dan sanggup menjelaskan dirinya pada invoice.
 *
 * Billing tahu berapa yang harus dibayar, tetapi tidak tahu apa yang
 * dibeli — pendaftaran pelatihan, sewa ruang, atau hal lain. Daripada
 * Billing mengimpor modul Enrollment hanya demi menyusun baris invoice,
 * objeknya sendiri yang menjelaskan diri lewat kontrak ini.
 */
interface Invoiceable
{
    /**
     * Identitas pelanggan untuk invoice.
     *
     * Pembayarnya diserahkan dari luar karena tidak setiap payable
     * mengenalinya. Pendaftaran dan tiket acara menyimpan identitas
     * pesertanya sendiri — kelas online tidak: satu baris kelas dibeli
     * banyak orang, dan yang membedakan hanya tagihannya.
     *
     * @return array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}
     */
    public function invoiceCustomer(User $payer): array;

    /**
     * Rincian baris invoice. Harga dalam rupiah penuh, tanpa desimal.
     *
     * @return list<array{name: string, qty: float|int, price: int, unit?: ?string, description?: ?string}>
     */
    public function invoiceLineItems(): array;

    /**
     * Catatan tambahan yang dicetak pada invoice, bila ada.
     */
    public function invoiceNotes(): ?string;
}
