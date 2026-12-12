import type { ReactNode } from 'react';
import { MoneyText } from '@/components/money-text';
import { Card } from '@/components/ui/card';

type ProductCardProps = {
    name: string;
    category: string;
    pricePaisa: number;
    imageUrl?: string | null;
    action?: ReactNode;
};

export function ProductCard({
    name,
    category,
    pricePaisa,
    imageUrl,
    action,
}: ProductCardProps) {
    return (
        <Card className="gap-0 overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
            <div className="aspect-[4/3] overflow-hidden bg-muted">
                {imageUrl ? (
                    <img
                        src={imageUrl}
                        alt={name}
                        className="size-full object-cover"
                    />
                ) : (
                    <div className="flex size-full items-center justify-center text-muted-foreground">
                        {category}
                    </div>
                )}
            </div>
            <div className="space-y-2 p-4">
                <p className="text-xs font-medium text-muted-foreground">
                    {category}
                </p>
                <div className="flex items-start justify-between gap-3">
                    <h3 className="font-medium">{name}</h3>
                    <MoneyText amountPaisa={pricePaisa} />
                </div>
                {action}
            </div>
        </Card>
    );
}
