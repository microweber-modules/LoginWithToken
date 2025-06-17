<?php

namespace Modules\LoginWithToken\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\LoginWithToken\Models\UserTempLoginToken;
use MicroweberPackages\User\Models\User;

class LoginWithTokenApiController extends Controller
{    /**
     * Login with secret key
     */
    public function loginWithSecretKey(Request $request): JsonResponse|RedirectResponse
    {
        $secretKey = $request->get('key');
        
        if (!$secretKey) {
            return response()->json(['error' => 'Secret key is required.'], 400);
        }

        // Get the temp token record
        $tempToken = UserTempLoginToken::with('user')
            ->where('token', $secretKey)
            ->notExpired()
            ->first();

        if (!$tempToken || !$tempToken->user) {
            return response()->json(['error' => 'Invalid or expired token.'], 401);
        }

        // Update login information
        $tempToken->update([
            'login_ip' => $request->ip(),
            'login_at' => now(),
        ]);

        // Log in the user
        Auth::login($tempToken->user);
        
        $user = $tempToken->user;
        
        // Delete the used token
        $tempToken->delete();
          // Determine redirect URL based on user type
        $redirectUrl = $user->is_admin ? admin_url() : site_url();
        
        // If request doesn't expect JSON, perform actual redirect
        if (!$request->expectsJson()) {
            return redirect($redirectUrl);
        }
        
        // Return JSON response for AJAX requests
        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'redirect' => $redirectUrl,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'username' => $user->username,
                'is_admin' => $user->is_admin
            ]
        ]);
    }    /**
     * Generate a new login token for admin users
     */
    public function generateToken(Request $request): JsonResponse
    {
        // Check if current user is admin
        if (!Auth::check() || !Auth::user()->is_admin) {
            return response()->json(['error' => 'Unauthorized. Admin access required.'], 403);
        }

        $userId = $request->get('user_id', Auth::id());
        
        // Verify the target user exists
        $user = User::find($userId);
        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        // Create token
        $tempToken = UserTempLoginToken::createForUser($userId, $request->ip());

        return response()->json([
            'success' => true,
            'token' => $tempToken->token,
            'login_url' => url("/api/login_with_secret_key?key={$tempToken->token}"),
            'expires_in' => '30 minutes'
        ]);
    }

    /**
     * Clean up expired tokens
     */
    public function cleanupExpiredTokens(): JsonResponse
    {
        $deletedCount = UserTempLoginToken::cleanupExpired();

        return response()->json([
            'success' => true,
            'message' => "Cleaned up {$deletedCount} expired tokens"
        ]);
    }
}
