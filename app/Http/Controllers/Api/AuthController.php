<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Issue API Sanctum Bearer Token / OAuth Token
     */
    public function issueToken(Request $request)
    {
        return response()->json([
            'message' => 'Password-based API tokens are disabled. Authenticate with Keycloak using Authorization Code + PKCE.',
        ], 410);
    }

    /**
     * Get Authenticated User Details via Bearer Token
     */
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone_number' => $user->phone_number,
                'permissions' => $user->getAllPermissions()->pluck('name'),
            ],
        ]);
    }

    /**
     * Revoke Current Token (Logout)
     */
    public function revokeToken(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Token API berhasil dicabut (logged out).',
        ]);
    }
}
