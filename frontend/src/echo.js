import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

let echoInstance = null;

export const initEcho = (token) => {
    if (echoInstance) {
        echoInstance.disconnect();
    }

    const authHeaders = token ? { Authorization: `Bearer ${token}` } : {};

    echoInstance = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST || 'localhost',
        wsPort: import.meta.env.VITE_REVERB_PORT || 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT || 8080,
        forceTLS: false,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: `${import.meta.env.VITE_API_URL}/broadcasting/auth`,
        auth: {
            headers: authHeaders
        }
    });

    window.Echo = echoInstance;
    return echoInstance;
};

export const getEcho = () => {
    if (!echoInstance) {
        // Fallback initialization with stored token
        const storedToken = localStorage.getItem('token');
        return initEcho(storedToken);
    }
    return echoInstance;
};
