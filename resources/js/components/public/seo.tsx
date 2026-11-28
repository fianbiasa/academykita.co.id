import { Head, usePage } from '@inertiajs/react';
import type { CompanyInfo } from '@/types/public';

interface SeoProps {
    title: string;
    description?: string | null;
    image?: string | null;
    type?: 'website' | 'article';
    /** Structured data schema.org, dirender sebagai JSON-LD. */
    schema?: Record<string, unknown> | Record<string, unknown>[];
}

export function Seo({
    title,
    description,
    image,
    type = 'website',
    schema,
}: SeoProps) {
    const { company, ziggyUrl } = usePage<{
        company: CompanyInfo;
        ziggyUrl?: string;
    }>().props;
    const url =
        typeof window !== 'undefined' ? window.location.href : (ziggyUrl ?? '');
    const siteName = company?.name ?? 'KITA';

    return (
        <Head>
            <title>{title}</title>
            {description && <meta name="description" content={description} />}

            <meta property="og:type" content={type} />
            <meta property="og:site_name" content={siteName} />
            <meta property="og:title" content={title} />
            {description && (
                <meta property="og:description" content={description} />
            )}
            {url && <meta property="og:url" content={url} />}
            {image && <meta property="og:image" content={image} />}

            <meta
                name="twitter:card"
                content={image ? 'summary_large_image' : 'summary'}
            />
            <meta name="twitter:title" content={title} />
            {description && (
                <meta name="twitter:description" content={description} />
            )}
            {image && <meta name="twitter:image" content={image} />}

            {url && <link rel="canonical" href={url} />}

            {schema && (
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: JSON.stringify(schema) }}
                />
            )}
        </Head>
    );
}
