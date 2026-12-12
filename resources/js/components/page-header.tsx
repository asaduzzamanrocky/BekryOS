import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    description?: string;
    action?: ReactNode;
};

export function PageHeader({ title, description, action }: PageHeaderProps) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div className="space-y-1">
                <h1
                    tabIndex={-1}
                    className="text-2xl font-semibold tracking-tight outline-none"
                >
                    {title}
                </h1>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            {action}
        </header>
    );
}
