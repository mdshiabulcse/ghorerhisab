import { computed, reactive } from 'vue';

const DISMISS_KEY = 'gh_install_dismissed';

function detectStandalone() {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        window.navigator.standalone === true
    );
}

function detectIos() {
    if (typeof window === 'undefined') return false;
    const ua = window.navigator.userAgent || '';
    return /iPad|iPhone|iPod/.test(ua) || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
}

const state = reactive({
    deferredPrompt: null,
    installed: detectStandalone(),
    dismissed: typeof localStorage !== 'undefined' && localStorage.getItem(DISMISS_KEY) === '1',
    ios: detectIos(),
    showIosHelp: false,
});

let booted = false;

export function bootPwaInstall() {
    if (booted || typeof window === 'undefined') return;
    booted = true;

    state.installed = detectStandalone();
    state.ios = detectIos();

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        state.deferredPrompt = event;
    });

    window.addEventListener('appinstalled', () => {
        state.deferredPrompt = null;
        state.installed = true;
        state.dismissed = true;
        localStorage.setItem(DISMISS_KEY, '1');
    });

    window.matchMedia('(display-mode: standalone)').addEventListener?.('change', (event) => {
        state.installed = event.matches || detectStandalone();
    });
}

export const canNativeInstall = computed(() => !state.installed && !!state.deferredPrompt);

export const canShowInstallCue = computed(() => {
    if (state.installed || state.dismissed) return false;
    return !!state.deferredPrompt || state.ios;
});

export function dismissInstallCue() {
    state.dismissed = true;
    state.showIosHelp = false;
    localStorage.setItem(DISMISS_KEY, '1');
}

export function openIosHelp() {
    state.showIosHelp = true;
}

export function closeIosHelp() {
    state.showIosHelp = false;
}

export async function promptInstall() {
    if (state.installed) return { outcome: 'already' };

    if (state.deferredPrompt) {
        state.deferredPrompt.prompt();
        const { outcome } = await state.deferredPrompt.userChoice;
        state.deferredPrompt = null;
        if (outcome === 'accepted') {
            state.installed = true;
            state.dismissed = true;
            localStorage.setItem(DISMISS_KEY, '1');
        }
        return { outcome };
    }

    if (state.ios) {
        state.showIosHelp = true;
        return { outcome: 'ios-help' };
    }

    // Chrome/Edge: browser may not expose the install event until criteria are met.
    window.alert(
        'Chrome মেনু (⋮) খুলে “Install app” / “অ্যাপ ইনস্টল করুন” বেছে নিন।\n\nনোট: সাইট HTTPS এ থাকতে হবে, আর একবার অনলাইনে খুলে রাখুন।',
    );
    return { outcome: 'unavailable' };
}

export function usePwaInstall() {
    return {
        state,
        canNativeInstall,
        canShowInstallCue,
        promptInstall,
        dismissInstallCue,
        openIosHelp,
        closeIosHelp,
    };
}
