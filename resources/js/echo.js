let echoPromise = null;

/**
 * Muat dan inisialisasi Laravel Echo + Pusher secara on-demand hanya di halaman yang memerlukan WebSocket.
 */
export function ensureEcho() {
    if (typeof window === 'undefined') {
        return Promise.resolve(null);
    }
    if (window.Echo) {
        return Promise.resolve(window.Echo);
    }
    if (!echoPromise) {
        echoPromise = Promise.all([
            import('laravel-echo'),
            import('pusher-js'),
        ])
            .then(([{ default: Echo }, { default: Pusher }]) => {
                window.Pusher = Pusher;
                window.Echo = new Echo({
                    broadcaster: 'reverb',
                    key: import.meta.env.VITE_REVERB_APP_KEY,
                    wsHost: window.location.hostname,
                    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
                    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
                    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
                    enabledTransports: ['ws', 'wss'],
                });
                return window.Echo;
            })
            .catch(() => null);
    }
    return echoPromise;
}
