import { Form, Head } from '@inertiajs/react';
import { Info } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { update } from '@/routes/peserta/kontak';

interface Props {
    kontak: { phone: string; city: string; address: string };
}

/**
 * Melengkapi kontak sekali, bagi akun yang dibuat sebelum ketiganya
 * diwajibkan. Setelah tersimpan, halaman ini tidak muncul lagi.
 */
export default function LengkapiKontak({ kontak }: Props) {
    return (
        <>
            <Head title="Lengkapi Data Kontak" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Lengkapi Data Kontak</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Sekali saja. Setelah ini Anda langsung masuk seperti
                        biasa.
                    </p>
                </div>

                <div
                    className={`${surface.highlight} flex gap-3 p-4 text-[13px] text-ds-ink-soft`}
                >
                    <Info
                        className="mt-0.5 size-4 shrink-0 text-ds-blue-600"
                        aria-hidden
                    />
                    <p>
                        Nomor WhatsApp dipakai mengirim pengingat sebelum
                        pelatihan dimulai, dan alamat dipakai mengirim
                        sertifikat. Tanpa keduanya, keduanya tidak akan sampai.
                    </p>
                </div>

                <Form
                    {...update.form()}
                    className={`${surface.card} max-w-xl space-y-4 p-5`}
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-1.5">
                                <Label htmlFor="phone">Nomor WhatsApp</Label>
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    required
                                    autoComplete="tel"
                                    defaultValue={kontak.phone}
                                    placeholder="081234567890"
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="city">Kota</Label>
                                <Input
                                    id="city"
                                    name="city"
                                    required
                                    autoComplete="address-level2"
                                    defaultValue={kontak.city}
                                    placeholder="Yogyakarta"
                                />
                                <InputError message={errors.city} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="address">Alamat lengkap</Label>
                                <Input
                                    id="address"
                                    name="address"
                                    required
                                    autoComplete="street-address"
                                    defaultValue={kontak.address}
                                    placeholder="Jl. Contoh No. 1, RT 01/RW 02, Kec. Banguntapan"
                                />
                                <InputError message={errors.address} />
                            </div>

                            <Button type="submit" disabled={processing}>
                                Simpan dan Lanjutkan
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

LengkapiKontak.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
