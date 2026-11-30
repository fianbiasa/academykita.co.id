import { Languages } from 'lucide-react';
import { useTranslation } from '@/lib/i18n';

/**
 * Pengalih bahasa.
 *
 * Tautannya sengaja <a>, bukan <Link> Inertia. Bahasa ikut menentukan
 * atribut `lang` di elemen <html> dan locale pemformat tanggal serta
 * angka, dan keduanya hanya ditetapkan ulang ketika dokumennya sendiri
 * dimuat. Kunjungan Inertia akan mengganti teksnya tetapi meninggalkan
 * keduanya di bahasa sebelumnya.
 *
 * Warnanya diwarisi dari induknya dan bahasa aktif ditandai dengan tebal
 * serta garis bawah, bukan dengan warna tersendiri: komponen ini dipakai
 * di bilah navy maupun di menu ponsel yang berlatar putih, dan satu warna
 * tetap pasti gagal memenuhi kontras di salah satunya.
 */
export function LanguageSwitcher({ className }: { className?: string }) {
    const { t, locale } = useTranslation();

    if (locale.available.length < 2) {
        return null;
    }

    return (
        <div
            className={`flex items-center gap-1 text-xs ${className ?? ''}`}
            role="group"
            aria-label={t('nav.language')}
        >
            <Languages className="size-3.5 shrink-0" aria-hidden />

            {locale.available.map((option) =>
                option.value === locale.current ? (
                    /* Bahasa yang sedang aktif bukan tautan: menekannya
                       hanya akan memuat ulang halaman yang sama. */
                    <span
                        key={option.value}
                        aria-current="true"
                        className="rounded px-1.5 py-0.5 font-bold underline decoration-2 underline-offset-4"
                    >
                        {option.short}
                    </span>
                ) : (
                    <a
                        key={option.value}
                        href={option.url}
                        hrefLang={option.value}
                        lang={option.value}
                        title={option.label}
                        className="rounded px-1.5 py-0.5 opacity-70 transition-opacity hover:opacity-100"
                    >
                        {option.short}
                    </a>
                ),
            )}
        </div>
    );
}
