import { useForm } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/categories';

type Props = {
    open: boolean;
    category: { id: number; name: string } | null;
    onClose: () => void;
};

export function CategoryFormModal({ open, category, onClose }: Props) {
    const form = useForm({ name: category?.name ?? '' });

    function submit() {
        form.submit(category ? update(category.id) : store(), {
            preserveScroll: true,
            preserveState: true,
            only: ['categories'],
            onSuccess: onClose,
        });
    }

    return (
        <FormModal
            open={open}
            title={category ? 'Edit category' : 'Add category'}
            description="Categories group products in the catalog and the POS."
            submitLabel={category ? 'Save changes' : 'Add category'}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <FormField
                id="category-name"
                label="Category name"
                error={form.errors.name}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        maxLength={100}
                        required
                    />
                )}
            </FormField>
        </FormModal>
    );
}
