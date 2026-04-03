import '../css/app.css';

import * as Sentry from '@sentry/vue';
import { createInertiaApp } from '@inertiajs/vue3';
import ui from '@nuxt/ui/vue-plugin';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import PageLoadingScreen from './components/shared/feedback/PageLoadingScreen.vue';
import { initializeTheme } from './composables/useAppearance';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => [h(App, props), h(PageLoadingScreen)] });

        // Initialize Sentry for production error tracking
        const sentryDsn = import.meta.env.VITE_SENTRY_DSN_PUBLIC;
        if (sentryDsn) {
            Sentry.init({
                app,
                dsn: sentryDsn,
                environment: import.meta.env.VITE_APP_ENV || 'production',
                integrations: [
                    Sentry.browserTracingIntegration(),
                    Sentry.replayIntegration({
                        maskAllText: true,
                        blockAllMedia: true,
                    }),
                    Sentry.consoleLoggingIntegration({ levels: ['warn', 'error'] }),
                ],
                // Performance monitoring - sample 20% of transactions
                tracesSampleRate: 0.2,
                // Session replay - capture 10% of sessions, 100% on error
                replaysSessionSampleRate: 0.1,
                replaysOnErrorSampleRate: 1.0,
                // Don't send PII
                sendDefaultPii: false,
                // Enable Sentry Logs for structured log collection
                enableLogs: true,
            });
        }

        app.use(plugin)
            .use(ui)
            .mount(el);
    },
    progress: false,
});

// This will set light / dark mode on page load...
initializeTheme();
