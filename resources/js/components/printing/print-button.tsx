import { useState } from 'react';
import type { ComponentProps } from 'react';
import { PrintDialog } from '@/components/printing/print-dialog';
import { Button } from '@/components/ui/button';

/** A button that opens one receipt or report in a popup. */
export function PrintButton({
    url,
    title,
    description,
    marksCopies,
    ...button
}: Pick<
    ComponentProps<typeof PrintDialog>,
    'url' | 'description' | 'marksCopies'
> & { title: string } & Omit<ComponentProps<typeof Button>, 'title'>) {
    // Stays mounted after the first opening, so that it can animate out.
    const [state, setState] = useState<{ key: number; open: boolean }>();

    return (
        <>
            <Button
                {...button}
                type="button"
                onClick={() =>
                    setState((current) => ({
                        key: (current?.key ?? 0) + 1,
                        open: true,
                    }))
                }
            />
            {state && (
                <PrintDialog
                    key={state.key}
                    open={state.open}
                    url={url}
                    title={title}
                    description={description}
                    marksCopies={marksCopies}
                    onClose={() => setState({ ...state, open: false })}
                />
            )}
        </>
    );
}
