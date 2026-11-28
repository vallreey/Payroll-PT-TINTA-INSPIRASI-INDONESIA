import os from 'node:os';
import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

const findNetworkHost = () => {
    const addresses = Object.entries(os.networkInterfaces())
        .flatMap(([name, networkAddresses]) => (networkAddresses ?? []).map((address) => ({ name, ...address })))
        .filter(({ address, family, internal }) => (
            family === 'IPv4'
            && ! internal
            && ! address.startsWith('169.254.')
        ));

    return addresses.find(({ name }) => /wi-?fi|wireless|wlan/i.test(name))?.address
        ?? addresses.find(({ name }) => /^(en|eth)/i.test(name))?.address
        ?? addresses[0]?.address
        ?? '127.0.0.1';
};

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), ['APP_URL', 'VITE_']);
    const appUrl = new URL(env.APP_URL ?? 'http://127.0.0.1');
    const appHost = appUrl.hostname;
    const isLoopbackHost = ['localhost', '127.0.0.1', '::1', '[::1]'].includes(appHost);
    const devServerHost = env.VITE_DEV_SERVER_HOST
        ?? (isLoopbackHost ? findNetworkHost() : appHost);
    const networkAppUrl = new URL(appUrl);
    networkAppUrl.hostname = devServerHost;

    return {
        plugins: [
            tailwindcss(),
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/tracking.js'],
                refresh: true,
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600],
                    }),
                ],
            }),
        ],
        server: {
            host: '0.0.0.0',
            origin: `http://${devServerHost}:5173`,
            cors: {
                origin: [...new Set([appUrl.origin, networkAppUrl.origin])],
            },
            hmr: {
                host: devServerHost,
            },
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
