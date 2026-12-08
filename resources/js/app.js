import '../css/app.css';
import './bootstrap';

import { bootNoteReminders } from '@/apps/bootReminders';
import FlashToast from '@/Components/gh/FlashToast.vue';
import { bootOfflineSync } from '@/offline/sync';
import { bootPwaInstall } from '@/pwa/install';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = 'ঘরের হিসাব';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({
            render() {
                return [h(App, props), h(FlashToast)];
            },
        })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);

        bootPwaInstall();

        if (props.initialPage?.props?.auth?.user) {
            bootOfflineSync();
            bootNoteReminders(props.initialPage.props.auth.user.id);
        }

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }

        return vueApp;
    },
    progress: {
        color: '#F2B544',
    },
});
