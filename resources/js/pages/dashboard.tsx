import { Head } from '@inertiajs/react';
import { ChartNoAxesCombined, Package, ReceiptText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';

export default function Dashboard() {
    return (
        <>
            <Head title="Dashboard" />
            <main className="space-y-8 p-4 md:p-8">
                <PageHeader
                    title="Dashboard"
                    description="A clear view of today's activity for your active branch."
                />

                <section
                    aria-label="Today's performance"
                    className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <StatCard
                        title="Today's sales"
                        value={<MoneyText amountPaisa={0} />}
                        description="No sales recorded yet"
                        icon={ChartNoAxesCombined}
                    />
                    <StatCard
                        title="Sales today"
                        value="0"
                        description="Checkout activity for this branch"
                        icon={ReceiptText}
                    />
                    <StatCard
                        title="Top products"
                        value="—"
                        description="Product activity will appear here"
                        icon={Package}
                    />
                </section>

                <section className="grid gap-4 xl:grid-cols-5">
                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Sales overview
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <EmptyState
                                title="No sales yet"
                                description="When the first checkout is recorded, your branch sales activity will appear here."
                                icon={ChartNoAxesCombined}
                                className="min-h-64"
                            />
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Top products
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <EmptyState
                                title="Nothing to rank yet"
                                description="Products will be ranked after sales are recorded."
                                icon={Package}
                                className="min-h-64"
                            />
                        </CardContent>
                    </Card>
                </section>

                <Card className="rounded-2xl border-border/70 shadow-sm">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Recent sales
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <EmptyState
                            title="Your first sale will show up here"
                            description="Recent receipts for the active branch will be listed here."
                            icon={ReceiptText}
                            className="min-h-48"
                        />
                    </CardContent>
                </Card>
            </main>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
