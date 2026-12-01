<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers\Participant;

use App\Concerns\ProfileValidationRules;
use App\Support\NomorWhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Melengkapi kontak bagi peserta yang akunnya dibuat sebelum ketiganya
 * diwajibkan.
 *
 * Satu halaman, tiga kolom, sekali isi. Setelah lengkap, middleware
 * EnsureContactComplete berhenti mengalihkan dan halaman ini tidak
 * pernah muncul lagi.
 */
class KontakController
{
    use ProfileValidationRules;

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $profile = $user?->participantProfile;

        return inertia('participant/kontak', [
            'kontak' => [
                'phone' => $user->phone ?? '',
                'city' => $profile->city ?? '',
                'address' => $profile->address ?? '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->kontakRules(), [], [
            'phone' => 'nomor WhatsApp',
            'city' => 'kota',
            'address' => 'alamat',
        ]);

        $user = $request->user();

        $user?->update(['phone' => NomorWhatsApp::baku($validated['phone'])]);

        /*
         * updateOrCreate, bukan update: peserta lama belum tentu punya
         * baris profil sama sekali, dan tanpa ini pengisiannya tersimpan
         * separuh — nomornya masuk, kota dan alamatnya hilang.
         */
        $user?->participantProfile()->updateOrCreate([], [
            'city' => $validated['city'],
            'address' => $validated['address'],
        ]);

        return to_route('peserta.dashboard')
            ->with('success', 'Data kontak Anda sudah lengkap. Terima kasih.');
    }
}
