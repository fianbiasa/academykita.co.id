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
}: BaseProps & {
    type?: string;
    defaultValue?: string | number | null;
    min?: number;
    max?: number;
}) {
    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type={type}
                defaultValue={defaultValue ?? ''}
                required={required}
                min={min}
                max={max}
            />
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
}: BaseProps & {
    defaultValue?: string | null;
    rows?: number;
    mono?: boolean;
}) {
    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <textarea
                id={name}
                name={name}
                rows={rows}
                defaultValue={defaultValue ?? ''}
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
}: BaseProps & {
    defaultValue?: string | number | null;
    options: { value: string | number; label: string }[];
    placeholder?: string;
}) {
    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={name}>{label}</Label>
            <select
                id={name}
                name={name}
                defaultValue={defaultValue ?? ''}
                required={required}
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
            <Checkbox name={name} defaultChecked={defaultChecked} value="1" />
            {label}
        </label>
    );
}
