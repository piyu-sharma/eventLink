import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import ui from '@nuxt/ui/vite';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            refresh: true,
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        ui({
            inertia: true,
            theme: {
                colors: ['primary', 'secondary', 'accent', 'success', 'info', 'warning', 'error', 'neutral'],
            },
            ui: {
                colors: {
                    primary: 'primary',
                    secondary: '',
                    accent: 'accent',
                },
                button: {
                    slots: {
                        base: 'rounded-[10px]',
                        leadingIcon: '',
                        trailingIcon: '',
                    },
                    variants: {
                        variant: {
                            // secondary: '',
                            // destructive: '',
                            ghost: 'font-light',
                        },
                        color: {
                            neutral: 'text-[#323232]',
                            primary: '',
                            secondary: '',
                            accent: 'bg-accent text-white',
                            // error: '',
                        },
                        size: {
                            xs: { base: 'px-2 py-1 text-xs rounded-full' },
                            sm: { base: 'px-3 py-1.5 text-sm' },
                            md: { base: 'px-4 py-2 text-base' },
                            lg: { base: 'px-5 py-2 text-lg' },
                            xl: { base: 'px-6 py-3 text-xl' },
                            // icon: { base: '' },
                        },
                    },
                    compoundVariants: [
                        // {
                        //     variant: 'outline',
                        //     color: 'error',
                        //     class: 'ring-error-500 hover:bg-error-50'
                        // },
                    ],
                    defaultVariants: {
                        // variant: 'solid',
                        color: 'primary',
                        // size: 'md',
                    },
                },
                input: {
                    slots: {
                        base: 'rounded-lg !border !border-black bg-[#D9D9D9] text-black placeholder:text-[#777777] [:not(:placeholder-shown)]:bg-white focus:!ring-0 focus:!outline-none focus-visible:!ring-0 focus:!shadow-none focus:!border focus:!border-black',
                    },
                    variants: {
                        variant: {
                            // outline: '',
                            // soft: '',
                        },
                        color: {
                            primary: '',
                            secondary: '',
                            accent: '',
                            // error: '',
                        },
                        size: {
                            xs: { base: '' },
                            sm: { base: '' },
                            md: { base: 'px-2.5 py-1.5' },
                            lg: { base: '' },
                            xl: { base: '' },
                        },
                    },
                    compoundVariants: [],
                    defaultVariants: {},
                },
            },
        }),
    ],
    build: {
        chunkSizeWarningLimit: 1000,
        rollupOptions: {
            output: {
                manualChunks: {
                    'vendor-ui': ['@nuxt/ui/vue-plugin'],
                    'vendor-vue': ['vue', '@inertiajs/vue3', 'vue-router'],
                    'vendor-utils': ['@vueuse/core', 'dompurify', 'marked', 'html2canvas'],
                    'vendor-icons': ['lucide-vue-next', '@iconify/vue'],
                },
            },
        },
    },
    server: {
        hmr: {
            overlay: true,
        },
        watch: {
            usePolling: true,
            interval: 300,
            ignored: ['**/node_modules/**', '**/.git/**', '**/vendor/**', '**/storage/**', '**/bootstrap/cache/**'],
        },
    },
});
