<?php
// filepath: /home/digidev/Bureau/logixlaravel/app/Services/NotificationService.php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\VehicleOwner;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Exception\MessagingException;

class NotificationService
{
    /**
     * Firebase Messaging instance
     */
    private static $messaging = null;

    /**
     * Initialize Firebase Messaging
     * 
     * @return mixed Firebase messaging instance or false on failure
     */
    private static function initFirebase()
    {
        if (self::$messaging === null) {
            try {
                $factory = (new Factory)
                    ->withServiceAccount(config('firebase.fcm.credentials.file'))
                    ->withProjectId(config('firebase.fcm.project_id'));
                    
                self::$messaging = $factory->createMessaging();
            } catch (\Exception $e) {
                Log::error('Firebase initialization failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                self::$messaging = false;
            }
        }
        
        return self::$messaging;
    }

    /**
     * Send a notification to a specified target
     * 
     * @param string $target Target user ID
     * @param string $title Notification title
     * @param string $body Notification body
     * @param string|null $company_account_id Company account ID
     * @param string|null $recipient_id Recipient entity ID
     * @param string|null $category Notification category
     * @param string|null $notif_type Notification type
     * @return mixed Message ID on success, null on failure
     */
    public static function sendNotification($target, $title, $body, $company_account_id = null, $recipient_id = null, $category = null, $notif_type = null)
    {
        // Register notification in the database
        $notification = Notification::create([
            'target' => $target,
            'title' => $title,
            'body' => $body,
            'category' => $category,
            'notif_type' => $notif_type,
            'company_account_id' => $company_account_id,
            'recipient_id' => $recipient_id,
            'is_read' => false,
            'is_triggered' => true
        ]);

        // Try to find the target user - first as admin, then as regular user
        $admin = User::find($target);
        $user = User::where('profile_id', $target)->first();
        $vehicleowner = VehicleOwner::find($target);

        Log::info('Notification targets', [
            'admin' => $admin ? $admin->id : 'Not found',
            'user' => $user ? $user->id : 'Not found',
            'vehicleowner' => $vehicleowner ? $vehicleowner->id : 'Not found'
        ]);

        $response = null;

        // Send Filament notification if applicable
        self::sendFilamentNotification($title, $body, $notif_type);

        // Check if admin has FCM token and send notification
        if ($admin && $admin->fcm_token) {
            Log::info('Sending notification to admin', [
                'admin_name' => $admin->name,
                'token_prefix' => substr($admin->fcm_token, 0, 20) . '...'
            ]);
            
            $response = self::sendFcmNotificationToToken(
                $admin->fcm_token,
                $title,
                $body,
                self::prepareNotificationData($notification)
            );
            
            if (!$response) {
                $admin->fcm_token = null;
                $admin->save();
                Log::info('Removed invalid FCM token from admin', ['admin_id' => $admin->id]);
            }
        } elseif ($admin) {
            Log::info('No FCM token found for admin', ['admin_id' => $admin->id]);
        }

        // Check if user has FCM token and send notification
        if ($user && $user->fcm_token) {
            Log::info('Sending notification to user', [
                'user_name' => $user->name,
                'token_prefix' => substr($user->fcm_token, 0, 20) . '...'
            ]);
            
            $userResponse = self::sendFcmNotificationToToken(
                $user->fcm_token,
                $title,
                $body,
                self::prepareNotificationData($notification)
            );
            
            if (!$userResponse) {
                $user->fcm_token = null;
                $user->save();
                Log::info('Removed invalid FCM token from user', ['user_id' => $user->id]);
            } else {
                $response = $userResponse;
            }
        } elseif ($user) {
            Log::info('No FCM token found for user', ['user_id' => $user->id]);
        }

        // Check if vehicle owner has FCM token and send notification
        if ($vehicleowner && $vehicleowner->fcm_token) {
            Log::info('Sending notification to vehicle owner', [
                'vehicle_owner_name' => $vehicleowner->name,
                'token_prefix' => substr($vehicleowner->fcm_token, 0, 20) . '...'
            ]);
            $vehicleOwnerResponse = self::sendFcmNotificationToToken(
                $vehicleowner->fcm_token,
                $title,
                $body,
                self::prepareNotificationData($notification)
            );
            if (!$vehicleOwnerResponse) {
                $vehicleowner->fcm_token = null;
                $vehicleowner->save();
                Log::info('Removed invalid FCM token from vehicle owner', ['vehicle_owner_id' => $vehicleowner->id]);
            } else {
                $response = $vehicleOwnerResponse;
            }
        } elseif ($vehicleowner) {
            Log::info('No FCM token found for vehicle owner', ['vehicle_owner_id' => $vehicleowner->id]);
        }
        return $response;
    }

    /**
     * Send FCM notification to a specific token
     * 
     * @param string $fcmToken FCM token
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data
     * @return bool|string Success status or message ID
     */
    public static function sendFcmNotificationToToken($fcmToken, $title, $body, $data = [])
    {
        try {
            // Initialize Firebase
            $messaging = self::initFirebase();
            if (!$messaging) {
                Log::error('Firebase messaging service initialization failed');
                return false;
            }

            // Create notification object
            $firebaseNotification = FirebaseNotification::create($title, $body);

            // Create message with notification and data
            $message = CloudMessage::withTarget('token', $fcmToken)
                ->withNotification($firebaseNotification)
                ->withData($data);

            // Send the message
            $result = $messaging->send($message);

            Log::info('FCM notification sent successfully', [
                'token_prefix' => substr($fcmToken, 0, 20) . '...',
                'message_id' => $result
            ]);
            
            return $result;
            
        } catch (MessagingException $e) {
            if (strpos($e->getMessage(), 'registration-token-not-registered') !== false) {
                Log::error('FCM token is unregistered', [
                    'token_prefix' => substr($fcmToken, 0, 20) . '...'
                ]);
                return false;
            }
            
            Log::error('FCM notification failed', [
                'token_prefix' => substr($fcmToken, 0, 20) . '...',
                'error' => $e->getMessage()
            ]);
            
            return false;
        } catch (\Exception $e) {
            Log::error('FCM notification general exception', [
                'token_prefix' => substr($fcmToken, 0, 20) . '...',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return false;
        }
    }

    /**
     * Send a Filament notification
     * 
     * @param string $title Notification title
     * @param string $body Notification body
     * @param string|null $notif_type Notification type
     * @return void
     */
    private static function sendFilamentNotification($title, $body, $notif_type = null)
    {
        try {
            $notification = FilamentNotification::make()
                ->title($title)
                ->body($body);

            // Set notification style based on type
            if ($notif_type === 'notification' || $notif_type === 'reminder') {
                $notification->warning();
            } elseif ($notif_type === 'alert') {
                $notification->danger();
            } else {
                $notification->success();
            }

            $notification->send();
        } catch (\Exception $e) {
            Log::warning('Failed to send Filament notification', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Prepare notification data for FCM
     * 
     * @param Notification $notification Notification model
     * @return array Data for FCM notification
     */
    private static function prepareNotificationData(Notification $notification): array
    {
        $data = $notification->toArray();
        
        // Convert all values to strings for FCM compatibility
        return collect($data)->map(function ($value) {
            return is_null($value) ? '' : (string) $value;
        })->toArray();
    }
}