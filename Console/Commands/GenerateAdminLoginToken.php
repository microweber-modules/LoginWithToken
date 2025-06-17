<?php

namespace Modules\LoginWithToken\Console\Commands;

use Illuminate\Console\Command;
use Modules\LoginWithToken\Models\UserTempLoginToken;
use MicroweberPackages\User\Models\User;

class GenerateAdminLoginToken extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'microweber:generate-admin-login-token {--user_id= : The user ID to generate token for} {--username= : The username to generate token for}';

    /**
     * The console command description.
     */
    protected $description = 'Generate a temporary login token for admin users';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userId = $this->option('user_id');
        $username = $this->option('username');

        // Find the user
        $user = null;
        
        if ($userId) {
            $user = User::where('id', $userId)
                ->where('is_admin', 1)
                ->where('is_active', 1)
                ->first();
        } elseif ($username) {
            $user = User::where('username', $username)
                ->where('is_admin', 1)
                ->where('is_active', 1)
                ->first();
        } else {
            // Find first admin user
            $user = User::where('is_admin', 1)
                ->where('is_active', 1)
                ->first();
        }        if (!$user) {
            $this->error('No active admin user found.');
            return 1;
        }

        // Create token
        $tempToken = UserTempLoginToken::createForUser($user->id, '127.0.0.1');

        $this->info("Login token generated for user: {$user->username} (ID: {$user->id})");
        $this->info("Token: {$tempToken->token}");
        $this->info("Login URL: " . url("/api/login_with_secret_key?key={$tempToken->token}"));
        $this->warn("This token will expire in 30 minutes.");
        
        return 0;
    }
}
