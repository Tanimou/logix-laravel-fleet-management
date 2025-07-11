<?php
// filepath: /home/digidev/Bureau/logixlaravel/app/Http/Controllers/Web/FcmController.php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class FcmController extends Controller
{
    /**
     * Check authentication status for both user and vehicle owner panels
     */
    public function authCheck(): JsonResponse
    {
        // Check regular user authentication first
        $user = Auth::guard('web')->user();
        if ($user) {
            return response()->json([
                'authenticated' => true,
                'user_id' => $user->id,
                'user_type' => get_class($user),
                'supports_fcm' => $user instanceof User,
                'guard' => 'web',
                'panel' => 'user'
            ]);
        }

        // Check vehicle owner authentication
        $vehicleOwner = Auth::guard('vehicleowner')->user();
        if ($vehicleOwner) {
            return response()->json([
                'authenticated' => true,
                'user_id' => $vehicleOwner->id,
                'user_type' => get_class($vehicleOwner),
                'supports_fcm' => $vehicleOwner instanceof \App\Models\VehicleOwner,
                'guard' => 'vehicleowner',
                'panel' => 'vehicleowner'
            ]);
        }

        // No authentication found
        return response()->json([
            'authenticated' => false,
            'user_id' => null,
            'user_type' => null,
            'supports_fcm' => false,
            'guard' => null,
            'panel' => null
        ]);
    }

    /**
     * Store FCM token for authenticated user or vehicle owner
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'fcm_token' => 'required|string|max:1000',
                'device_info' => 'nullable|array',
                'device_info.platform' => 'nullable|string',
                'device_info.browser' => 'nullable|string',
                'device_info.user_agent' => 'nullable|string',
            ]);

            // Check regular user authentication first
            $user = Auth::guard('web')->user();
            if ($user) {
                if (!$user instanceof User) {
                    return response()->json([
                        'success' => false,
                        'message' => 'FCM tokens only supported for regular users'
                    ], 422);
                }

                // Update user FCM token
                $user->update(['fcm_token' => $request->fcm_token]);

                Log::info('FCM Token updated via user panel', [
                    'user_id' => $user->id,
                    'guard' => 'web',
                    'panel' => 'user',
                    'device_info' => $request->device_info,
                    'timestamp' => now()
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'FCM token registered successfully',
                    'data' => [
                        'user_id' => $user->id,
                        'panel' => 'user',
                        'updated_at' => $user->updated_at
                    ]
                ]);
            }

            // Check vehicle owner authentication
            $vehicleOwner = Auth::guard('vehicleowner')->user();
            if ($vehicleOwner) {
                if (!$vehicleOwner instanceof \App\Models\VehicleOwner) {
                    return response()->json([
                        'success' => false,
                        'message' => 'FCM tokens only supported for vehicle owners'
                    ], 422);
                }

                // Update vehicle owner FCM token
                $vehicleOwner->update(['fcm_token' => $request->fcm_token]);

                Log::info('FCM Token updated via vehicle owner panel', [
                    'vehicle_owner_id' => $vehicleOwner->id,
                    'guard' => 'vehicleowner',
                    'panel' => 'vehicleowner',
                    'device_info' => $request->device_info,
                    'timestamp' => now()
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'FCM token registered successfully',
                    'data' => [
                        'user_id' => $vehicleOwner->id,
                        'panel' => 'vehicleowner',
                        'updated_at' => $vehicleOwner->updated_at
                    ]
                ]);
            }

            // No authentication found
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated in any panel'
            ], 401);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('FCM Token update failed', [
                'user_id' => Auth::guard('web')->id(),
                'vehicle_owner_id' => Auth::guard('vehicleowner')->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update FCM token'
            ], 500);
        }
    }

    /**
     * Get FCM configuration for any authenticated panel
     */
    public function config(): JsonResponse
    {
        // Determine current panel based on authentication
        $panel = 'unknown';
        if (Auth::guard('web')->check()) {
            $panel = 'user';
        } elseif (Auth::guard('vehicleowner')->check()) {
            $panel = 'vehicleowner';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'firebase_config' => [
                    'apiKey' => config('firebase.api_key'),
                    'authDomain' => config('firebase.auth_domain'),
                    'projectId' => config('firebase.project_id'),
                    'storageBucket' => config('firebase.storage_bucket'),
                    'messagingSenderId' => config('firebase.messaging_sender_id'),
                    'appId' => config('firebase.app_id'),
                ],
                'vapid_key' => config('firebase.vapid_key'),
                'panel' => $panel
            ]
        ]);
    }
}