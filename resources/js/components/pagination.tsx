import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { displayDigits, t } from '@/lib/i18n';

type PaginationProps = {
    links: { url: string | null }[];
    currentPage: number;
    lastPage: number;
};

export function Pagination({ links, currentPage, lastPage }: PaginationProps) {
    if (lastPage <= 1) {
        return null;
    }

    const previousUrl = links[0]?.url;
    const nextUrl = links[links.length - 1]?.url;

    return (
        <nav
            aria-label={t('Pagination')}
            className="flex items-center justify-between border-t px-5 py-3"
        >
            {previousUrl ? (
                <Button variant="outline" size="sm" asChild>
                    <Link href={previousUrl} preserveScroll>
                        {t('Previous')}
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" size="sm" disabled>
                    {t('Previous')}
                </Button>
            )}
            <span className="text-sm text-muted-foreground">
                {t('Page :page of :last', {
                    page: displayDigits(currentPage),
                    last: displayDigits(lastPage),
                })}
            </span>
            {nextUrl ? (
                <Button variant="outline" size="sm" asChild>
                    <Link href={nextUrl} preserveScroll>
                        {t('Next')}
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" size="sm" disabled>
                    {t('Next')}
                </Button>
            )}
        </nav>
    );
}
