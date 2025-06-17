<?php

use Illuminate\Support\Facades\Route;
use Modules\LoginWithToken\Http\Controllers\Api\LoginWithTokenApiController;

/*
 *--------------------------------------------------------------------------
 * API Routes
 *--------------------------------------------------------------------------
 *
 * Here is where you can register API routes for your application. These
 * routes are loaded by the RouteServiceProvider within a group which
 * is assigned the "api" middleware group. Enjoy building your API!
 *
*/
 
Route::name('api.loginwithtoken.')
    ->prefix('api')
    ->middleware(['web'])
    ->group(function () {        // Login with secret key - public endpoint
        Route::get('login_with_secret_key', [LoginWithTokenApiController::class, 'loginWithSecretKey'])
            ->name('login_with_secret_key');
        
        // Generate admin token - protected endpoint
        Route::post('generate_admin_login_token', [LoginWithTokenApiController::class, 'generateToken'])
            ->middleware(['auth','admin'])
            ->name('generate_admin_login_token');
        
        // Cleanup expired tokens - internal endpoint
        Route::post('cleanup_expired_tokens', [LoginWithTokenApiController::class, 'cleanupExpiredTokens'])
            ->middleware(['auth','admin'])
            ->name('cleanup_expired_tokens');
    });
