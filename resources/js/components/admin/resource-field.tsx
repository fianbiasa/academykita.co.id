import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface BaseProps {
    name: string;
    label: string;
    error?: string;
    required?: boolean;
    className?: string;
    /**
     * Satu kalimat di bawah kolom, untuk hal yang tidak terbaca dari
     * namanya — apa akibatnya, atau apa artinya bila dikosongkan.
     */
    hint?: string;
}

export function TextField({
    name,
    label,
    error,
    required,
    type = 'text',
    defaultValue,
    min,
    max,
    className,
    hint,
    value,
    onChange,
}: BaseProps & {
    type?: string;
    defaultValue?: string | number | null;
    min?: number;
    max?: number;
    /** Mode terkontrol: wajib bersama onChange. */
    value?: string;
    onChange?: (value: string) => void;
}) {
    const controlled = value !== undefined;

    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type={type}
                {...(controlled
                    ? {
                          value,
                          onChange: (event) => onChange?.(event.target.value),
                      }
                    : { defaultValue: defaultValue ?? '' })}
                required={required}
                min={min}
                max={max}
            />
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

export function TextAreaField({
    name,
    label,
    error,
    required,
    defaultValue,
    rows = 4,
    className,
    mono,
    value,
    onChange,
}: BaseProps & {
    defaultValue?: string | null;
    rows?: number;
    mono?: boolean;
    /** Mode terkontrol: wajib bersama onChange. */
    value?: string;
    onChange?: (value: string) => void;
}) {
    const controlled = value !== undefined;

    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <textarea
                id={name}
                name={name}
                rows={rows}
                {...(controlled
                    ? {
                          value,
                          onChange: (event) => onChange?.(event.target.value),
                      }
                    : { defaultValue: defaultValue ?? '' })}
                required={required}
                className={`rounded-md border border-input bg-transparent px-3 py-2 text-sm ${mono ? 'font-mono' : ''}`}
            />
            <InputError message={error} />
        </div>
    );
}

export function SelectField({
    name,
    label,
    error,
    required,
    defaultValue,
    options,
    placeholder,
    className,
    onChange,
}: BaseProps & {
    defaultValue?: string | number | null;
    options: { value: string | number; label: string }[];
    placeholder?: string;
    /** Dipanggil saat pilihannya berganti, untuk kolom yang saling bergantung. */
    onChange?: (nilai: string) => void;
}) {
    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <select
                id={name}
                name={name}
                defaultValue={defaultValue ?? ''}
                required={required}
                onChange={(event) => onChange?.(event.target.value)}
                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                {placeholder && <option value="">{placeholder}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            <InputError message={error} />
        </div>
    );
}

/**
 * Checkbox yang juga mengirimkan keadaan "tidak dicentang".
 *
 * Peramban tidak menyertakan checkbox yang tak tercentang di dalam
 * pengiriman form. Tanpa kolom tersembunyi di bawah, mematikan sebuah
 * tanda — "Terbit", misalnya — mengirimkan form tanpa kunci itu sama
 * sekali, sehingga `$request->validated()` tidak memuatnya dan nilainya
 * tetap seperti semula. Admin menekan Simpan, halaman berkata berhasil,
 * dan tidak ada yang berubah.
 *
 * Kolom tersembunyi diletakkan lebih dulu: bila tercentang, keduanya
 * terkirim dan nilai terakhir — "1" — yang dipakai.
 */
export function CheckboxField({
    name,
    label,
    defaultChecked,
}: {
    name: string;
    label: string;
    defaultChecked?: boolean;
}) {
    return (
        <label className="flex items-center gap-2 text-sm">
            <input type="hidden" name={name} value="0" />
            <Checkbox name={name} defaultChecked={defaultChecked} value="1" />
            {label}
        </label>
    );
}
