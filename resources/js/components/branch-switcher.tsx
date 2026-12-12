import { router, usePage } from '@inertiajs/react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export function BranchSwitcher() {
    const { activeBranch, branches } = usePage().props;

    if (!activeBranch) {
        return null;
    }

    return (
        <Select
            value={String(activeBranch.id)}
            disabled={branches.length < 2}
            onValueChange={(branchId) => {
                router.put(
                    '/active-branch',
                    { branch_id: Number(branchId) },
                    { preserveScroll: true },
                );
            }}
        >
            <SelectTrigger aria-label="Active branch" className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {branches.map((branch) => (
                    <SelectItem key={branch.id} value={String(branch.id)}>
                        {branch.name} ({branch.code})
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
