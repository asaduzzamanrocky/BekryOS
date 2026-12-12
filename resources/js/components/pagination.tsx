import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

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
            aria-label="Pagination"
            className="flex items-center justify-between border-t px-5 py-3"
        >
            {previousUrl ? (
                <Button variant="outline" size="sm" asChild>
                    <Link href={previousUrl} preserveScroll>
                        Previous
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" size="sm" disabled>
                    Previous
                </Button>
            )}
            <span className="text-sm text-muted-foreground">
                Page {currentPage} of {lastPage}
            </span>
            {nextUrl ? (
                <Button variant="outline" size="sm" asChild>
                    <Link href={nextUrl} preserveScroll>
                        Next
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" size="sm" disabled>
                    Next
                </Button>
            )}
        </nav>
    );
}
