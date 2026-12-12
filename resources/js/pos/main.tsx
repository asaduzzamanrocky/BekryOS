import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import PosApp from '@/pos/pos-app';
import '../../css/app.css';

const rootElement = document.getElementById('pos-root');

if (!rootElement) {
    throw new Error('POS root element is missing.');
}

createRoot(rootElement).render(
    <StrictMode>
        <PosApp />
    </StrictMode>,
);
