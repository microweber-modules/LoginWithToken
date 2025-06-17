<?php

namespace Modules\LoginWithToken\Console\Commands;

use Illuminate\Console\Command;
use Modules\LoginWithToken\Models\UserTempLoginToken;

class CleanupExpiredTokens extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'microweber:cleanup-expired-login-tokens';

    /**
     * The console command description.
     */
    protected $description = 'Clean up expired login tokens (older than 30 minutes)';    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deletedCount = UserTempLoginToken::cleanupExpired();

        $this->info("Cleaned up {$deletedCount} expired login tokens.");
        
        return 0;
    }
}
