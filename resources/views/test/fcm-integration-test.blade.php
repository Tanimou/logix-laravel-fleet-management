<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCM Integration Test - Complete Verification</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    @if(auth()->guard('web')->check())
        @include('firebase.scripts')
    @else
        {{-- Load Firebase directly for non-authenticated testing --}}
        <script>
            
            // Firebase configuration - set directly for testing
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
            window.fcmEndpoints = {
    store: '{{ route("fcm.store") }}',
    config: '{{ route("fcm.config") }}'
};

            // CSRF token
            window.csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        </script>
        
        {{-- Load Firebase notification manager --}}
        <script src="{{ asset('js/firebase-notifications-fixed.js') }}" defer></script>
        
        {{-- Toast notification styles --}}
        <style>
            .firebase-toast-container {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 400px;
                pointer-events: none;
            }

            .firebase-toast {
                background: white;
                border-left: 4px solid #3b82f6;
                border-radius: 12px;
                padding: 16px 20px;
                margin: 8px 0;
                box-shadow: 0 8px 32px rgba(0,0,0,0.1);
                transform: translateX(100%);
                transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                pointer-events: auto;
                min-width: 300px;
                border: 1px solid #e2e8f0;
            }

            .firebase-toast.show {
                transform: translateX(0);
            }

            .firebase-toast .toast-header {
                display: flex;
                align-items: center;
                margin-bottom: 8px;
                font-weight: 600;
                font-size: 15px;
            }

            .firebase-toast .toast-body {
                color: #64748b;
                font-size: 14px;
                line-height: 1.5;
            }

            .firebase-toast .toast-icon {
                margin-right: 10px;
                font-size: 18px;
            }

            .firebase-toast.success { border-left-color: #10b981; }
            .firebase-toast.error { border-left-color: #ef4444; }
            .firebase-toast.warning { border-left-color: #f59e0b; }
            .firebase-toast.info { border-left-color: #3b82f6; }
        </style>
    @endif
    
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
        }
        .test-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
        }
        .test-section h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        .button {
            background: #007bff;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            margin: 8px 5px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .button:hover:not(:disabled) {
            background: #0056b3;
            transform: translateY(-1px);
        }
        .button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        .button.success { background: #28a745; }
        .button.warning { background: #ffc107; color: #000; }
        .button.danger { background: #dc3545; }
        
        .status {
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            font-weight: 500;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .status.info {
            background: #cce7ff;
            color: #004085;
            border: 1px solid #b3d7ff;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .token-display {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            word-break: break-all;
            max-height: 100px;
            overflow-y: auto;
        }
        
        .test-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .test-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .log-container {
            background: #1a1a1a;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            padding: 15px;
            border-radius: 6px;
            max-height: 300px;
            overflow-y: auto;
            font-size: 12px;
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #e0e0e0;
            border-radius: 3px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #007bff, #0056b3);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .step-indicator {
            display: inline-block;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ccc;
            color: white;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .step-indicator.active { 
            background: #007bff; 
            border-color: #0056b3;
            animation: pulse 1.5s infinite;
        }
        .step-indicator.success { 
            background: #28a745; 
            border-color: #1e7e34;
            transform: scale(1.1);
        }
        .step-indicator.error { 
            background: #dc3545; 
            border-color: #c82333;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-2px); }
            75% { transform: translateX(2px); }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔔 Firebase Cloud Messaging Integration Test</h1>
        <p>Complete verification of FCM token registration, push notifications, and toast popups</p>
        @if(auth()->check())
            <p style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 6px; margin-top: 10px;">
                ✅ Authenticated as: {{ auth()->user()->name ?? 'User' }}
            </p>
        @else
            <p style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 6px; margin-top: 10px;">
                ⚠️ Testing without authentication (Firebase config loaded directly)
            </p>
        @endif
    </div>

    <!-- Test Progress -->
    <div class="test-section">
        <h3>📊 Test Progress</h3>
        <div class="progress-bar">
            <div class="progress-fill" id="progressFill"></div>
        </div>
        <div id="testSteps">
            <div><span class="step-indicator" id="step1">1</span>Firebase SDK Initialization</div>
            <div><span class="step-indicator" id="step2">2</span>Permission Request</div>
            <div><span class="step-indicator" id="step3">3</span>FCM Token Generation</div>
            <div><span class="step-indicator" id="step4">4</span>Token Registration with Backend</div>
            <div><span class="step-indicator" id="step5">5</span>Foreground Notification Test</div>
            <div><span class="step-indicator" id="step6">6</span>Background Notification Test</div>
        </div>
        <button class="button" onclick="testProgressIndicators()" style="margin-top: 10px;">🎯 Test Progress Indicators</button>
    </div>

    <div class="test-grid">
        <!-- Firebase Status -->
        <div class="test-section">
            <h3>🔥 Firebase Status</h3>
            <div id="firebaseStatus" class="status info">Initializing Firebase...</div>
            <button class="button" onclick="initializeFirebaseEnhanced()">🚀 Enhanced Initialize</button>
            <button class="button" onclick="initializeFirebase()">🔥 Initialize Firebase</button>
            <button class="button" onclick="requestPermission()">🔔 Request Permission</button>
            <button class="button" onclick="getFCMToken()">🎯 Generate Token</button>
            <button class="button" onclick="debugFirebaseConfig()" style="background: #6c757d;">🔍 Debug Config</button>
            
            <h4>FCM Token:</h4>
            <div id="tokenDisplay" class="token-display">Token will appear here...</div>
            <button class="button" onclick="copyToken()">📋 Copy Token</button>
            <button class="button success" onclick="registerToken()">💾 Register with Backend</button>
        </div>

        <!-- Test Controls -->
        <div class="test-section">
            <h3>🧪 Notification Tests</h3>
            
            <h4>Frontend Toast Tests:</h4>
            <button class="button" onclick="testLocalToast('success', 'Test Success', 'This is a success toast!')">✅ Success Toast</button>
            <button class="button warning" onclick="testLocalToast('warning', 'Test Warning', 'This is a warning toast!')">⚠️ Warning Toast</button>
            <button class="button danger" onclick="testLocalToast('error', 'Test Error', 'This is an error toast!')">❌ Error Toast</button>
            <button class="button" onclick="testLocalToast('info', 'Test Info', 'This is an info toast!')">ℹ️ Info Toast</button>
            
            <h4>FCM Push Tests:</h4>
            <button class="button" onclick="sendTestNotification('simple')">📱 Simple Push</button>
            <button class="button" onclick="sendTestNotification('rich')">🎨 Rich Push</button>
            <button class="button" onclick="sendTestNotification('action')">⚡ Action Push</button>
            <button class="button" onclick="sendTestNotification('background')">🌙 Background Test</button>
        </div>
    </div>

    <!-- System Information -->
    <div class="test-section">
        <h3>💻 System Information</h3>
        <div id="systemInfo" class="status info">
            <strong>Browser:</strong> <span id="browserInfo">Detecting...</span><br>
            <strong>Service Worker:</strong> <span id="swStatus">Checking...</span><br>
            <strong>Notification Support:</strong> <span id="notificationSupport">Checking...</span><br>
            <strong>FCM Support:</strong> <span id="fcmSupport">Checking...</span>
        </div>
    </div>

    <!-- Test Log -->
    <div class="test-section">
        <h3>📝 Test Log</h3>
        <div id="testLog" class="log-container">
            [INFO] FCM Integration Test initialized...<br>
        </div>
        <button class="button" onclick="clearLog()">🗑️ Clear Log</button>
        <button class="button" onclick="downloadLog()">💾 Download Log</button>
    </div>

    <script>
        // Global test state
        let currentStep = 0;
        let testToken = null;
        let testStartTime = Date.now();
        
        // Logging function
        function log(level, message) {
            const timestamp = new Date().toLocaleTimeString();
            const logElement = document.getElementById('testLog');
            const color = {
                'INFO': '#00ff00',
                'SUCCESS': '#00ff00',
                'WARNING': '#ffff00',
                'ERROR': '#ff4444'
            }[level] || '#00ff00';
            
            logElement.innerHTML += `<span style="color: ${color}">[${level}] ${timestamp}: ${message}</span><br>`;
            logElement.scrollTop = logElement.scrollHeight;
            console.log(`[FCM-TEST] [${level}] ${message}`);
        }

        // Progress tracking
        function updateProgress(step, status = 'active') {
            log('INFO', `Updating progress: Step ${step} to ${status}`);
            
            // Update step indicator
            const stepElement = document.getElementById(`step${step}`);
            if (stepElement) {
                // Remove all existing status classes first
                stepElement.classList.remove('active', 'success', 'error');
                stepElement.classList.add(status);
                log('SUCCESS', `Step ${step} indicator updated to ${status}`);
                
                // Debug: log current classes
                log('INFO', `Step ${step} classes: ${stepElement.className}`);
            } else {
                log('ERROR', `Step element step${step} not found`);
            }
            
            // Update progress bar based on completed steps
            const progressFill = document.getElementById('progressFill');
            if (progressFill) {
                let completedSteps = 0;
                
                // Count completed (success) steps
                for (let i = 1; i <= 6; i++) {
                    const el = document.getElementById(`step${i}`);
                    if (el && el.classList.contains('success')) {
                        completedSteps = i;
                    }
                }
                
                // If current step is active, use it as progress point
                if (status === 'active') {
                    completedSteps = Math.max(completedSteps, step - 1);
                } else if (status === 'success') {
                    completedSteps = step;
                }
                
                const progress = (completedSteps / 6) * 100;
                progressFill.style.width = `${progress}%`;
                log('INFO', `Progress bar updated to ${progress}% (${completedSteps}/6 steps)`);
            } else {
                log('ERROR', 'Progress bar element not found');
            }
            
            currentStep = Math.max(currentStep, step);
        }

        // Add a test function to verify progress updates work
        function testProgressIndicators() {
            log('INFO', 'Testing progress indicators...');
            
            // Test each step with a delay
            setTimeout(() => updateProgress(1, 'active'), 500);
            setTimeout(() => updateProgress(1, 'success'), 1000);
            setTimeout(() => updateProgress(2, 'active'), 1500);
            setTimeout(() => updateProgress(2, 'success'), 2000);
            setTimeout(() => updateProgress(3, 'active'), 2500);
            setTimeout(() => updateProgress(3, 'error'), 3000);
            setTimeout(() => updateProgress(3, 'success'), 3500);
            setTimeout(() => updateProgress(4, 'active'), 4000);
            setTimeout(() => updateProgress(4, 'success'), 4500);
            setTimeout(() => updateProgress(5, 'active'), 5000);
            setTimeout(() => updateProgress(5, 'success'), 5500);
            setTimeout(() => updateProgress(6, 'active'), 6000);
            setTimeout(() => updateProgress(6, 'success'), 6500);
            
            log('INFO', 'Progress test sequence started');
        }

        // System detection
        function detectSystemInfo() {
            log('INFO', 'Detecting system capabilities...');
            
            // Browser info
            const browserInfo = navigator.userAgent;
            document.getElementById('browserInfo').textContent = browserInfo.substring(0, 50) + '...';
            
            // Service Worker support
            const swSupported = 'serviceWorker' in navigator;
            document.getElementById('swStatus').textContent = swSupported ? '✅ Supported' : '❌ Not Supported';
            
            // Notification support
            const notificationSupported = 'Notification' in window;
            document.getElementById('notificationSupport').textContent = notificationSupported ? '✅ Supported' : '❌ Not Supported';
            
            // FCM support (Firebase messaging)
            const firebaseAvailable = !!window.firebase;
            const messagingAvailable = firebaseAvailable && !!window.firebase.messaging;
            const globalFunctionsAvailable = !!window.initializeFirebase;
            
            let fcmStatusText = '';
            if (firebaseAvailable && messagingAvailable) {
                fcmStatusText = '✅ Firebase SDK Available';
            } else if (globalFunctionsAvailable) {
                fcmStatusText = '✅ Global Functions Available';
            } else {
                fcmStatusText = '❌ Not Available';
            }
            
            document.getElementById('fcmSupport').textContent = fcmStatusText;
            
            // Debug info
            log('INFO', `Firebase available: ${firebaseAvailable}`);
            log('INFO', `Messaging available: ${messagingAvailable}`);
            log('INFO', `Global functions available: ${globalFunctionsAvailable}`);
            log('INFO', `VAPID key available: ${!!window.firebaseConfig?.vapidKey}`);
            
            log('SUCCESS', 'System detection completed');
        }

        // Debug Firebase configuration
        function debugFirebaseConfig() {
            log('INFO', 'Debugging Firebase configuration...');
            
            // Check if Firebase config is available
            if (window.firebaseConfig) {
                log('SUCCESS', 'Firebase config found');
                log('INFO', `Project ID: ${window.firebaseConfig.projectId}`);
                log('INFO', `Messaging Sender ID: ${window.firebaseConfig.messagingSenderId}`);
                log('INFO', `VAPID Key available: ${!!window.firebaseConfig.vapidKey}`);
                if (window.firebaseConfig.vapidKey) {
                    log('INFO', `VAPID Key: ${window.firebaseConfig.vapidKey.substring(0, 20)}...`);
                }
            } else {
                log('ERROR', 'Firebase config not found');
            }
            
            // Check Firebase SDK
            log('INFO', `Firebase SDK available: ${!!window.firebase}`);
            if (window.firebase) {
                log('INFO', `Firebase messaging available: ${!!window.firebase.messaging}`);
                log('INFO', `Firebase messaging supported: ${firebase.messaging.isSupported()}`);
                log('INFO', `Firebase apps length: ${firebase.apps.length}`);
            }
            
            // Check service worker
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(registrations => {
                    log('INFO', `Service worker registrations: ${registrations.length}`);
                    registrations.forEach((reg, index) => {
                        log('INFO', `SW ${index + 1}: ${reg.scope}`);
                    });
                });
            }
            
            // Check notification permission
            log('INFO', `Notification permission: ${Notification.permission}`);
        }

        // Check service worker registration
        async function checkServiceWorker() {
            try {
                log('INFO', 'Checking service worker registration...');
                
                if (!('serviceWorker' in navigator)) {
                    throw new Error('Service workers not supported');
                }
                
                const registration = await navigator.serviceWorker.getRegistration('/firebase-messaging-sw.js');
                if (registration) {
                    log('SUCCESS', `Service worker registered: ${registration.scope}`);
                    return true;
                } else {
                    log('WARNING', 'Service worker not found, attempting to register...');
                    const newRegistration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
                    log('SUCCESS', `Service worker registered: ${newRegistration.scope}`);
                    return true;
                }
            } catch (error) {
                log('ERROR', `Service worker check failed: ${error.message}`);
                return false;
            }
        }

        // Enhanced Firebase initialization with service worker check
        async function initializeFirebaseEnhanced() {
            try {
                log('INFO', 'Starting enhanced Firebase initialization...');
                updateProgress(1, 'active');

                // Step 1: Check service worker
                const swOk = await checkServiceWorker();
                if (!swOk) {
                    throw new Error('Service worker registration failed');
                }

                // Step 2: Wait for Firebase to load
                await waitForFirebase();

                // Step 3: Initialize Firebase
                const firebaseOk = await initializeFirebase();
                if (firebaseOk) {
                    log('SUCCESS', 'Enhanced Firebase initialization completed');
                    return true;
                } else {
                    throw new Error('Firebase initialization failed');
                }
            } catch (error) {
                log('ERROR', `Enhanced Firebase initialization failed: ${error.message}`);
                document.getElementById('firebaseStatus').className = 'status error';
                document.getElementById('firebaseStatus').textContent = `❌ Initialization failed: ${error.message}`;
                updateProgress(1, 'error');
                return false;
            }
        }

        // Initialize Firebase
        async function initializeFirebase() {
            try {
                log('INFO', 'Initializing Firebase SDK...');
                updateProgress(1, 'active');

                // Check if Firebase is available globally
                if (!window.firebase) {
                    // Try to call the global initialization function if available
                    if (window.initializeFirebase) {
                        log('INFO', 'Using global Firebase initialization function...');
                        const result = await window.initializeFirebase();
                        if (result) {
                            log('SUCCESS', 'Firebase initialized via global function');
                            document.getElementById('firebaseStatus').className = 'status success';
                            document.getElementById('firebaseStatus').textContent = '✅ Firebase initialized successfully';
                            updateProgress(1, 'success');
                            return true;
                        }
                    }
                    throw new Error('Firebase SDK not loaded and no global function available');
                }

                // If Firebase is available, check if already initialized
                if (window.firebaseApp && window.messaging) {
                    log('SUCCESS', 'Firebase already initialized');
                    document.getElementById('firebaseStatus').className = 'status success';
                    document.getElementById('firebaseStatus').textContent = '✅ Firebase already initialized';
                    updateProgress(1, 'success');
                    return true;
                }
                
                // Try manual initialization if needed
                if (window.firebase && !window.firebaseApp) {
                    log('INFO', 'Attempting manual Firebase initialization...');
                    const config = window.firebaseConfig;
                    if (!firebase.apps.length) {
                        window.firebaseApp = firebase.initializeApp(config);
                    } else {
                        window.firebaseApp = firebase.apps[0];
                    }
                    
                    if (firebase.messaging.isSupported()) {
                        window.messaging = firebase.messaging();
                        log('SUCCESS', 'Firebase manually initialized');
                        document.getElementById('firebaseStatus').className = 'status success';
                        document.getElementById('firebaseStatus').textContent = '✅ Firebase initialized successfully';
                        updateProgress(1, 'success');
                        return true;
                    }
                }
                
                throw new Error('Firebase initialization completed but messaging not available');
            } catch (error) {
                log('ERROR', `Firebase initialization failed: ${error.message}`);
                document.getElementById('firebaseStatus').className = 'status error';
                document.getElementById('firebaseStatus').textContent = `❌ Firebase initialization failed: ${error.message}`;
                updateProgress(1, 'error');
                return false;
            }
        }

        // Request notification permission
        async function requestPermission() {
            try {
                log('INFO', 'Requesting notification permission...');
                updateProgress(2, 'active');

                if (!('Notification' in window)) {
                    throw new Error('This browser does not support notifications');
                }

                let permission = Notification.permission;
                
                if (permission === 'default') {
                    permission = await Notification.requestPermission();
                }

                if (permission === 'granted') {
                    log('SUCCESS', 'Notification permission granted');
                    updateProgress(2, 'success');
                    
                    // Automatically get FCM token
                    await getFCMToken();
                    return true;
                } else {
                    throw new Error(`Notification permission ${permission}`);
                }
            } catch (error) {
                log('ERROR', `Permission request failed: ${error.message}`);
                updateProgress(2, 'error');
                return false;
            }
        }

        // Get FCM Token
        async function getFCMToken() {
            try {
                log('INFO', 'Generating FCM token...');
                updateProgress(3, 'active');

                // Ensure we have notification permission first
                if (Notification.permission !== 'granted') {
                    throw new Error('Notification permission not granted');
                }

                let messaging = window.messaging;
                
                // Try to get messaging instance if not available
                if (!messaging) {
                    log('INFO', 'Messaging instance not found, attempting to create...');
                    
                    if (window.firebase && firebase.messaging && firebase.messaging.isSupported()) {
                        try {
                            messaging = firebase.messaging();
                            window.messaging = messaging;
                            log('SUCCESS', 'Firebase messaging instance created');
                        } catch (e) {
                            log('ERROR', `Failed to create messaging instance: ${e.message}`);
                        }
                    } else if (window.getFCMToken) {
                        // Use global function if available
                        log('INFO', 'Using global FCM token function...');
                        try {
                            const token = await window.getFCMToken();
                            if (token) {
                                testToken = token;
                                document.getElementById('tokenDisplay').textContent = token;
                                log('SUCCESS', `FCM token generated via global function: ${token.substring(0, 20)}...`);
                                updateProgress(3, 'success');
                                return token;
                            }
                        } catch (e) {
                            log('ERROR', `Global FCM function failed: ${e.message}`);
                        }
                    }
                }

                if (!messaging) {
                    throw new Error('Firebase messaging not available. Please ensure Firebase is properly initialized.');
                }

                // Get VAPID key from config
                const vapidKey = window.firebaseConfig?.vapidKey;
                if (!vapidKey) {
                    throw new Error('VAPID key not found in Firebase config');
                }
                
                log('INFO', `Using VAPID key: ${vapidKey.substring(0, 10)}...`);

                // Generate token
                const token = await messaging.getToken({
                    vapidKey: vapidKey
                });
                
                if (token) {
                    testToken = token;
                    document.getElementById('tokenDisplay').textContent = token;
                    log('SUCCESS', `FCM token generated: ${token.substring(0, 20)}...`);
                    updateProgress(3, 'success');
                    return token;
                } else {
                    throw new Error('No registration token available. The service worker may not be registered or the VAPID key may be invalid.');
                }
                
            } catch (error) {
                log('ERROR', `FCM token generation failed: ${error.message}`);
                document.getElementById('tokenDisplay').textContent = `Error: ${error.message}`;
                updateProgress(3, 'error');
                return null;
            }
        }

        // Copy token to clipboard
        function copyToken() {
            if (testToken) {
                navigator.clipboard.writeText(testToken).then(() => {
                    log('SUCCESS', 'FCM token copied to clipboard');
                    showLocalToast('success', 'Copied!', 'FCM token copied to clipboard');
                });
            }
        }

        // Register token with backend
        async function registerToken() {
            try {
                if (!testToken) {
                    throw new Error('No FCM token available');
                }

                log('INFO', 'Registering FCM token with backend...');
                updateProgress(4, 'active');

                const response = await fetch('/api/fcm/token', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        token: testToken,
                        device_type: 'web',
                        user_agent: navigator.userAgent
                    })
                });

                const result = await response.json();
                
                if (response.ok) {
                    log('SUCCESS', 'FCM token registered with backend');
                    updateProgress(4, 'success');
                    showLocalToast('success', 'Registered!', 'FCM token registered successfully');
                } else {
                    throw new Error(result.message || 'Registration failed');
                }
            } catch (error) {
                log('ERROR', `Token registration failed: ${error.message}`);
                updateProgress(4, 'error');
                showLocalToast('error', 'Registration Failed', error.message);
            }
        }

        // Test local toast notifications
        function testLocalToast(type, title, message) {
            log('INFO', `Testing local ${type} toast`);
            
            // Use global function if available, otherwise show a simple alert
            if (window.showLocalToast && typeof window.showLocalToast === 'function') {
                window.showLocalToast(type, title, message);
            } else {
                // Fallback: show a simple alert or create a basic toast
                alert(`${type.toUpperCase()} Toast: ${title}\n${message}`);
                log('WARNING', 'Using fallback alert instead of toast (global function not available)');
            }
        }

        // Send test notification via backend
        async function sendTestNotification(type) {
            try {
                log('INFO', `Sending ${type} test notification...`);
                
                if (type === 'background') {
                    log('INFO', 'For background test, minimize this tab/window after clicking OK');
                    alert('Minimize this tab/window now, then check for the notification!');
                }

                updateProgress(type === 'background' ? 6 : 5, 'active');

                const response = await fetch('/test/notifications/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        type: type,
                        test_mode: true,
                        fcm_token: fcmToken
                    })
                });

                const result = await response.json();
                
                if (response.ok) {
                    log('SUCCESS', `${type} notification sent successfully`);
                    updateProgress(type === 'background' ? 6 : 5, 'success');
                    showLocalToast('success', 'Sent!', `${type} notification sent`);
                } else {
                    throw new Error(result.message || 'Send failed');
                }
            } catch (error) {
                log('ERROR', `Failed to send ${type} notification: ${error.message}`);
                updateProgress(type === 'background' ? 6 : 5, 'error');
                showLocalToast('error', 'Send Failed', error.message);
            }
        }

        // Utility functions
        function clearLog() {
            document.getElementById('testLog').innerHTML = '[INFO] Log cleared...<br>';
            log('INFO', 'Test log cleared');
        }

        function downloadLog() {
            const logContent = document.getElementById('testLog').textContent;
            const blob = new Blob([logContent], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `fcm-test-log-${new Date().toISOString().slice(0, 19)}.txt`;
            a.click();
            URL.revokeObjectURL(url);
            log('SUCCESS', 'Test log downloaded');
        }

        // Utility function to wait for Firebase to be available
        function waitForFirebase(maxAttempts = 10) {
            return new Promise((resolve, reject) => {
                let attempts = 0;
                
                function check() {
                    attempts++;
                    
                    if (window.firebase || window.initializeFirebase) {
                        log('SUCCESS', `Firebase available after ${attempts} attempts`);
                        resolve(true);
                        return;
                    }
                    
                    if (attempts >= maxAttempts) {
                        log('ERROR', `Firebase not available after ${maxAttempts} attempts`);
                        reject(new Error('Firebase scripts not loaded'));
                        return;
                    }
                    
                    log('INFO', `Waiting for Firebase... attempt ${attempts}`);
                    setTimeout(check, 500);
                }
                
                check();
            });
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            log('INFO', 'FCM Integration Test page loaded');
            
            // Wait for Firebase scripts and detect system
            setTimeout(async () => {
                try {
                    detectSystemInfo();
                    
                    // Wait for Firebase to be available
                    await waitForFirebase();
                    
                    log('INFO', 'Auto-starting Firebase initialization...');
                    await initializeFirebase();
                } catch (error) {
                    log('WARNING', `Auto-initialization failed: ${error.message}. Use manual initialization.`);
                }
            }, 1000);
        });

        // Listen for messages from service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'FCM_MESSAGE') {
                    log('SUCCESS', 'Background message received from service worker');
                    showLocalToast('info', 'Background Message', 'Received notification while in background!');
                }
            });
        }
    </script>
</body>
</html>
