<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Actions;

use App\Concerns\ProfileValidationRules;
use App\Modules\Platform\Rules\TurnstileValid;
use App\Modules\Shared\Models\User;
use App\Support\NomorWhatsApp;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat akun peserta dari formulir pendaftaran pelatihan.
 *
 * Tanpa kata sandi, dan itu disengaja. Peserta mendaftar sekali lalu masuk
 * beberapa kali setahun; sandi yang dibuat sambil lalu di tengah
 * pendaftaran hampir pasti terlupa sebelum dipakai. Yang tersisa hanyalah
 * dua kolom tambahan di formulir dan satu rahasia lagi yang bisa bocor.
 * Mereka masuk dengan kode WhatsApp ke nomor yang sudah terbukti.
 *
 * Terpisah dari CreateNewUser milik Fortify, bukan menumpang padanya:
 * membuat sandi menjadi opsional di sana berarti satu kolom yang lupa
 * dikirim diam-diam melahirkan akun tanpa sandi di halaman daftar biasa.
 * Aturan data dirinya tetap dipakai bersama lewat trait yang sama, jadi
 * syarat nomor, kota, dan alamat tidak pernah berbeda antar pintu masuk.
 */
class BuatAkunPeserta
{
    use ProfileValidationRules;

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input): User
    {
        $data = Validator::make($input, [
            ...$this->profileRules(),
            ...$this->kontakRules(),
            /*
             * Pendaftaran akun mengirim kode WhatsApp berbayar pada
             * setiap percobaan, jadi inilah titik yang paling mahal bila
             * dijalankan robot.
             */
            TurnstileValid::FIELD => [new TurnstileValid(request()->ip())],
        ], [], [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'nomor WhatsApp',
            'city' => 'kota',
            'address' => 'alamat',
        ])->validate();

        /*
         * Nomor disimpan dalam bentuk baku 628…, bukan apa adanya dari
         * formulir. Satu orang yang mengetik `0812…` hari ini dan
         * `+62 812-…` bulan depan tidak boleh menjadi dua nomor berbeda —
         * dan di sini nomornya bukan sekadar kontak, melainkan kunci
         * masuknya.
         */
        $peserta = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => NomorWhatsApp::baku($data['phone']),
        ]);

        $peserta->participantProfile()->create([
            'city' => $data['city'],
            'address' => $data['address'],
        ]);

        return $peserta;
    }
}
