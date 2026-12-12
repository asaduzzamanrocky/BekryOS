import { useSyncExternalStore } from 'react';

type SoundSettings = { enabled: boolean; volume: number };
type Note = { at: number; length: number; from: number; to: number };

let settings: SoundSettings = { enabled: true, volume: 40 };
let context: AudioContext | null = null;
let playing: { gain: GainNode; tones: OscillatorNode[] } | null = null;
const listeners = new Set<() => void>();

export function configureSound(changes: Partial<SoundSettings>): void {
    settings = { ...settings, ...changes };
    listeners.forEach((listener) => listener());
}

export function useSound(): SoundSettings {
    return useSyncExternalStore(
        (listener) => {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        () => settings,
        () => settings,
    );
}

/** A short, soft tap for menus and tabs. */
export function playClick(): void {
    play(0.5, [{ at: 0, length: 0.05, from: 900, to: 500 }]);
}

/** Three rising notes after a completed sale. */
export function playSuccess(): void {
    play(0.6, [
        { at: 0, length: 0.25, from: 523, to: 523 },
        { at: 0.1, length: 0.25, from: 659, to: 659 },
        { at: 0.2, length: 0.45, from: 784, to: 784 },
    ]);
}

/** The soft brrr of a till printer, then the finished-sale notes. */
export function playPrinter(): void {
    play(0.5, [
        ...Array.from({ length: 22 }, (_, index) => ({
            at: index * 0.065,
            length: 0.05,
            from: index % 2 ? 210 : 250,
            to: 180,
        })),
        { at: 1.5, length: 0.25, from: 523, to: 523 },
        { at: 1.6, length: 0.25, from: 659, to: 659 },
        { at: 1.7, length: 0.45, from: 784, to: 784 },
    ]);
}

/** The sounds are made here, so there is no file to download. */
function play(loudness: number, notes: Note[]): void {
    // Browsers only allow sound after the person has used the page.
    if (
        !settings.enabled ||
        settings.volume === 0 ||
        navigator.userActivation?.hasBeenActive === false
    ) {
        return;
    }

    try {
        context ??= new AudioContext();
        void context.resume();

        // A new sound replaces the last one, so they never pile up.
        playing?.tones.forEach((tone) => tone.stop());
        playing?.gain.disconnect();

        const gain = context.createGain();
        gain.gain.value = (settings.volume / 100) * loudness;
        gain.connect(context.destination);

        const now = context.currentTime;
        playing = {
            gain,
            tones: notes.map((note) => {
                const tone = context!.createOscillator();
                const fade = context!.createGain();
                const start = now + note.at;
                const end = start + note.length;

                tone.frequency.setValueAtTime(note.from, start);
                tone.frequency.exponentialRampToValueAtTime(note.to, end);
                fade.gain.setValueAtTime(0.0001, start);
                fade.gain.exponentialRampToValueAtTime(1, start + 0.01);
                fade.gain.exponentialRampToValueAtTime(0.0001, end);
                tone.connect(fade).connect(gain);
                tone.start(start);
                tone.stop(end);

                return tone;
            }),
        };
    } catch {
        // Sound is only an extra. Without it everything still works.
    }
}
