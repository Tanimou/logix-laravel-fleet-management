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
     * Check authentication status for user panel
     */
    public function authCheck(): JsonResponse
    {
        $user = Auth::guard('web')->user();
        
        return response()->json([
            'authenticated' => !is_null($user),
            'user_id' => $user?->id,
            'user_type' => $user ? get_class($user) : null,
            'supports_fcm' => $user instanceof User,
            'guard' => 'web',
            'panel' => 'user'
        ]);
    }

    /**
     * Store FCM token for authenticated user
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

            // Use web guard for user panel
            $user = Auth::guard('web')->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated in user panel'
                ], 401);
            }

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

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('FCM Token update failed in user panel', [
                'user_id' => Auth::guard('web')->id(),
                'guard' => 'web',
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
     * Get FCM configuration
     */
    public function config(): JsonResponse
    {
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
                'panel' => 'user'
            ]
        ]);
    }
}