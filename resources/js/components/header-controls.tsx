import { Moon, Sun, Volume2, VolumeX } from 'lucide-react';
import type { ReactNode } from 'react';
import { LanguageSwitcher } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';
import { savePreferences } from '@/lib/preferences';
import { configureSound, playClick, useSound } from '@/lib/sound';

/** Language, theme and sound: the same in the office and at the POS. */
export function HeaderControls() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const sound = useSound();
    const isDark = resolvedAppearance === 'dark';

    function toggleTheme() {
        const theme = isDark ? 'light' : 'dark';
        updateAppearance(theme);
        void savePreferences({ theme });
    }

    async function toggleSound() {
        const enabled = !sound.enabled;
        configureSound({ enabled });
        playClick();

        if (!(await savePreferences({ sound_enabled: enabled }))) {
            configureSound({ enabled: !enabled });
        }
    }

    return (
        <>
            <LanguageSwitcher compact />
            <IconButton
                label={
                    isDark ? t('Use the light theme') : t('Use the dark theme')
                }
                onClick={toggleTheme}
            >
                {isDark ? (
                    <Sun aria-hidden="true" />
                ) : (
                    <Moon aria-hidden="true" />
                )}
            </IconButton>
            <IconButton
                label={
                    sound.enabled ? t('Turn sounds off') : t('Turn sounds on')
                }
                onClick={() => void toggleSound()}
            >
                {sound.enabled ? (
                    <Volume2 aria-hidden="true" />
                ) : (
                    <VolumeX aria-hidden="true" />
                )}
            </IconButton>
        </>
    );
}

function IconButton({
    label,
    onClick,
    children,
}: {
    label: string;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={label}
                    onClick={onClick}
                    className="size-11 shrink-0"
                >
                    {children}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}
