import { Link } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

export default function Home() {
    return (
        <>
            <Head title="BakeryOS" />
            <main className="relative min-h-dvh overflow-hidden bg-[#fffaf0] text-slate-950">
                <div className="absolute inset-0 bg-[radial-gradient(circle_at_70%_30%,rgba(245,158,11,.25),transparent_35%),linear-gradient(135deg,#fffaf0,#fde68a)]" />
                <div className="relative mx-auto flex min-h-dvh max-w-6xl items-center px-5 py-16">
                    <div className="max-w-xl space-y-6">
                        <p className="text-sm font-semibold tracking-[0.2em] text-amber-700 uppercase">
                            BakeryOS
                        </p>
                        <h1 className="text-5xl leading-[1.05] font-black sm:text-7xl">
                            Fresh from the oven, under control.
                        </h1>
                        <p className="max-w-lg text-lg text-slate-700">
                            POS, production, stock, delivery and accounts for
                            every bakery branch.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button
                                asChild
                                className="min-h-12 rounded-full px-6"
                            >
                                <Link href="/login">{t('Sign in')}</Link>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                className="min-h-12 rounded-full px-6"
                            >
                                <Link href="/register">
                                    {t('Create account')}
                                </Link>
                            </Button>
                        </div>
                    </div>
                    <div
                        aria-hidden="true"
                        className="absolute top-1/2 right-[-8rem] hidden h-[28rem] w-[28rem] -translate-y-1/2 rounded-full border-[3rem] border-amber-300/70 bg-amber-100 shadow-2xl lg:block"
                    >
                        <div className="absolute top-1/2 left-1/2 h-24 w-24 -translate-x-1/2 -translate-y-1/2 rounded-full bg-amber-500 shadow-[0_0_0_18px_#fef3c7,0_0_0_36px_#f59e0b]" />
                    </div>
                </div>
            </main>
        </>
    );
}
