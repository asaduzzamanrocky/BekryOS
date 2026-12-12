import { NativeSelect } from '@/components/native-select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function FilterSelect({
    id,
    label,
    all,
    value,
    options,
    onChange,
}: {
    id: string;
    label: string;
    all: string;
    value?: string | number;
    options: { id: string | number; name: string }[];
    onChange: (value: string) => void;
}) {
    return (
        <div className="min-w-0 space-y-1 sm:w-44">
            <Label htmlFor={id}>{label}</Label>
            <NativeSelect
                id={id}
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value)}
            >
                <option value="">{all}</option>
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}

export function FilterDate({
    id,
    label,
    value,
    onChange,
}: {
    id: string;
    label: string;
    value?: string | number;
    onChange: (value: string) => void;
}) {
    return (
        <div className="min-w-0 space-y-1 sm:w-40">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type="date"
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value)}
                className="bg-card"
            />
        </div>
    );
}
