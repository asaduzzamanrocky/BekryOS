import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';

type StatCardProps = {
    title: string;
    value: ReactNode;
    description: string;
    icon: LucideIcon;
};

export function StatCard({
    title,
    value,
    description,
    icon: Icon,
}: StatCardProps) {
    return (
        <Card className="rounded-2xl border-border/70 shadow-sm">
            <CardContent className="flex items-start justify-between gap-4 p-5">
                <div className="space-y-3">
                    <p className="text-sm font-medium text-muted-foreground">
                        {title}
                    </p>
                    <p className="text-2xl font-semibold tracking-tight">
                        {value}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {description}
                    </p>
                </div>
                <span className="flex size-10 items-center justify-center rounded-xl bg-secondary text-secondary-foreground">
                    <Icon aria-hidden="true" className="size-5" />
                </span>
            </CardContent>
        </Card>
    );
}
