import type { FormEvent, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { useMediaQuery } from '@/hooks/use-media-query';
import { useReturnFocus } from '@/hooks/use-return-focus';
import { t } from '@/lib/i18n';

type FormModalProps = {
    open: boolean;
    title: string;
    description: string;
    submitLabel: string;
    cancelLabel?: string;
    /** False when the work cannot go on without this form: only its buttons close it. */
    dismissible?: boolean;
    /** For forms that are only complete after another step, such as loading. */
    submitDisabled?: boolean;
    /** Whether there are unsaved changes to warn about before closing. */
    isDirty: boolean;
    processing: boolean;
    onSubmit: () => void;
    onClose: () => void;
    children: ReactNode;
};

/**
 * The shared add/edit form shell: a centred dialog, or a bottom sheet on phones.
 */
export function FormModal({
    open,
    title,
    description,
    submitLabel,
    cancelLabel = t('Cancel'),
    dismissible = true,
    submitDisabled = false,
    isDirty,
    processing,
    onSubmit,
    onClose,
    children,
}: FormModalProps) {
    const isPhone = useMediaQuery('(max-width: 639px)');
    const returnFocus = useReturnFocus();
    const [confirmingDiscard, setConfirmingDiscard] = useState(false);
    const formRef = useRef<HTMLFormElement>(null);

    // The submit button loses focus while it is disabled, so after a rejected
    // save move to the first field that needs attention.
    useEffect(() => {
        if (!processing) {
            formRef.current
                ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                ?.focus();
        }
    }, [processing]);

    function requestClose() {
        if (processing) {
            return;
        }

        if (isDirty) {
            setConfirmingDiscard(true);
        } else {
            onClose();
        }
    }

    const Root = isPhone ? Sheet : Dialog;
    const Title = isPhone ? SheetTitle : DialogTitle;
    const Description = isPhone ? SheetDescription : DialogDescription;

    const body = (
        <form
            ref={formRef}
            onSubmit={(event: FormEvent<HTMLFormElement>) => {
                event.preventDefault();
                onSubmit();
            }}
            className="flex min-h-0 flex-col"
        >
            <div className="space-y-1 border-b px-5 py-4 pr-14 sm:px-6">
                <Title className="text-lg leading-tight font-semibold">
                    {title}
                </Title>
                <Description>{description}</Description>
            </div>
            <div className="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                {children}
            </div>
            <div className="flex gap-3 border-t px-5 py-4 max-sm:*:flex-1 sm:justify-end sm:px-6">
                <Button
                    type="button"
                    variant="outline"
                    onClick={requestClose}
                    disabled={processing}
                >
                    {cancelLabel}
                </Button>
                <Button type="submit" disabled={processing || submitDisabled}>
                    {processing && <Spinner />}
                    {submitLabel}
                </Button>
            </div>
        </form>
    );

    return (
        <>
            <Root
                open={open}
                onOpenChange={(next) => {
                    if (!next && dismissible) {
                        requestClose();
                    }
                }}
            >
                {isPhone ? (
                    <SheetContent
                        side="bottom"
                        dismissible={dismissible}
                        className="max-h-[92dvh] gap-0 rounded-t-2xl bg-card"
                        {...returnFocus}
                    >
                        {body}
                    </SheetContent>
                ) : (
                    <DialogContent
                        dismissible={dismissible}
                        className="flex max-h-[90dvh] flex-col gap-0 rounded-2xl bg-card p-0 sm:max-w-xl"
                        {...returnFocus}
                    >
                        {body}
                    </DialogContent>
                )}
            </Root>

            <ConfirmDialog
                open={confirmingDiscard}
                title={t('Discard unsaved changes?')}
                description={t(
                    'What you entered in this form has not been saved.',
                )}
                confirmLabel={t('Discard')}
                cancelLabel={t('Keep editing')}
                onConfirm={() => {
                    setConfirmingDiscard(false);
                    onClose();
                }}
                onClose={() => setConfirmingDiscard(false)}
            />
        </>
    );
}
