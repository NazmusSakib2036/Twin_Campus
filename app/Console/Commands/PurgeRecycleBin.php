<?php

namespace App\Console\Commands;

use App\Services\RecycleBinService;
use Illuminate\Console\Command;

class PurgeRecycleBin extends Command
{
    protected $signature = 'recycle-bin:purge';

    protected $description = 'Automatically permanently delete Recycle Bin entries that have exceeded the Super Admin configured retention period.';

    public function handle(RecycleBinService $recycleBinService): int
    {
        $purged = $recycleBinService->purgeExpired();
        $this->info("Recycle Bin purge completed. Permanently deleted {$purged} expired item(s).");

        return self::SUCCESS;
    }
}

