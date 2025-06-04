// Firebase Cloud Messaging Service Worker
// This file must be placed in the public root to handle background notifications

// Import Firebase scripts from CDN
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js');

// Initialize Firebase (replace with your actual Firebase config)
const firebaseConfig = {
    apiKey: "AIzaSyCiJOnq2YIOt1uDfCJBT1JxO-WE3UZEgpo",
    authDomain: "logix-70b98.firebaseapp.com",
    projectId: "logix-70b98",
    storageBucket: "logix-70b98.appspot.com",
    messagingSenderId: "417872080027",
    appId: "1:417872080027:web:3808348a393a90dcd86a3e"
};

firebase.initializeApp(firebaseConfig);

// Initialize Firebase Cloud Messaging
const messaging = firebase.messaging();

// Handle background messages
messaging.onBackgroundMessage((payload) => {
    console.log('[firebase-messaging-sw.js] Received background message:', payload);

    const notificationTitle = payload.notification?.title || 'New Notification';
    const notificationOptions = {
        body: payload.notification?.body || 'You have a new notification',
        icon: '/favicon.ico',
        badge: '/favicon.ico',
        data: payload.data,
        tag: payload.data?.type || 'general',
        requireInteraction: true,
        actions: [
            {
                action: 'open',
                title: 'Open',
                icon: '/favicon.ico'
            },
            {
                action: 'dismiss',
                title: 'Dismiss'
            }
        ]
    };

    self.registration.showNotification(notificationTitle, notificationOptions);
});

// Handle notification click
self.addEventListener('notificationclick', (event) => {
    console.log('[firebase-messaging-sw.js] Notification click received:', event);

    event.notification.close();

    if (event.action === 'open' || !event.action) {
        // Open the app or navigate to specific page
        const urlToOpen = event.notification.data?.url || '/';

        event.waitUntil(
            clients.matchAll({
                type: 'window',
                includeUncontrolled: true
            }).then((clientList) => {
                // Check if a window/tab is already open
                for (const client of clientList) {
                    if (client.url.includes(self.location.origin) && 'focus' in client) {
                        return client.focus();
                    }
                }

                // If no window is open, open a new one
                if (clients.openWindow) {
                    return clients.openWindow(urlToOpen);
                }
            })
        );
    }
});
