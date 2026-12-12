import type { ReactNode } from 'react';
import { MoneyText } from '@/components/money-text';
import { Card } from '@/components/ui/card';

type ProductCardProps = {
    name: string;
    category: string;
    pricePaisa: number;
    currencyCode?: string;
    imageUrl?: string | null;
    action?: ReactNode;
};

export function ProductCard({
    name,
    category,
    pricePaisa,
    currencyCode,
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
            <div className="flex flex-1 flex-col gap-2 p-3 sm:p-4">
                <p className="text-xs font-medium text-muted-foreground">
                    {category}
                </p>
                <h3 className="font-medium">{name}</h3>
                <p className="mt-auto">
                    <MoneyText
                        amountPaisa={pricePaisa}
                        currencyCode={currencyCode}
                    />
                </p>
                {action}
            </div>
        </Card>
    );
}
