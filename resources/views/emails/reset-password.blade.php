{{-- Tautan penyetelan ulang kata sandi.

     Sama seperti verifikasi email: dikirim lewat kirim.id, bukan lewat
     notifikasi bawaan Laravel. --}}
<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
               :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Halo {{ $name }}, kami menerima permintaan penyetelan ulang kata sandi untuk
        akun dengan alamat email ini.
    </p>

    <p style="margin:0 0 14px;font-size:13px;line-height:1.7;color:#6b7490;">
        Tautannya berlaku {{ $expiresInMinutes }} menit dan hanya dapat dipakai sekali.
    </p>

    <p style="margin:0;font-size:13px;line-height:1.7;color:#6b7490;">
        Bila bukan Anda yang meminta, abaikan email ini. Kata sandi Anda tidak berubah
        selama tautan itu tidak ditekan.
    </p>
</x-mail-layout>
