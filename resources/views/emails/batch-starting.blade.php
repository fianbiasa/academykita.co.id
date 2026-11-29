<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
                :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Halo {{ $participantName }}, pelatihan yang Anda ikuti akan segera
        dimulai. Berikut rinciannya.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
           style="margin:16px 0;border:1px solid #e6ebf4;border-radius:12px;">
        @foreach ([
            'Skema' => $schemeName,
            'Batch' => $batchCode,
            'Mulai' => $startDate,
            'Selesai' => $endDate,
            'Lokasi' => $location,
        ] as $label => $value)
            <tr>
                <td style="padding:10px 16px;font-size:13px;color:#6b7490;border-bottom:1px solid #f0f3f8;">{{ $label }}</td>
                <td style="padding:10px 16px;font-size:13px;font-weight:600;color:#1D2764;border-bottom:1px solid #f0f3f8;text-align:right;">{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    <p style="margin:0;font-size:14px;line-height:1.7;color:#333a4d;">
        Harap hadir 30 menit sebelum sesi pertama dan membawa kartu identitas
        asli. Bila ada perubahan rencana, beri tahu tim KITA sedini mungkin.
    </p>
</x-mail-layout>
