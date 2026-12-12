import { useState } from 'react';
import InputError from '@/components/input-error';
import type { WorkspaceOption } from '@/types';
import { t } from '@/lib/i18n';

const STORAGE_KEY = 'bakeryos.login-workspace';

/**
 * The remembered choice is only a convenience: storage can be blocked or stale,
 * so anything unusable falls back to the first option.
 */
export function useRememberedWorkspace(options: WorkspaceOption[]) {
    const [workspace, setWorkspace] = useState(() => {
        try {
            const saved = window.localStorage.getItem(STORAGE_KEY);

            if (saved && options.some((option) => option.value === saved)) {
                return saved;
            }
        } catch {
            // Storage is unavailable, for example in private browsing.
        }

        return options[0]?.value ?? '';
    });

    function choose(value: string) {
        setWorkspace(value);

        try {
            window.localStorage.setItem(STORAGE_KEY, value);
        } catch {
            // The choice still applies to this sign-in.
        }
    }

    return [workspace, choose] as const;
}

type WorkspacePickerProps = {
    options: WorkspaceOption[];
    value: string;
    onChange: (value: string) => void;
    error?: string;
};

export function WorkspacePicker({
    options,
    value,
    onChange,
    error,
}: WorkspacePickerProps) {
    return (
        <fieldset
            className="space-y-2"
            aria-describedby={error ? 'workspace-error' : undefined}
        >
            <legend className="text-sm font-medium">{t('Sign in to')}</legend>
            <div className="grid auto-rows-fr grid-cols-3 gap-1 rounded-xl border bg-muted p-1">
                {options.map((option) => (
                    <label
                        key={option.value}
                        className="flex min-h-14 cursor-pointer flex-col items-center justify-center rounded-lg px-1.5 py-2 text-center text-muted-foreground transition-colors hover:text-foreground has-checked:bg-primary has-checked:text-primary-foreground has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-card"
                    >
                        <input
                            type="radio"
                            name="workspace"
                            value={option.value}
                            checked={value === option.value}
                            onChange={() => onChange(option.value)}
                            className="sr-only"
                        />
                        <span className="text-sm font-semibold">
                            {option.label}
                        </span>
                        <span className="text-xs leading-tight">
                            {option.name}
                        </span>
                    </label>
                ))}
            </div>
            <InputError id="workspace-error" message={error} />
        </fieldset>
    );
}
