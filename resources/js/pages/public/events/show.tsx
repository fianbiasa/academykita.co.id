import { Form, Head, Link } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin, Mic, Ticket, Video } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index, register } from '@/routes/events';

interface Speaker {
    name: string;
    title?: string | null;
    bio?: string | null;
}

interface EventDetail {
    title: string;
    slug: string;
    typeLabel: string;
    deliveryLabel: string;
    locationName: string | null;
    address: string | null;
    mapsUrl: string | null;
    coverPath: string | null;
    startsAtLabel: string;
    startsDateLabel: string;
    startsTimeLabel: string;
    endsTimeLabel: string;
    isFree: boolean;
    price: string;
    seatsLeft: number | null;
    statusLabel: string;
    acceptsRegistration: boolean;
    description: string | null;
    isOnline: boolean;
    registrationClosesLabel: string | null;
    speakers: Speaker[];
}

/**
 * Membiarkan peramban menawarkan isian yang sudah dikenalnya. Tamu yang
 * belum punya akun pun tidak perlu mengetik ulang.
 */
const AUTOCOMPLETE: Record<string, string> = {
    name: 'name',
    email: 'email',
    phone: 'tel',
    company_name: 'organization',
    job_title: 'organization-title',
};

/**
 * Isian awal formulir pendaftaran, dikirim server hanya bagi yang sudah
 * masuk. Null untuk tamu.
 */
interface Pendaftar {
    name: string;
    email: string;
    phone: string;
    company_name: string;
    job_title: string;
}

export default function EventShow({
    event,
    canRegister,
    pendaftar,
}: {
    event: EventDetail;
    canRegister: boolean;
    pendaftar: Pendaftar | null;
}) {
    const { t } = useTranslation();

    const seatNote =
        event.seatsLeft === null
            ? t('event.seats_unlimited')
            : event.seatsLeft === 0
              ? t('format.seats_full')
              : t('format.seats_left', { count: event.seatsLeft });

    return (
        <>
            <Head title={event.title} />

            <div className="bg-kita-navy-950 py-12">
                <div className="mx-auto max-w-6xl px-4">
                    <Link
                        href={index()}
                        className="text-sm text-white/70 hover:text-white"
                    >
                        {t('event.back')}
                    </Link>
                    <div className="mt-3 flex flex-wrap items-center gap-2">
                        <span className="rounded-full bg-kita-green-500 px-3 py-1 text-[11px] font-bold text-kita-navy-950">
                            {event.typeLabel}
                        </span>
                        <span className="rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold text-white">
                            {event.deliveryLabel}
                        </span>
                        {!canRegister && (
                            <span className="rounded-full bg-amber-400 px-3 py-1 text-[11px] font-bold text-amber-950">
                                {event.statusLabel}
                            </span>
                        )}
                    </div>
                    <h1 className="mt-3 max-w-3xl text-3xl font-bold text-white">
                        {event.title}
                    </h1>
                </div>
            </div>

            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-3">
                <div className="lg:col-span-2">
                    <MediaImage
                        path={event.coverPath}
                        alt={event.title}
                        width={960}
                        height={540}
                        priority
                        className="aspect-video w-full rounded-2xl object-cover"
                    />

                    {event.description && (
                        <div
                            className="prose prose-sm mt-8 max-w-none text-kita-navy-700"
                            /*
                             * Deskripsi acara ditulis staf lewat editor di
                             * area admin, sumber yang sama tepercayanya
                             * dengan isi artikel blog — dirender dengan
                             * cara yang sama pula.
                             */
                            dangerouslySetInnerHTML={{
                                __html: event.description,
                            }}
                        />
                    )}

                    {event.speakers.length > 0 && (
                        <section className="mt-10">
                            <h2 className="text-lg font-bold text-kita-navy-900">
                                {t('event.speakers')}
                            </h2>
                            <ul className="mt-4 space-y-4">
                                {event.speakers.map((speaker, index) => (
                                    <li
                                        /*
                                         * Indeks, bukan nama: nama
                                         * pembicara tidak dijamin unik dan
                                         * satu orang lazim tampil dua kali
                                         * untuk sesi berbeda.
                                         */
                                        key={index}
                                        className="flex gap-3 rounded-xl border border-kita-navy-100 p-4"
                                    >
                                        <Mic
                                            className="mt-0.5 size-5 shrink-0 text-kita-green-600"
                                            aria-hidden
                                        />
                                        <div>
                                            <p className="font-semibold text-kita-navy-900">
                                                {speaker.name}
                                            </p>
                                            {speaker.title && (
                                                <p className="text-sm text-kita-navy-500">
                                                    {speaker.title}
                                                </p>
                                            )}
                                            {speaker.bio && (
                                                <p className="mt-1.5 text-sm text-kita-navy-500">
                                                    {speaker.bio}
                                                </p>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>

                <aside className="lg:col-span-1">
                    <div className="rounded-2xl border border-kita-navy-100 p-6">
                        <p className="text-2xl font-extrabold text-kita-navy-900">
                            {event.isFree
                                ? t('event.free')
                                : formatRupiah(event.price)}
                        </p>

                        <dl className="mt-5 space-y-3 text-sm text-kita-navy-600">
                            <div className="flex gap-2.5">
                                <CalendarDays
                                    className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                    aria-hidden
                                />
                                <div>
                                    <dt className="sr-only">
                                        {t('common.date')}
                                    </dt>
                                    <dd>{event.startsDateLabel}</dd>
                                    <dd className="text-xs text-kita-navy-500">
                                        {event.startsTimeLabel} –{' '}
                                        {event.endsTimeLabel} WIB
                                    </dd>
                                </div>
                            </div>

                            <div className="flex gap-2.5">
                                {event.isOnline ? (
                                    <Video
                                        className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                        aria-hidden
                                    />
                                ) : (
                                    <MapPin
                                        className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                        aria-hidden
                                    />
                                )}
                                <div>
                                    <dt className="sr-only">
                                        {t('common.location')}
                                    </dt>
                                    <dd>
                                        {event.locationName ??
                                            t('event.online_location')}
                                    </dd>
                                    {event.address && (
                                        <dd className="text-xs text-kita-navy-500">
                                            {event.address}
                                        </dd>
                                    )}
                                    {event.mapsUrl && (
                                        <dd>
                                            <a
                                                href={event.mapsUrl}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-xs text-kita-green-700 underline"
                                            >
                                                {t('event.open_map')}
                                            </a>
                                        </dd>
                                    )}
                                </div>
                            </div>

                            <div className="flex gap-2.5">
                                <Ticket
                                    className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                    aria-hidden
                                />
                                <div>
                                    <dt className="sr-only">
                                        {t('event.quota')}
                                    </dt>
                                    <dd>{seatNote}</dd>
                                </div>
                            </div>

                            {event.registrationClosesLabel && (
                                <div className="flex gap-2.5">
                                    <Clock
                                        className="mt-0.5 size-4 shrink-0 text-kita-green-600"
                                        aria-hidden
                                    />
                                    <div>
                                        <dt className="sr-only">
                                            {t(
                                                'event.registration_closes_label',
                                            )}
                                        </dt>
                                        <dd className="text-xs text-kita-navy-500">
                                            {t('event.registration_closes', {
                                                time: event.registrationClosesLabel,
                                            })}
                                        </dd>
                                    </div>
                                </div>
                            )}
                        </dl>
                    </div>

                    {canRegister ? (
                        <Form
                            {...register.form(event.slug)}
                            className="mt-6 space-y-3 rounded-2xl border border-kita-navy-100 p-6"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <h2 className="text-base font-bold text-kita-navy-900">
                                        {t('event.form_title')}
                                    </h2>

                                    {(
                                        [
                                            [
                                                'name',
                                                t('event.form_name'),
                                                true,
                                            ],
                                            [
                                                'email',
                                                t('event.form_email'),
                                                true,
                                            ],
                                            [
                                                'phone',
                                                t('event.form_phone'),
                                                false,
                                            ],
                                            [
                                                'company_name',
                                                t('event.form_company'),
                                                false,
                                            ],
                                            [
                                                'job_title',
                                                t('event.form_job_title'),
                                                false,
                                            ],
                                        ] as [string, string, boolean][]
                                    ).map(([name, label, required]) => (
                                        <div key={name}>
                                            <label
                                                htmlFor={name}
                                                className="text-xs font-medium text-kita-navy-600"
                                            >
                                                {label}
                                                {required && ' *'}
                                            </label>
                                            <input
                                                id={name}
                                                name={name}
                                                type={
                                                    name === 'email'
                                                        ? 'email'
                                                        : 'text'
                                                }
                                                /*
                                                 * Hanya nilai awal, bukan
                                                 * terkunci: peserta boleh
                                                 * mendaftar dengan email
                                                 * kantor yang berbeda dari
                                                 * email akunnya.
                                                 */
                                                defaultValue={
                                                    pendaftar?.[
                                                        name as keyof Pendaftar
                                                    ] ?? ''
                                                }
                                                autoComplete={
                                                    AUTOCOMPLETE[name] ?? 'off'
                                                }
                                                required={required}
                                                className="mt-1 w-full rounded-md border border-kita-navy-200 px-3 py-2 text-sm"
                                            />
                                            {errors[name] && (
                                                <p className="mt-1 text-xs text-rose-600">
                                                    {errors[name]}
                                                </p>
                                            )}
                                        </div>
                                    ))}

                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="mt-2 w-full rounded-md bg-kita-green-500 px-5 py-2.5 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover disabled:opacity-60"
                                    >
                                        {event.isFree
                                            ? t('event.submit_free')
                                            : t('event.submit_paid')}
                                    </button>

                                    <p className="text-[11px] text-kita-navy-500">
                                        {event.isFree
                                            ? t('event.note_free')
                                            : t('event.note_paid')}
                                    </p>
                                </>
                            )}
                        </Form>
                    ) : (
                        <p className="mt-6 rounded-2xl bg-kita-navy-50 p-6 text-sm text-kita-navy-600">
                            {t('event.closed')}
                        </p>
                    )}
                </aside>
            </div>
        </>
    );
}

EventShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
