<x-mail-layout :subject="$subject" :heading="$heading" :company="$company"
                :actionUrl="$actionUrl" :actionLabel="$actionLabel">
    <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333a4d;">
        Halo {{ $name }}, ada kabar dari penyelenggara
        <strong>{{ $eventTitle }}</strong>.
    </p>

    {{--
        Isi pengumuman ditulis staf lewat kolom teks biasa dan dicetak apa
        adanya — bukan {!! !!} — sehingga tag HTML apa pun yang terbawa
        tampil sebagai teks, tidak dieksekusi klien email penerima.
    --}}
    <div style="margin:16px 0;padding:14px 16px;border:1px solid #e6ebf4;border-radius:12px;font-size:14px;line-height:1.7;color:#333a4d;white-space:pre-line;">{{ $body }}</div>
</x-mail-layout>
