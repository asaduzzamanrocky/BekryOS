import { usePage } from '@inertiajs/react';
import { Animation } from '@/components/animation';
import { BakeryIllustration } from '@/components/bakery-illustration';
import { BrandMark } from '@/components/brand-mark';
import { LanguageSwitcher } from '@/components/language-switcher';
import type { AuthLayoutProps } from '@/types';
import { t } from '@/lib/i18n';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, bakery } = usePage().props;
    const brand = bakery.name ?? name;

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-2">
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-brand p-12 text-brand-foreground lg:flex">
                <div className="relative flex items-center gap-3">
                    <BrandMark
                        logo={bakery.logo}
                        initials={bakery.initials}
                        className="size-14 rounded-xl bg-brand-foreground text-xl text-brand"
                    />
                    <span className="font-display text-3xl font-bold">
                        {brand}
                    </span>
                </div>
                <Animation
                    name="login"
                    className="mx-auto aspect-[480/340] w-full max-w-lg"
                >
                    <BakeryIllustration className="size-full" />
                </Animation>
                <p className="relative max-w-md text-xl leading-relaxed">
                    {t(
                        'Fresh from the oven, straight to the counter. Every shop, every sale, in one place.',
                    )}
                </p>
            </aside>

            <main className="flex items-center justify-center px-4 py-8 sm:p-10">
                <div className="w-full max-w-md space-y-6">
                    <div className="flex items-center justify-center gap-2 text-primary lg:hidden">
                        <BrandMark
                            logo={bakery.logo}
                            initials={bakery.initials}
                            className="size-10"
                        />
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
                    <div className="flex justify-center">
                        <LanguageSwitcher />
                    </div>
                </div>
            </main>
        </div>
    );
}
