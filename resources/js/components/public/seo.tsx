/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

import { Head, usePage } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';

export interface PageSeo {
    title: string;
    description: string | null;
    image: string | null;
    type: string;
    url: string;
    siteName: string;
    robots: string | null;
    schema: Record<string, unknown>[];
}

/**
 * Menjaga tag <head> selama navigasi SPA.
 *
 * Isinya datang dari server lewat prop `seo`, dan tag yang sama sudah
 * dirender template Blade pada muatan pertama — itu versi yang dilihat
 * crawler yang tidak menjalankan JavaScript. Komponen ini tidak
 * menggandakannya: `head-key` di bawah dicocokkan dengan `data-inertia`
 * di Blade, sehingga Inertia mengganti tag yang ada alih-alih menambah.
 *
 * Dirender sekali di layout publik, bukan per halaman. Judul dan
 * deskripsi tiap halaman ditentukan controller-nya masing-masing.
 */
export function Seo() {
    const { seo } = usePage<{ seo?: PageSeo }>().props;
    const { locale } = useTranslation();

    if (!seo) {
        return null;
    }

    const card = seo.image ? 'summary_large_image' : 'summary';

    return (
        <Head>
            <title>{seo.title}</title>

            {seo.description && (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            )}

            {seo.robots && (
                <meta head-key="robots" name="robots" content={seo.robots} />
            )}

            {seo.url && (
                <link head-key="canonical" rel="canonical" href={seo.url} />
            )}
            {seo.url && (
                <meta head-key="og:url" property="og:url" content={seo.url} />
            )}

            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={seo.siteName}
            />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta
                head-key="og:locale"
                property="og:locale"
                content={locale.tag.replace('-', '_')}
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={seo.title}
            />
            <meta head-key="twitter:card" name="twitter:card" content={card} />

            {seo.description && (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={seo.description}
                />
            )}
            {seo.description && (
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={seo.description}
                />
            )}

            {seo.image && (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.image}
                />
            )}
            {seo.image && (
                <meta
                    head-key="twitter:image"
                    name="twitter:image"
                    content={seo.image}
                />
            )}

            {seo.schema.map((schema, index) => (
                <script
                    key={index}
                    head-key={`schema:${index}`}
                    type="application/ld+json"
                    /*
                     * Setiap "<" diloloskan, menyamai JSON_HEX_TAG yang
                     * dipakai sisi Blade. Nilainya memang berasal dari
                     * server, tetapi sebagiannya diketik staf — judul
                     * kelas, pertanyaan FAQ — dan satu "</script>" di sana
                     * menutup blok ini lebih awal, lalu sisanya dieksekusi
                     * peramban sebagai skrip.
                     */
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify(schema).replace(/</g, '\\u003C'),
                    }}
                />
            ))}
        </Head>
    );
}
