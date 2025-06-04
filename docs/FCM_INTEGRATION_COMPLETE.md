# 🔔 Firebase Cloud Messaging (FCM) Integration - Complete Setup Guide

## 🎯 Overview

This Laravel application now includes a comprehensive Firebase Cloud Messaging (FCM) integration with popup toast notifications. The system supports both foreground and background push notifications with a custom toast UI.

## 🏗️ Architecture Components

### Backend Components

- **NotificationService** (`app/Services/NotificationService.php`) - Core FCM logic
- **FcmTokenController** (`app/Http/Controllers/Api/FcmTokenController.php`) - Token management API
- **FirebaseServiceProvider** (`app/Providers/FirebaseServiceProvider.php`) - Firebase scripts injection
- **NotificationTestController** (`app/Http/Controllers/NotificationTestController.php`) - Testing endpoints

### Frontend Components

- **Firebase Service Worker** (`public/firebase-messaging-sw.js`) - Background notifications
- **Firebase JS Integration** (`public/js/firebase-notifications.js`) - FCM client & toast UI
- **Firebase Scripts** (`resources/views/firebase/scripts.blade.php`) - Configuration & includes

### Configuration

- **Firebase Config** (`config/firebase.php`) - Centralized Firebase settings
- **Environment Variables** (`.env`) - Firebase credentials and settings

## 🚀 Quick Start Testing

### 1. Access the Test Interface

Visit: `http://localhost:8000/test/fcm-integration`

This comprehensive test page includes:

- **System Detection** - Browser compatibility checks
- **Firebase Initialization** - SDK setup verification
- **Permission Handling** - Notification permission requests
- **Token Management** - FCM token generation and registration
- **Notification Testing** - Various notification types and scenarios
- **Real-time Logging** - Detailed test execution logs

### 2. Test Scenarios Available

#### Frontend Toast Tests

- ✅ **Success Toast** - Green success notification
- ⚠️ **Warning Toast** - Yellow warning notification  
- ❌ **Error Toast** - Red error notification
- ℹ️ **Info Toast** - Blue info notification

#### FCM Push Tests

- 📱 **Simple Push** - Basic FCM notification
- 🎨 **Rich Push** - Notification with image and rich content
- ⚡ **Action Push** - Notification with action buttons
- 🌙 **Background Test** - Background notification delivery test

### 3. Step-by-Step Testing Process

1. **Initialize Firebase** - Click "🚀 Initialize Firebase"
2. **Request Permission** - Click "🔔 Request Permission"
3. **Register Token** - Click "💾 Register with Backend"
4. **Test Notifications** - Try different notification types
5. **Background Test** - Minimize tab and test background delivery

## 🔧 Configuration Setup

### 1. Firebase Project Setup

1. Create a Firebase project at [Firebase Console](https://console.firebase.google.com)
2. Enable Cloud Messaging
3. Get your Firebase configuration and server key
4. Add your domain to authorized domains

### 2. Environment Configuration

Add to your `.env` file:

```env
# Firebase Configuration
FIREBASE_API_KEY=your_firebase_api_key
FIREBASE_AUTH_DOMAIN=your_project.firebaseapp.com  
FIREBASE_PROJECT_ID=your_firebase_project_id
FIREBASE_STORAGE_BUCKET=your_project.appspot.com
FIREBASE_MESSAGING_SENDER_ID=your_sender_id
FIREBASE_APP_ID=your_app_id
FIREBASE_MEASUREMENT_ID=your_measurement_id

# FCM Server Key for backend push sending
FIREBASE_SERVER_KEY=your_firebase_server_key

# Notification Settings
FIREBASE_FCM_ENABLED=true
FIREBASE_NOTIFICATION_AUTO_DISMISS=5000
FIREBASE_NOTIFICATION_SOUND=true
FIREBASE_NOTIFICATION_VIBRATION=true
FIREBASE_MAX_VISIBLE_TOASTS=3
```

### 3. Database Setup

Ensure your `users` table has an `fcm_token` column:

```sql
ALTER TABLE users ADD COLUMN fcm_token TEXT NULL;
```

## 📱 Integration in Your Application

### 1. Filament Admin Integration

Firebase scripts are automatically injected into Filament panels via `FirebaseServiceProvider`.

### 2. Custom Blade Templates

Include Firebase functionality in any Blade template:

```blade
@include('firebase.scripts')
```

### 3. Sending Notifications from Code

```php
use App\Services\NotificationService;

// Send to specific user
NotificationService::sendNotification(
    'user_dashboard',
    'Notification Title',
    'Notification body text',
    null, // recipient (null = current user)  
    123,  // recipient_id
    'info', // notification type
    'success' // toast type
);

// Send to multiple users
NotificationService::sendBulkFcmNotification(
    $userIds,
    'Bulk Title', 
    'Bulk message'
);

// Send directly to FCM token (testing)
NotificationService::sendFcmNotificationToToken(
    $fcmToken,
    'Direct Title',
    'Direct message',
    ['custom' => 'data']
);
```

## 🛠️ API Endpoints

### FCM Token Management

- `POST /api/fcm/token` - Register FCM token
- `DELETE /api/fcm/token` - Remove FCM token  
- `GET /api/fcm/config` - Get Firebase configuration

### Testing Endpoints (Development Only)

- `GET /test/notifications` - Basic test interface
- `GET /test/fcm-integration` - Comprehensive test interface
- `POST /test/notifications/send` - Send test notifications

## 🔍 Troubleshooting

### Common Issues

1. **Firebase SDK Not Loading**
   - Check network connectivity
   - Verify Firebase configuration in `.env`
   - Check browser console for errors

2. **Permission Denied**
   - Ensure HTTPS (or localhost for testing)
   - Check browser notification settings
   - Try incognito/private mode

3. **No FCM Token Generated**
   - Verify Firebase project settings
   - Check service worker registration
   - Ensure proper Firebase configuration

4. **Notifications Not Received**
   - Verify FCM server key
   - Check Laravel logs for errors
   - Ensure token is registered with backend

### Debug Tools

1. **Browser Developer Tools**
   - Console tab for JavaScript errors
   - Network tab for API calls
   - Application tab for service workers

2. **Laravel Logs**

   ```bash
   tail -f storage/logs/laravel.log
   ```

3. **Test Interface Logs**
   - Built-in logging in test interface
   - Download logs feature available

## 📋 Production Checklist

- [ ] Firebase project configured with production domain
- [ ] HTTPS enabled for service worker functionality
- [ ] FCM server key securely stored
- [ ] Database migrations run (fcm_token column)
- [ ] Service provider registered
- [ ] Test endpoints disabled in production
- [ ] Error logging configured
- [ ] User notification preferences implemented

## 🎉 Success Criteria

When everything is working correctly, you should see:

1. ✅ Firebase SDK initializes without errors
2. ✅ Notification permission granted
3. ✅ FCM token generated and displayed
4. ✅ Token successfully registered with backend
5. ✅ Frontend toasts display correctly
6. ✅ FCM push notifications received in foreground
7. ✅ Background notifications work when tab is minimized
8. ✅ Toast popups appear for received notifications

## 📚 Additional Resources

- [Firebase Cloud Messaging Documentation](https://firebase.google.com/docs/cloud-messaging)
- [Laravel Notification System](https://laravel.com/docs/notifications)
- [Service Workers API](https://developer.mozilla.org/en-US/docs/Web/API/Service_Worker_API)

---

🎊 **Congratulations!** Your Firebase Cloud Messaging integration is now complete and ready for testing!
