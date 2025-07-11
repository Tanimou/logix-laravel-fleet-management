// Firebase configuration and FCM integration
// Global variables
let firebaseApp = null;
let messaging = null;
let fcmToken = null;

// Ensure DOM is loaded before initializing
document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM loaded, setting up Firebase globals...');

    // Make functions globally available
    window.initializeFirebase = initializeFirebase;
    window.requestPermission = requestPermission;
    window.getFCMToken = getFCMToken;
    window.registerToken = registerToken;
    window.checkFCMStatus = checkFCMStatus;
    window.setupFCMComplete = setupFCMComplete;
    window.checkAuthenticationStatus = checkAuthenticationStatus;
    window.showLocalToast = showLocalToast;
    window.sendTestNotification = sendTestNotification;

    console.log('Global functions assigned:', {
        initializeFirebase: typeof window.initializeFirebase,
        requestPermission: typeof window.requestPermission,
        getFCMToken: typeof window.getFCMToken,
        registerToken: typeof window.registerToken,
        checkFCMStatus: typeof window.checkFCMStatus,
        setupFCMComplete: typeof window.setupFCMComplete,
        showLocalToast: typeof window.showLocalToast,
        sendTestNotification: typeof window.sendTestNotification
    });
});

// Initialize Firebase
async function initializeFirebase() {
    try {
        console.log('Initializing Firebase...');

        // Load Firebase SDK if not already loaded
        if (!window.firebase) {
            await loadFirebaseSDK();
        }

        // Get config from global variables set by Blade template
        const config = {
            apiKey: window.firebaseConfig?.apiKey || "AIzaSyCiJOnq2YIOt1uDfCJBT1JxO-WE3UZEgpo",
            authDomain: window.firebaseConfig?.authDomain || "logix-70b98.firebaseapp.com",
            projectId: window.firebaseConfig?.projectId || "logix-70b98",
            storageBucket: window.firebaseConfig?.storageBucket || "logix-70b98.appspot.com",
            messagingSenderId: window.firebaseConfig?.messagingSenderId || "417872080027",
            appId: window.firebaseConfig?.appId || "1:417872080027:web:3808348a393a90dcd86a3e"
        };

        console.log('Firebase config:', config);

        // Initialize Firebase if not already done
        if (!firebase.apps.length) {
            firebaseApp = firebase.initializeApp(config);
            console.log('Firebase app initialized');
        } else {
            firebaseApp = firebase.apps[0];
            console.log('Using existing Firebase app');
        }

        // Initialize messaging
        if (firebase.messaging.isSupported()) {
            messaging = firebase.messaging();
            console.log('Firebase messaging initialized');

            // Register service worker
            await registerServiceWorker();

            // Setup message handlers
            setupMessageHandlers();

            window.firebaseApp = firebaseApp;
            window.messaging = messaging;

            return true;
        } else {
            throw new Error('Firebase messaging not supported in this browser');
        }
    } catch (error) {
        console.error('Firebase initialization error:', error);
        throw error;
    }
}

// Load Firebase SDK
async function loadFirebaseSDK() {
    return new Promise((resolve, reject) => {
        if (window.firebase) {
            resolve();
            return;
        }

        // Load Firebase app
        const script1 = document.createElement('script');
        script1.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js';
        script1.onload = () => {
            // Load Firebase messaging
            const script2 = document.createElement('script');
            script2.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js';
            script2.onload = () => {
                console.log('Firebase SDK loaded');
                resolve();
            };
            script2.onerror = () => reject(new Error('Failed to load Firebase messaging SDK'));
            document.head.appendChild(script2);
        };
        script1.onerror = () => reject(new Error('Failed to load Firebase app SDK'));
        document.head.appendChild(script1);
    });
}

// Register service worker
async function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        try {
            const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
            console.log('Service Worker registered successfully:', registration);
            return registration;
        } catch (error) {
            console.error('Service Worker registration failed:', error);
            throw error;
        }
    } else {
        throw new Error('Service Worker not supported');
    }
}

// Setup message handlers
function setupMessageHandlers() {
    if (!messaging) return;

    // Handle foreground messages
    messaging.onMessage((payload) => {
        console.log('Foreground message received:', payload);

        const title = payload.notification?.title || 'New Notification';
        const body = payload.notification?.body || 'You have a new notification';
        const type = payload.data?.type || 'info';

        //showLocalToast(type, title, body);
    });

    // Handle token refresh - Firebase v9+ uses different approach
    // Token refresh is handled automatically by the SDK
    // We can check for token changes manually if needed
    console.log('Message handlers setup complete - token refresh handled automatically by Firebase SDK');

    // Optional: Set up periodic token check (uncomment if needed)
    // setInterval(async () => {
    //     try {
    //         const currentToken = await messaging.getToken({
    //             vapidKey: window.firebaseConfig?.vapidKey || 'BMwdBrFtCNC_uvzLnkKujzlVusboacrh8Y6iXVuASjPFtGqbuTaRtT9OHP8tPNwPnYTMXzoSMsRLVnmtIUNcXqo'
    //         });
    //         if (currentToken && currentToken !== fcmToken) {
    //             console.log('FCM token changed:', currentToken);
    //             fcmToken = currentToken;
    //             // Re-register with backend if needed
    //             // registerToken();
    //         }
    //     } catch (error) {
    //         console.log('Token check failed:', error);
    //     }
    // }, 60000); // Check every minute
}

// Request notification permission
async function requestPermission() {
    try {
        console.log('Requesting notification permission...');

        if (!('Notification' in window)) {
            throw new Error('This browser does not support notifications');
        }

        const permission = await Notification.requestPermission();
        console.log('Permission result:', permission);

        if (permission === 'granted') {
            console.log('Notification permission granted');
            return true;
        } else {
            throw new Error(`Notification permission ${permission}`);
        }
    } catch (error) {
        console.error('Permission request failed:', error);
        throw error;
    }
}

// Get FCM token
async function getFCMToken() {
    try {
        if (!messaging) {
            throw new Error('Firebase messaging not initialized');
        }

        console.log('Getting FCM token...');
        console.log("window", window)
        console.log("window firebase config", window.firebaseConfig)
        const token = await messaging.getToken({
            vapidKey: window.firebaseConfig?.vapidKey || 'BMwdBrFtCNC_uvzLnkKujzlVusboacrh8Y6iXVuASjPFtGqbuTaRtT9OHP8tPNwPnYTMXzoSMsRLVnmtIUNcXqo'
        });

        if (token) {
            console.log('FCM token received:', token);
            fcmToken = token;

            // Update UI
            const tokenDisplay = document.getElementById('tokenDisplay');
            if (tokenDisplay) {
                tokenDisplay.textContent = token;
            }

            return token;
        } else {
            throw new Error('No registration token available');
        }
    } catch (error) {
        console.error('FCM token generation failed:', error);
        throw error;
    }
}

// Register FCM token with backend using unified endpoint
async function registerToken() {
    try {
        if (!fcmToken) {
            throw new Error('No FCM token available');
        }

        console.log('Registering FCM token with backend...');

        // Check authentication status first
        const authCheck = await checkAuthenticationStatus();
        if (!authCheck.authenticated) {
            throw new Error(`Please login to ${authCheck.panel || 'a'} panel to register FCM token`);
        }

        if (!authCheck.supports_fcm) {
            throw new Error('FCM tokens not supported for your user type');
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // Use main FCM endpoint that now handles both user types intelligently
        const response = await fetch('/fcm/token', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                fcm_token: fcmToken,
                device_info: {
                    platform: 'web',
                    user_agent: navigator.userAgent,
                    panel: authCheck.panel || 'unknown'
                }
            })
        });

        const result = await response.json();

        if (!response.ok) {
            if (response.status === 401) {
                throw new Error(`Authentication required - please login to ${authCheck.panel || 'appropriate'} panel`);
            }
            if (response.status === 419) {
                throw new Error('CSRF token expired - please refresh the page');
            }
            throw new Error(result.message || `Registration failed with status ${response.status}`);
        }

        console.log('Token registration successful:', result);
        console.log(`Registered for ${result.data?.panel || 'unknown'} panel`);
        //showLocalToast('success', 'Success!', result.message);

        // Update token display
        const tokenDisplay = document.getElementById('fcm-token-display');
        if (tokenDisplay) {
            tokenDisplay.value = fcmToken;
        }

        return result;
    } catch (error) {
        console.error('Token registration failed:', error);
        //showLocalToast('error', 'Registration Failed', error.message);
        throw error;
    }
}

async function checkAuthenticationStatus() {
    try {
        const response = await fetch('/fcm/auth-check', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        if (response.ok) {
            const result = await response.json();
            console.log('Auth status:', result);

            // Log additional panel information
            if (result.authenticated) {
                console.log(`Authenticated as ${result.user_type} in ${result.panel} panel (Guard: ${result.guard})`);
            } else {
                console.log('No authentication found in any panel');
            }

            return result;
        }

        return { authenticated: false, panel: null };
    } catch (error) {
        console.error('Auth check failed:', error);
        return { authenticated: false, panel: null };
    }
}
// Check FCM status
async function checkFCMStatus() {
    try {
        if (!messaging) {
            throw new Error('Firebase messaging not initialized');
        }

        const token = await messaging.getToken();

        if (token) {
            console.log('FCM token is valid:', token);
            return true;
        } else {
            console.log('FCM token is not valid');
            return false;
        }
    } catch (error) {
        console.error('FCM status check failed:', error);
        throw error;
    }
}

// Check FCM status with backend
async function checkFCMStatus() {
    try {
        console.log('Checking FCM status...');

        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || window.csrfToken;

        const response = await fetch('/api/v2/fcm/status', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        let result;
        const contentType = response.headers.get('content-type');

        if (contentType && contentType.includes('application/json')) {
            result = await response.json();
        } else {
            // Handle non-JSON response (likely HTML error page)
            const text = await response.text();
            console.error('Non-JSON response received:', text.substring(0, 200));
            throw new Error('Server returned non-JSON response. Check console for details.');
        }

        if (!response.ok) {
            throw new Error(result.message || `Status check failed with status ${response.status}`);
        }

        console.log('FCM status check successful:', result);
        return result;
    } catch (error) {
        console.error('FCM status check failed:', error);
        throw error;
    }
}

// Show local toast notification
function showLocalToast(type = 'info', title = 'Notification', message = '', duration = 5000) {
    console.log(`Showing ${type} toast: ${title} - ${message}`);

    // Create toast container if it doesn't exist
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        `;
        document.body.appendChild(container);
    }

    // Create toast element
    const toast = document.createElement('div');
    toast.style.cssText = `
        background: ${getToastColor(type)};
        color: white;
        padding: 16px;
        margin-bottom: 10px;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        font-size: 14px;
        line-height: 1.4;
        animation: slideIn 0.3s ease-out;
        cursor: pointer;
    `;

    // Add animation styles
    if (!document.getElementById('toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }

    // Toast content
    toast.innerHTML = `
        <div style="margin-right: 12px; font-size: 16px;">${getToastIcon(type)}</div>
        <div style="flex: 1;">
            <div style="font-weight: 600; margin-bottom: 4px;">${title}</div>
            <div style="opacity: 0.9;">${message}</div>
        </div>
        <div style="margin-left: 12px; font-size: 18px; opacity: 0.7; cursor: pointer;">×</div>
    `;

    // Close button functionality
    toast.querySelector('div:last-child').addEventListener('click', (e) => {
        e.stopPropagation();
        removeToast(toast);
    });

    // Auto-close functionality
    toast.addEventListener('click', () => {
        removeToast(toast);
    });

    // Add to container
    container.appendChild(toast);

    // Auto-remove after duration
    setTimeout(() => {
        removeToast(toast);
    }, duration);
}

// Remove toast with animation
function removeToast(toast) {
    toast.style.animation = 'slideOut 0.3s ease-in';
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 300);
}

// Get toast color based on type
function getToastColor(type) {
    const colors = {
        success: '#10b981',
        error: '#ef4444',
        warning: '#f59e0b',
        info: '#3b82f6'
    };
    return colors[type] || colors.info;
}

// Get toast icon based on type
function getToastIcon(type) {
    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };
    return icons[type] || icons.info;
}

// Send test notification (for testing interface)
async function sendTestNotification(type = 'manual') {
    try {
        const endpoint = '/test/notifications/send';

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                type: type,
                title: 'Test FCM Notification',
                body: `This is a test ${type} notification sent at ${new Date().toLocaleTimeString()}`,
                test_mode: true,
                fcm_token: fcmToken
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();
        console.log('Test notification sent:', result);

        //showLocalToast('success', 'Test Sent', `${type} notification sent successfully`);
        return result;
    } catch (error) {
        console.error('Failed to send test notification:', error);
        //showLocalToast('error', 'Send Failed', `Failed to send test notification: ${error.message}`);
        throw error;
    }
}

// Complete FCM setup (convenience function)
async function setupFCMComplete() {
    try {
        console.log('Starting complete FCM setup...');
        //showLocalToast('info', 'Setup Started', 'Initializing FCM setup...');

        // Step 1: Initialize Firebase
        await initializeFirebase();
        console.log('✓ Firebase initialized');

        // Step 2: Request permission
        await requestPermission();
        console.log('✓ Permission granted');

        // Step 3: Get FCM token
        const token = await getFCMToken();
        console.log('✓ FCM token obtained');

        // Step 4: Register with backend
        const result = await registerToken();
        console.log('✓ Token registered with backend');

        //showLocalToast('success', 'Setup Complete!', 'FCM notifications are now enabled');
        return { success: true, token, result };
    } catch (error) {
        console.error('Complete FCM setup failed:', error);
        //showLocalToast('error', 'Setup Failed', error.message);
        return { success: false, error: error.message };
    }
}

// Auto-initialize when page loads
document.addEventListener('DOMContentLoaded', function () {
    console.log('Firebase notifications script loaded');

    // Show initial toast to confirm script is working
    setupFCMComplete()
});

// Export for global access
window.FirebaseNotifications = {
    initializeFirebase,
    requestPermission,
    getFCMToken,
    registerToken,
    showLocalToast,
    sendTestNotification
};
