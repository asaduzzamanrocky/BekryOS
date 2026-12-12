import { useState } from 'react';
import { NativeSelect } from '@/components/native-select';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';

type Named = { id: number; name: string };

/** Which branch a per-branch tab is editing. */
export function useBranchChoice<T extends Named>(
    branches: T[],
    activeId?: number,
) {
    const [branchId, setBranchId] = useState(activeId ?? branches[0].id);

    return {
        branch: branches.find(({ id }) => id === branchId) ?? branches[0],
        setBranchId,
    };
}

export function BranchPicker({
    branches,
    value,
    onChange,
}: {
    branches: Named[];
    value: number;
    onChange: (id: number) => void;
}) {
    if (branches.length < 2) {
        return null;
    }

    return (
        <div className="flex max-w-sm flex-wrap items-center gap-3">
            <Label htmlFor="settings-branch">{t('Branch')}</Label>
            <NativeSelect
                id="settings-branch"
                value={value}
                onChange={(event) => onChange(Number(event.target.value))}
                className="flex-1"
            >
                {branches.map((branch) => (
                    <option key={branch.id} value={branch.id}>
                        {branch.name}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}
