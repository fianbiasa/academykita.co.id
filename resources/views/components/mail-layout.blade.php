{{-- Tata letak email operasional KITA.

     Gaya ditulis inline: klien email seperti Outlook dan Gmail membuang
     sebagian besar CSS di <head>, sehingga kelas atau stylesheet eksternal
     tidak dapat diandalkan. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f4f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f4f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1D2764;padding:24px 28px;">
                            <span style="color:#ffffff;font-size:20px;font-weight:800;letter-spacing:-0.3px;">
                                KIT<span style="color:#8BBC2C;">A</span>
                            </span>
                            <div style="color:#c2cae6;font-size:12px;margin-top:4px;">
                                Kompetensi Indonesia Training Academy
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 16px;font-size:18px;line-height:1.4;color:#1D2764;">
                                {{ $heading }}
                            </h1>

                            {{ $slot }}

                            @isset($actionUrl)
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;">
                                    <tr>
                                        <td style="background-color:#8BBC2C;border-radius:999px;">
                                            <a href="{{ $actionUrl }}"
                                               style="display:inline-block;padding:12px 28px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">
                                                {{ $actionLabel ?? 'Buka Halaman' }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:8px 0 0;font-size:12px;color:#8a93ad;word-break:break-all;">
                                    Atau salin tautan ini: {{ $actionUrl }}
                                </p>
                            @endisset
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#f7f9fc;padding:20px 28px;border-top:1px solid #e6ebf4;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#6b7490;">
                                {{ $company['legalName'] ?? 'PT Kompetensi Indonesia Training Academy' }}<br>
                                {{ $company['address'] ?? '' }}
                            </p>
                            <p style="margin:12px 0 0;font-size:12px;color:#8a93ad;">
                                Email ini dikirim otomatis terkait pendaftaran Anda di KITA.
                                Butuh bantuan? Balas email ini atau hubungi
                                {{ $company['email'] ?? 'kindoacademy@gmail.com' }}.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
