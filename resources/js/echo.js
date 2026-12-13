import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

// Flash messages and form feedback also work without a realtime provider.
const key = import.meta.env.VITE_PUSHER_APP_KEY;
const cluster = import.meta.env.VITE_PUSHER_APP_CLUSTER;
if (key && cluster) {
    window.Echo = new Echo({ broadcaster: 'pusher', key, cluster, forceTLS: true });
}
