import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

type SettingsCardProps = {
    title: string;
    description: string;
    /** Buttons beside the title, for lists. */
    action?: ReactNode;
    /** With this the card is a form with its own save button. */
    onSubmit?: () => void;
    processing?: boolean;
    children: ReactNode;
};

export function SettingsCard({
    title,
    description,
    action,
    onSubmit,
    processing = false,
    children,
}: SettingsCardProps) {
    const heading = (
        <div className="flex flex-wrap items-start justify-between gap-3 border-b px-5 py-4 sm:px-6">
            <div className="space-y-1">
                <h2 tabIndex={-1} className="font-semibold outline-none">
                    {title}
                </h2>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            {action}
        </div>
    );
    const className =
        'overflow-hidden rounded-2xl border border-border/70 bg-card text-card-foreground shadow-sm';

    if (!onSubmit) {
        return (
            <section className={className}>
                {heading}
                {children}
            </section>
        );
    }

    return (
        <form
            className={className}
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            {heading}
            <div className="space-y-5 p-5 sm:p-6">{children}</div>
            <div className="flex justify-end border-t px-5 py-4 sm:px-6">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {t('Save changes')}
                </Button>
            </div>
        </form>
    );
}
