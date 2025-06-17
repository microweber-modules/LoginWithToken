<?php

namespace Modules\LoginWithToken\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoginWithTokenController extends Controller
{
    /**
     * Login with a temporary token
     */
    public function loginWithSecretKey(Request $request)
    {
        $secretKey = $request->get('key');
        
        if (!$secretKey) {
            return response()->json([
                'error' => 'Token is required.'
            ], 400);
        }

        $get_temp_token = DB::table('users_temp_login_tokens')
            ->where('token', $secretKey)
            ->first();

        if (!$get_temp_token || !$get_temp_token->user_id) {
            return response()->json([
                'error' => 'Invalid token.'
            ], 400);
        }

        $temp_token_created_at = new Carbon($get_temp_token->created_at);

        // Check if token is expired (30 minutes)
        if (Carbon::now()->diffInMinutes($temp_token_created_at) >= 30) {
            DB::table('users_temp_login_tokens')
                ->where('id', $get_temp_token->id)
                ->delete();
            
            return response()->json([
                'error' => 'User token expired.'
            ], 400);
        }

        // Update token with login information
        DB::table('users_temp_login_tokens')
            ->where('id', $get_temp_token->id)
            ->update([
                'login_ip' => $request->ip(),
                'login_at' => now()
            ]);

        // Log in the user
        Auth::loginUsingId($get_temp_token->user_id);

        // Check if user is admin to determine redirect
        $user = Auth::user();
        if ($user && $user->is_admin) {
            return redirect(admin_url());
        }

        return redirect(site_url());
    }

    /**
     * Generate a new login token for admin users
     */
    public function generateAdminLoginToken(Request $request)
    {
        // Only allow this for admin users or CLI
        if (!is_admin() && !app()->runningInConsole()) {
            return response()->json([
                'error' => 'Unauthorized.'
            ], 403);
        }

        // Find first active admin user
        $firstAdmin = DB::table('users')
            ->where('is_admin', 1)
            ->where('is_active', 1)
            ->first();

        if (!$firstAdmin) {
            return response()->json([
                'error' => 'No active admin user found.'
            ], 404);
        }

        // Generate token
        $generateToken = \Illuminate\Support\Str::random(123);

        // Save token
        $tokenId = DB::table('users_temp_login_tokens')->insertGetId([
            'token' => $generateToken,
            'user_id' => $firstAdmin->id,
            'created_at' => now(),
            'server_ip' => $request->ip()
        ]);

        if ($tokenId) {
            return response()->json([
                'success' => true,
                'token' => $generateToken,
                'user_id' => $firstAdmin->id,
                'expires_in' => '30 minutes'
            ]);
        }

        return response()->json([
            'error' => 'Failed to generate token.'
        ], 500);
    }

    /**
     * Clean up expired tokens
     */
    public function cleanupExpiredTokens()
    {
        $deletedCount = DB::table('users_temp_login_tokens')
            ->where('created_at', '<', Carbon::now()->subMinutes(30))
            ->delete();

        return response()->json([
            'success' => true,
            'deleted_tokens' => $deletedCount
        ]);
    }
}
