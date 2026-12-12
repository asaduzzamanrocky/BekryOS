import { Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

type RowActionsProps = {
    name: string;
    onEdit: () => void;
    /** Leave out when the row cannot be removed. */
    onDelete?: () => void;
};

export function RowActions({ name, onEdit, onDelete }: RowActionsProps) {
    return (
        <div className="flex justify-end gap-1">
            <Button
                variant="ghost"
                size="icon"
                aria-label={t('Edit :name', { name })}
                onClick={onEdit}
            >
                <Pencil aria-hidden="true" />
            </Button>
            {onDelete && (
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={t('Delete :name', { name })}
                    onClick={onDelete}
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            )}
        </div>
    );
}
