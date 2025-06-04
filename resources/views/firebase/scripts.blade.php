{{-- Firebase Notification Scripts --}}
@if(config('firebase.fcm.enabled', true) && auth()->check())
<script>
    // Firebase configuration
    window.firebaseConfig = {
        apiKey: '{{ config('firebase.fcm.api_key') }}',
        authDomain: '{{ config('firebase.fcm.auth_domain') }}',
        projectId: '{{ config('firebase.fcm.project_id') }}',
        storageBucket: '{{ config('firebase.fcm.storage_bucket') }}',
        messagingSenderId: '{{ config('firebase.fcm.messaging_sender_id') }}',
        appId: '{{ config('firebase.fcm.app_id') }}',
        measurementId: '{{ config('firebase.fcm.measurement_id') }}',
        vapidKey: '{{ config('firebase.fcm.vapid_key') }}'
    };

    // Notification settings
    window.firebaseSettings = {
        autoDismissDuration: {{ config('firebase.notifications.auto_dismiss_duration', 5000) }},
        enableSound: {{ config('firebase.notifications.enable_sound', true) ? 'true' : 'false' }},
        enableVibration: {{ config('firebase.notifications.enable_vibration', true) ? 'true' : 'false' }},
        maxVisibleToasts: {{ config('firebase.notifications.max_visible_toasts', 3) }}
    };

    // API endpoints
    window.fcmEndpoints = {
    store: '{{ route("fcm.store") }}',
    config: '{{ route("fcm.config") }}'
};

    // CSRF token for requests
    window.csrfToken = '{{ csrf_token() }}';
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
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        margin-bottom: 12px;
        opacity: 0;
        padding: 16px;
        pointer-events: auto;
        transform: translateX(100%);
        transition: all 0.3s ease-in-out;
        max-width: 100%;
        word-wrap: break-word;
    }

    .firebase-toast.show {
        opacity: 1;
        transform: translateX(0);
    }

    .firebase-toast.success {
        border-left-color: #10b981;
    }

    .firebase-toast.warning {
        border-left-color: #f59e0b;
    }

    .firebase-toast.error {
        border-left-color: #ef4444;
    }

    .firebase-toast.info {
        border-left-color: #3b82f6;
    }

    .firebase-toast-header {
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 4px;
        color: #1f2937;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .firebase-toast-body {
        font-size: 13px;
        color: #6b7280;
        line-height: 1.4;
    }

    .firebase-toast-close {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 18px;
        color: #9ca3af;
        padding: 0;
        margin-left: 8px;
        line-height: 1;
    }

    .firebase-toast-close:hover {
        color: #374151;
    }

    /* Dark theme support */
    @media (prefers-color-scheme: dark) {
        .firebase-toast {
            background: #1f2937;
            color: #f9fafb;
        }

        .firebase-toast-header {
            color: #f9fafb;
        }

        .firebase-toast-body {
            color: #d1d5db;
        }

        .firebase-toast-close {
            color: #9ca3af;
        }

        .firebase-toast-close:hover {
            color: #f3f4f6;
        }
    }

    /* Mobile responsive */
    @media (max-width: 640px) {
        .firebase-toast-container {
            left: 20px;
            right: 20px;
            top: 20px;
            max-width: none;
        }

        .firebase-toast {
            margin-bottom: 8px;
        }
    }
</style>

{{-- Create toast container --}}
<div id="firebase-toast-container" class="firebase-toast-container"></div>
@endif
