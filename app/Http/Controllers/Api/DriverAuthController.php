<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DriverLoginRequest;
use App\Http\Resources\Api\DriverResource;
use App\Models\Driver;
use App\Services\PhoneNumberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class DriverAuthController extends Controller
{
    public function __construct(
        private PhoneNumberService $phoneService
    ) {}

    public function login(DriverLoginRequest $request): JsonResponse
    {
        $username = $this->phoneService->verifyAndFormatPhoneNumber($request->username);
        Log::info('Driver login attempt', ['username' => $username]);
        if (!$username) {
            throw ValidationException::withMessages([
                'username' => ['Numéro de téléphone invalide'],
            ]);
        }

        $driver = Driver::where('username', $username)->first();

        if (!$driver || !$driver->check_password($request->password)) {
            return response()->json([
                'message' => 'Informations de connexion invalide',
                'status' => 'error'
            ], 401);
        }

        if (!$driver->is_active) {
            return response()->json([
                'message' => 'Votre compte est désactivé',
                'status' => 'error'
            ], 401);
        }

        $token = $driver->createToken('driver-auth-token')->plainTextToken;

        return response()->json([
            'jwt' => $token,
            'driver' => new DriverResource($driver)
        ]);
    }
}
