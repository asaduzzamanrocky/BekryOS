import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    category: { id: number; name: string } | null;
};

export default function CategoryForm({ category }: Props) {
    const form = useForm({ name: category?.name ?? '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (category) {
            form.put(`/categories/${category.id}`);
        } else {
            form.post('/categories');
        }
    }

    return (
        <>
            <Head title={category ? 'Edit category' : 'New category'} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={category ? 'Edit category' : 'New category'}
                    description="Keep your product catalog easy to browse."
                />
                <Card className="max-w-2xl rounded-2xl border-border/70 shadow-sm">
                    <CardContent className="p-6">
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Category name</Label>
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    maxLength={100}
                                    required
                                />
                                {form.errors.name && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.name}
                                    </p>
                                )}
                            </div>
                            <div className="flex justify-end gap-3">
                                <Button variant="outline" asChild>
                                    <Link href="/categories">Cancel</Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {category
                                        ? 'Save category'
                                        : 'Create category'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
