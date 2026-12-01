<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Modules\Shared\Models\User;
use App\Support\NomorWhatsApp;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            ...$this->kontakRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        /*
         * Nomor disimpan dalam bentuk baku 628…, bukan apa adanya dari
         * formulir. Satu orang yang mengetik `0812…` hari ini dan
         * `+62 812-…` bulan depan tidak boleh menjadi dua nomor berbeda
         * di mata pencarian staf.
         */
        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'phone' => NomorWhatsApp::baku($input['phone']),
        ]);

        /*
         * Kota dan alamat tinggal di profil peserta, bukan di akun:
         * keduanya dipakai menerbitkan sertifikat dan mengirim berkas,
         * dan hanya peserta yang memilikinya.
         */
        $user->participantProfile()->create([
            'city' => $input['city'],
            'address' => $input['address'],
        ]);

        return $user;
    }
}
