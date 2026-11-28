import { Form } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

interface ReviewActionsProps {
    approveForm: Record<string, unknown>;
    rejectForm: Record<string, unknown>;
    rejectLabel?: string;
    /** Penjelasan yang ditampilkan di atas kolom alasan. */
    rejectHint?: string;
    disabled?: boolean;
}

/**
 * Pasangan tombol setujui / tolak.
 *
 * Penolakan selalu meminta alasan tertulis — peserta perlu tahu apa yang
 * harus diperbaiki, dan alasannya tersimpan sebagai jejak audit.
 */
export function ReviewActions({
    approveForm,
    rejectForm,
    rejectLabel = 'Tolak',
    rejectHint,
    disabled = false,
}: ReviewActionsProps) {
    const [rejecting, setRejecting] = useState(false);

    if (rejecting) {
        return (
            <Form
                {...rejectForm}
                onSuccess={() => setRejecting(false)}
                className="space-y-2"
            >
                {({ processing, errors }) => (
                    <>
                        {rejectHint && (
                            <p className="text-xs text-muted-foreground">
                                {rejectHint}
                            </p>
                        )}
                        <textarea
                            name="reason"
                            rows={2}
                            required
                            minLength={10}
                            placeholder="Alasan penolakan, minimal 10 karakter"
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                        {errors.reason && (
                            <p className="text-xs text-rose-600">
                                {errors.reason}
                            </p>
                        )}
                        <div className="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                variant="destructive"
                                disabled={processing}
                            >
                                Kirim Penolakan
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => setRejecting(false)}
                            >
                                Batal
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        );
    }

    return (
        <div className="flex gap-2">
            <Form {...approveForm}>
                {({ processing }) => (
                    <Button
                        type="submit"
                        size="sm"
                        disabled={processing || disabled}
                    >
                        <Check className="size-3.5" aria-hidden />
                        Setujui
                    </Button>
                )}
            </Form>

            <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={disabled}
                onClick={() => setRejecting(true)}
            >
                <X className="size-3.5" aria-hidden />
                {rejectLabel}
            </Button>
        </div>
    );
}
