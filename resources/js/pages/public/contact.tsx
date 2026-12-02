import { Form, usePage } from '@inertiajs/react';
import { Mail, MapPin, MessageCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/contact';
import type { CompanyInfo } from '@/types/public';
import { Turnstile } from '@/components/public/turnstile';

export default function Contact() {
    const { company, flash } = usePage<{
        company: CompanyInfo;
        flash: { success?: string };
    }>().props;
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('contact.heading')}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        {t('contact.lead')}
                    </p>
                </div>
            </div>

            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-5">
                <div className="space-y-8 lg:col-span-2">
                    <div className="flex gap-3">
                        <MapPin
                            className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                            aria-hidden
                        />
                        <div>
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                {t('contact.address_title')}
                            </h2>
                            <p className="mt-1 text-sm text-kita-navy-500">
                                {company.address}
                            </p>
                        </div>
                    </div>

                    <div className="flex gap-3">
                        <Mail
                            className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                            aria-hidden
                        />
                        <div>
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                {t('contact.email_title')}
                            </h2>
                            <a
                                href={`mailto:${company.email}`}
                                className="mt-1 block text-sm text-kita-navy-700 hover:text-kita-green-700"
                            >
                                {company.email}
                            </a>
                        </div>
                    </div>

                    <div className="flex gap-3">
                        <MessageCircle
                            className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                            aria-hidden
                        />
                        <div>
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                {t('contact.team_title')}
                            </h2>
                            <ul className="mt-1 space-y-1">
                                {(company.phones ?? []).map((item) => (
                                    <li key={item.phone}>
                                        <a
                                            href={`https://wa.me/${item.phone.replace(/\D/g, '')}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="text-sm text-kita-navy-700 hover:text-kita-green-700"
                                        >
                                            {item.name} — {item.phone}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>

                    <div className="rounded-xl border border-kita-navy-100 bg-kita-navy-50/50 p-5">
                        <h2 className="text-sm font-semibold text-kita-navy-900">
                            {t('contact.service_title')}
                        </h2>
                        <p className="mt-1.5 text-sm text-kita-navy-500">
                            {t('contact.service_description')}
                        </p>
                    </div>
                </div>

                <div className="lg:col-span-3">
                    <div className="rounded-xl border border-kita-navy-100 bg-white p-6">
                        <h2 className="text-lg font-bold text-kita-navy-900">
                            {t('contact.form_title')}
                        </h2>

                        {flash?.success && (
                            <p
                                role="status"
                                className="mt-4 rounded-md bg-kita-green-100 px-4 py-3 text-sm text-kita-green-700"
                            >
                                {flash.success}
                            </p>
                        )}

                        <Form
                            {...store.form()}
                            resetOnSuccess
                            className="mt-5 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="name">
                                                {t('contact.name')}
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="email">
                                                {t('contact.email')}
                                            </Label>
                                            <Input
                                                id="email"
                                                name="email"
                                                type="email"
                                                required
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="phone">
                                                {t('contact.phone')}
                                            </Label>
                                            <Input id="phone" name="phone" />
                                            <InputError
                                                message={errors.phone}
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="subject">
                                                {t('contact.subject')}
                                            </Label>
                                            <Input
                                                id="subject"
                                                name="subject"
                                            />
                                            <InputError
                                                message={errors.subject}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="message">
                                            {t('contact.message')}
                                        </Label>
                                        <textarea
                                            id="message"
                                            name="message"
                                            rows={6}
                                            required
                                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                        />
                                        <InputError message={errors.message} />
                                    </div>

                                    <Turnstile
                                        error={errors['cf-turnstile-response']}
                                    />

                                    <Button type="submit" disabled={processing}>
                                        {t('contact.submit')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                </div>
            </div>
        </>
    );
}

Contact.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
