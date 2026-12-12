import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { BakeryIllustration } from '@/components/bakery-illustration';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, bakeryName } = usePage().props;
    const brand = bakeryName ?? name;

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-2">
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-brand p-12 text-brand-foreground lg:flex">
                <div className="relative flex items-center gap-3">
                    <AppLogoIcon className="size-10 fill-current" />
                    <span className="font-display text-3xl font-bold">
                        {brand}
                    </span>
                </div>
                <BakeryIllustration className="mx-auto w-full max-w-lg" />
                <p className="relative max-w-md text-xl leading-relaxed">
                    Fresh from the oven, straight to the counter. Every shop,
                    every sale, in one place.
                </p>
            </aside>

            <main className="flex items-center justify-center px-4 py-8 sm:p-10">
                <div className="w-full max-w-md space-y-6">
                    <div className="flex items-center justify-center gap-2 text-primary lg:hidden">
                        <AppLogoIcon className="size-8 fill-current" />
                        <span className="font-display text-xl font-bold">
                            {brand}
                        </span>
                    </div>
                    <div className="space-y-6 rounded-2xl border bg-card p-5 text-card-foreground shadow-sm sm:p-8">
                        <div className="space-y-1">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </div>
                </div>
            </main>
        </div>
    );
}
