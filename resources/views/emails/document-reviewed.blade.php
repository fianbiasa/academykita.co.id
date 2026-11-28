<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
                :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Halo {{ $participantName }}, berkas <strong>{{ $documentType }}</strong>
        pada pendaftaran {{ $registrationNumber }} sudah ditinjau.
    </p>

    @if ($approved)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
               style="background-color:#eefbe6;border-radius:12px;">
            <tr>
                <td style="padding:14px 16px;font-size:14px;color:#3f6b14;">
                    Berkas <strong>disetujui</strong>. Tidak ada tindakan yang diperlukan.
                </td>
            </tr>
        </table>
    @else
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
               style="background-color:#fdecec;border-radius:12px;">
            <tr>
                <td style="padding:14px 16px;font-size:14px;line-height:1.7;color:#9b2c2c;">
                    Berkas <strong>ditolak</strong> dengan alasan:<br>
                    <em>{{ $reason }}</em>
                </td>
            </tr>
        </table>

        <p style="margin:16px 0 0;font-size:14px;line-height:1.7;color:#333a4d;">
            Silakan unggah ulang berkas yang sesuai melalui halaman pendaftaran Anda.
        </p>
    @endif
</x-mail-layout>
