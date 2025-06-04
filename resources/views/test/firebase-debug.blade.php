<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firebase Debug Test</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .debug-section {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin: 10px 0;
        }
        .debug-section h3 {
            margin-top: 0;
            color: #333;
        }
        .button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        .button:hover {
            background: #0056b3;
        }
        .error { color: #dc3545; }
        .success { color: #28a745; }
        .warning { color: #ffc107; }
        .info { color: #17a2b8; }
        #console-output {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            font-family: monospace;
            font-size: 12px;
            height: 200px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <h1>🔥 Firebase Debug Test</h1>
    
    <div class="debug-section">
        <h3>Step 1: Global Variables Check</h3>
        <button class="button" onclick="checkGlobals()">Check Global Variables</button>
        <div id="globals-result"></div>
    </div>
    
    <div class="debug-section">
        <h3>Step 2: Load Firebase SDK</h3>
        <button class="button" onclick="loadFirebaseSDK()">Load Firebase SDK</button>
        <div id="firebase-sdk-result"></div>
    </div>
    
    <div class="debug-section">
        <h3>Step 3: Initialize Firebase</h3>
        <button class="button" onclick="initFirebase()">Initialize Firebase</button>
        <div id="firebase-init-result"></div>
    </div>
    
    <div class="debug-section">
        <h3>Step 4: Test Functions</h3>
        <button class="button" onclick="testToast()">Test Toast</button>
        <button class="button" onclick="testPermission()">Test Permission</button>
        <button class="button" onclick="testToken()">Test FCM Token</button>
        <div id="test-result"></div>
    </div>
    
    <div class="debug-section">
        <h3>Console Output</h3>
        <div id="console-output"></div>
        <button class="button" onclick="clearConsole()">Clear Console</button>
    </div>

    <!-- Manual Firebase config -->
    <script>
        // Firebase configuration - set directly
        window.firebaseConfig = {
            apiKey: "AIzaSyCiJOnq2YIOt1uDfCJBT1JxO-WE3UZEgpo",
            authDomain: "logix-70b98.firebaseapp.com",
            projectId: "logix-70b98",
            storageBucket: "logix-70b98.appspot.com",
            messagingSenderId: "417872080027",
            appId: "1:417872080027:web:3808348a393a90dcd86a3e",
            vapidKey: "BMwdBrFtCNC_uvzLnkKujzlVusboacrh8Y6iXVuASjPFtGqbuTaRtT9OHP8tPNwPnYTMXzoSMsRLVnmtIUNcXqo"
        };

        // Notification settings
        window.firebaseSettings = {
            autoDismissDuration: 5000,
            enableSound: true,
            enableVibration: true,
            maxVisibleToasts: 3
        };

        // API endpoints
        window.firebaseEndpoints = {
            tokenStore: '/api/v2/fcm/token',
            tokenDestroy: '/api/v2/fcm/token',
            config: '/api/v2/fcm/config'
        };

        // CSRF token
        window.csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Debug console override
        const originalConsole = {
            log: console.log,
            error: console.error,
            warn: console.warn,
            info: console.info
        };

        function logToDebug(type, ...args) {
            const output = document.getElementById('console-output');
            const timestamp = new Date().toLocaleTimeString();
            const message = args.map(arg => 
                typeof arg === 'object' ? JSON.stringify(arg, null, 2) : String(arg)
            ).join(' ');
            
            output.textContent += `[${timestamp}] ${type.toUpperCase()}: ${message}\n`;
            output.scrollTop = output.scrollHeight;
            
            // Call original console method
            originalConsole[type](...args);
        }

        console.log = (...args) => logToDebug('log', ...args);
        console.error = (...args) => logToDebug('error', ...args);
        console.warn = (...args) => logToDebug('warn', ...args);
        console.info = (...args) => logToDebug('info', ...args);

        // Test functions
        function checkGlobals() {
            const result = document.getElementById('globals-result');
            const globals = {
                firebaseConfig: typeof window.firebaseConfig,
                firebaseSettings: typeof window.firebaseSettings,
                firebaseEndpoints: typeof window.firebaseEndpoints,
                csrfToken: typeof window.csrfToken,
                firebase: typeof window.firebase
            };
            
            console.log('Global variables check:', globals);
            result.innerHTML = '<pre>' + JSON.stringify(globals, null, 2) + '</pre>';
        }

        async function loadFirebaseSDK() {
            const result = document.getElementById('firebase-sdk-result');
            try {
                console.log('Loading Firebase SDK...');
                
                if (window.firebase) {
                    result.innerHTML = '<span class="success">Firebase SDK already loaded</span>';
                    return;
                }

                // Load Firebase app
                await new Promise((resolve, reject) => {
                    const script1 = document.createElement('script');
                    script1.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js';
                    script1.onload = resolve;
                    script1.onerror = () => reject(new Error('Failed to load Firebase app SDK'));
                    document.head.appendChild(script1);
                });

                // Load Firebase messaging
                await new Promise((resolve, reject) => {
                    const script2 = document.createElement('script');
                    script2.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js';
                    script2.onload = resolve;
                    script2.onerror = () => reject(new Error('Failed to load Firebase messaging SDK'));
                    document.head.appendChild(script2);
                });

                console.log('Firebase SDK loaded successfully');
                result.innerHTML = '<span class="success">Firebase SDK loaded successfully</span>';
            } catch (error) {
                console.error('Failed to load Firebase SDK:', error);
                result.innerHTML = '<span class="error">Error: ' + error.message + '</span>';
            }
        }

        async function initFirebase() {
            const result = document.getElementById('firebase-init-result');
            try {
                console.log('Initializing Firebase...');
                
                if (!window.firebase) {
                    throw new Error('Firebase SDK not loaded');
                }

                // Initialize Firebase if not already done
                if (!firebase.apps.length) {
                    window.firebaseApp = firebase.initializeApp(window.firebaseConfig);
                    console.log('Firebase app initialized');
                } else {
                    window.firebaseApp = firebase.apps[0];
                    console.log('Using existing Firebase app');
                }

                // Initialize messaging
                if (firebase.messaging.isSupported()) {
                    window.messaging = firebase.messaging();
                    console.log('Firebase messaging initialized');
                    result.innerHTML = '<span class="success">Firebase initialized successfully</span>';
                } else {
                    throw new Error('Firebase messaging not supported in this browser');
                }

            } catch (error) {
                console.error('Firebase initialization error:', error);
                result.innerHTML = '<span class="error">Error: ' + error.message + '</span>';
            }
        }

        function testToast() {
            const result = document.getElementById('test-result');
            try {
                showLocalToast('info', 'Test Toast', 'This is a test toast notification');
                result.innerHTML = '<span class="success">Toast function called</span>';
            } catch (error) {
                console.error('Toast test error:', error);
                result.innerHTML = '<span class="error">Toast Error: ' + error.message + '</span>';
            }
        }

        async function testPermission() {
            const result = document.getElementById('test-result');
            try {
                if (!window.messaging) {
                    throw new Error('Firebase messaging not initialized');
                }

                console.log('Requesting notification permission...');
                const permission = await Notification.requestPermission();
                console.log('Permission result:', permission);
                result.innerHTML = '<span class="info">Permission: ' + permission + '</span>';
            } catch (error) {
                console.error('Permission test error:', error);
                result.innerHTML = '<span class="error">Permission Error: ' + error.message + '</span>';
            }
        }

        async function testToken() {
            const result = document.getElementById('test-result');
            try {
                if (!window.messaging) {
                    throw new Error('Firebase messaging not initialized');
                }

                console.log('Getting FCM token...');
                const token = await messaging.getToken({
                    vapidKey: window.firebaseConfig?.vapidKey || 'BMwdBrFtCNC_uvzLnkKujzlVusboacrh8Y6iXVuASjPFtGqbuTaRtT9OHP8tPNwPnYTMXzoSMsRLVnmtIUNcXqo'
                });
                
                if (token) {
                    console.log('FCM token generated:', token.substring(0, 20) + '...');
                    result.innerHTML = '<span class="success">Token generated: ' + token.substring(0, 20) + '...</span>';
                } else {
                    throw new Error('No token generated');
                }
            } catch (error) {
                console.error('Token test error:', error);
                result.innerHTML = '<span class="error">Token Error: ' + error.message + '</span>';
            }
        }

        function clearConsole() {
            document.getElementById('console-output').textContent = '';
        }

        // Simple toast function
        function showLocalToast(type, title, message) {
            console.log(`Toast [${type}]: ${title} - ${message}`);
            
            // Create toast container if it doesn't exist
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                container.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 10000;
                    max-width: 400px;
                `;
                document.body.appendChild(container);
            }

            // Create toast element
            const toast = document.createElement('div');
            toast.style.cssText = `
                background: white;
                border-left: 4px solid #007bff;
                border-radius: 8px;
                padding: 16px;
                margin: 8px 0;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transform: translateX(100%);
                transition: transform 0.3s ease;
            `;
            
            toast.innerHTML = `
                <div style="font-weight: bold; margin-bottom: 4px;">${title}</div>
                <div style="color: #666; font-size: 14px;">${message}</div>
            `;

            container.appendChild(toast);

            // Animate in
            setTimeout(() => {
                toast.style.transform = 'translateX(0)';
            }, 10);

            // Auto remove
            setTimeout(() => {
                toast.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Debug page loaded');
            checkGlobals();
        });
    </script>
</body>
</html>
