import { Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';

type RowActionsProps = {
    name: string;
    onEdit: () => void;
    onDelete: () => void;
};

export function RowActions({ name, onEdit, onDelete }: RowActionsProps) {
    return (
        <div className="flex justify-end gap-1">
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Edit ${name}`}
                onClick={onEdit}
            >
                <Pencil aria-hidden="true" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Delete ${name}`}
                onClick={onDelete}
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </div>
    );
}
