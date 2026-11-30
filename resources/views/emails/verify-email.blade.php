{{-- Verifikasi alamat email setelah pendaftaran.

     Dikirim lewat kirim.id seperti seluruh email operasional lainnya, bukan
     lewat notifikasi bawaan Laravel. Notifikasi bawaan memakai mailer di
     config/mail.php, yang di produksi bernilai `log` — suratnya hanya
     ditulis ke berkas log dan tidak pernah sampai ke siapa pun. --}}
<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
               :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Halo {{ $name }}, terima kasih sudah mendaftar di {{ $company['legalName'] }}.
    </p>

    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Satu langkah lagi: tekan tombol di bawah untuk memastikan alamat email ini
        benar milik Anda. Setelah itu Anda dapat mendaftar pelatihan dan mengunggah
        berkas persyaratan.
    </p>

    <p style="margin:0 0 14px;font-size:13px;line-height:1.7;color:#6b7490;">
        Tautannya berlaku {{ $expiresInMinutes }} menit. Bila sudah lewat, Anda bisa
        meminta tautan baru dari halaman verifikasi.
    </p>

    <p style="margin:0;font-size:13px;line-height:1.7;color:#6b7490;">
        Bila Anda tidak merasa mendaftar, abaikan saja email ini — tidak ada akun
        yang aktif tanpa verifikasi ini.
    </p>
</x-mail-layout>
