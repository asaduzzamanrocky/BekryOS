import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { configureI18n, currentLocale } from '@/lib/i18n';
import { configureSound } from '@/lib/sound';

const appName = import.meta.env.VITE_APP_NAME || 'BakeryOS';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app, { page }) {
        configureI18n({
            locale: page.props.locale,
            messages: page.props.translations ?? {},
            banglaDigits: page.props.banglaDigits,
        });

        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: 'var(--primary)',
    },
});

// Signing in can bring a different saved language than the login page had.
if (typeof window !== 'undefined') {
    let soundOwner: number | undefined;

    router.on('navigate', ({ detail }) => {
        const { auth, preferences } = detail.page.props;

        // Only when someone signs in: later pages can come from the prefetch cache
        // and still carry a choice that was changed since.
        if (preferences && auth.user && auth.user.id !== soundOwner) {
            soundOwner = auth.user.id;
            configureSound({
                enabled: preferences.sound_enabled,
                volume: preferences.sound_volume,
            });
        }

        if (detail.page.props.locale !== currentLocale()) {
            window.location.reload();
        }
    });
}

// This will set light / dark mode on load...
initializeTheme();
