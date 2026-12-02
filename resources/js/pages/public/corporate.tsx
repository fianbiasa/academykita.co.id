import { Form, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Section } from '@/components/public/section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/corporate';
import { Turnstile } from '@/components/public/turnstile';

interface Props {
    schemes: { id: number; name: string; code: string }[];
    clients: { name: string; industry: string | null }[];
    benefits: { title: string; description: string }[];
}

export default function Corporate({ schemes, benefits }: Props) {
    const { flash } = usePage<{ flash: { success?: string } }>().props;
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-16">
                <div className="mx-auto max-w-6xl px-4">
                    <p className="text-sm font-medium tracking-wide text-kita-green-500 uppercase">
                        {t('corporate.eyebrow')}
                    </p>
                    <h1 className="mt-3 max-w-3xl text-3xl font-bold text-white md:text-4xl">
                        {t('corporate.heading')}
                    </h1>
                    <p className="mt-4 max-w-2xl text-sm text-kita-navy-100">
                        {t('corporate.lead')}
                    </p>
                </div>
            </div>

            <Section
                title={t('corporate.benefits_title')}
                subtitle="Why In-House?"
            >
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {benefits.map((benefit) => (
                        <div
                            key={benefit.title}
                            className="rounded-xl border border-kita-navy-100 p-6"
                        >
                            <h3 className="text-base font-semibold text-kita-navy-900">
                                {benefit.title}
                            </h3>
                            <p className="mt-2 text-sm text-kita-navy-500">
                                {benefit.description}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            <section className="bg-kita-navy-50/50 py-16">
                <div className="mx-auto max-w-3xl px-4">
                    <h2 className="text-2xl font-bold text-kita-navy-900">
                        {t('corporate.form_title')}
                    </h2>
                    <p className="mt-2 text-sm text-kita-navy-500">
                        {t('corporate.form_lead')}
                    </p>

                    {flash?.success && (
                        <p
                            role="status"
                            className="mt-5 rounded-md bg-kita-green-100 px-4 py-3 text-sm text-kita-green-700"
                        >
                            {flash.success}
                        </p>
                    )}

                    <Form
                        {...store.form()}
                        resetOnSuccess
                        className="mt-6 space-y-4 rounded-xl border border-kita-navy-100 bg-white p-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="company_name">
                                        {t('corporate.company_name')}
                                    </Label>
                                    <Input
                                        id="company_name"
                                        name="company_name"
                                        required
                                    />
                                    <InputError message={errors.company_name} />
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="contact_name">
                                            {t('corporate.contact_name')}
                                        </Label>
                                        <Input
                                            id="contact_name"
                                            name="contact_name"
                                            required
                                        />
                                        <InputError
                                            message={errors.contact_name}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="contact_position">
                                            {t('corporate.contact_position')}
                                        </Label>
                                        <Input
                                            id="contact_position"
                                            name="contact_position"
                                        />
                                        <InputError
                                            message={errors.contact_position}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="contact_email">
                                            {t('corporate.contact_email')}
                                        </Label>
                                        <Input
                                            id="contact_email"
                                            name="contact_email"
                                            type="email"
                                            required
                                        />
                                        <InputError
                                            message={errors.contact_email}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="contact_phone">
                                            {t('corporate.contact_phone')}
                                        </Label>
                                        <Input
                                            id="contact_phone"
                                            name="contact_phone"
                                            required
                                        />
                                        <InputError
                                            message={errors.contact_phone}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="training_scheme_id">
                                            {t('corporate.scheme')}
                                        </Label>
                                        <select
                                            id="training_scheme_id"
                                            name="training_scheme_id"
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                                        >
                                            <option value="">
                                                {t('corporate.undecided')}
                                            </option>
                                            {schemes.map((scheme) => (
                                                <option
                                                    key={scheme.id}
                                                    value={scheme.id}
                                                >
                                                    {scheme.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.training_scheme_id}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="participant_count">
                                            {t('corporate.participant_count')}
                                        </Label>
                                        <Input
                                            id="participant_count"
                                            name="participant_count"
                                            type="number"
                                            min={1}
                                            max={500}
                                        />
                                        <InputError
                                            message={errors.participant_count}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="preferred_start_date">
                                            {t(
                                                'corporate.preferred_start_date',
                                            )}
                                        </Label>
                                        <Input
                                            id="preferred_start_date"
                                            name="preferred_start_date"
                                            type="date"
                                        />
                                        <InputError
                                            message={
                                                errors.preferred_start_date
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="delivery_mode">
                                            {t('corporate.delivery_mode')}
                                        </Label>
                                        <select
                                            id="delivery_mode"
                                            name="delivery_mode"
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                                        >
                                            <option value="">
                                                {t('corporate.undecided')}
                                            </option>
                                            <option value="offline">
                                                {t(
                                                    'enums.delivery_mode.offline',
                                                )}
                                            </option>
                                            <option value="online">
                                                {t(
                                                    'enums.delivery_mode.online',
                                                )}
                                            </option>
                                            <option value="hybrid">
                                                {t(
                                                    'enums.delivery_mode.hybrid',
                                                )}
                                            </option>
                                        </select>
                                        <InputError
                                            message={errors.delivery_mode}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="preferred_location">
                                        {t('corporate.preferred_location')}
                                    </Label>
                                    <Input
                                        id="preferred_location"
                                        name="preferred_location"
                                    />
                                    <InputError
                                        message={errors.preferred_location}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="message">
                                        {t('corporate.message')}
                                    </Label>
                                    <textarea
                                        id="message"
                                        name="message"
                                        rows={4}
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                    />
                                    <InputError message={errors.message} />
                                </div>

                                <Turnstile
                                    error={errors['cf-turnstile-response']}
                                />

                                <Button type="submit" disabled={processing}>
                                    {t('corporate.submit')}
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </section>
        </>
    );
}

Corporate.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
