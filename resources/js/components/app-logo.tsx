import { usePage } from '@inertiajs/react';
import { BrandMark } from '@/components/brand-mark';

export default function AppLogo() {
    const { name, bakery } = usePage().props;

    return (
        <>
            <BrandMark
                logo={bakery.logo}
                initials={bakery.initials}
                className="size-8 text-sm"
            />
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {bakery.name ?? name}
                </span>
            </div>
        </>
    );
}
