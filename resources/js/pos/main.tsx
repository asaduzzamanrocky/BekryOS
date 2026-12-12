import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import PosApp from '@/pos/pos-app';
import '../../css/app.css';

const rootElement = document.getElementById('pos-root');

if (!rootElement) {
    throw new Error('POS root element is missing.');
}

initializeTheme();

createRoot(rootElement).render(
    <StrictMode>
        <TooltipProvider>
            <PosApp />
            <Toaster />
        </TooltipProvider>
    </StrictMode>,
);
