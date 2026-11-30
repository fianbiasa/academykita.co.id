<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
                :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Sebuah tagihan baru saja dinyatakan lunas. Tidak ada tindakan yang
        wajib dilakukan — pesan ini hanya agar tim mengetahui uang masuk
        tanpa harus membuka halaman pembayaran lebih dulu.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
           style="margin:16px 0;border:1px solid #e6ebf4;border-radius:12px;">
        @foreach ($details as $label => $value)
            @if ($value)
                <tr>
                    <td style="padding:10px 16px;font-size:13px;color:#6b7490;border-bottom:1px solid #f0f3f8;">{{ $label }}</td>
                    <td style="padding:10px 16px;font-size:13px;font-weight:600;color:#1D2764;border-bottom:1px solid #f0f3f8;text-align:right;">{{ $value }}</td>
                </tr>
            @endif
        @endforeach
    </table>
</x-mail-layout>
