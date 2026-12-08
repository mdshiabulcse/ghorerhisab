<?php

namespace App\Console\Commands;

use App\Services\DemoPurgeService;
use Illuminate\Console\Command;

class PurgeDemoCommand extends Command
{
    protected $signature = 'ghorerhisab:purge-demo
                            {--force : Run without confirmation}';

    protected $description = 'Delete all demo/general users and their transactions; keep super admin';

    public function handle(DemoPurgeService $purge): int
    {
        if (! $this->option('force') && ! $this->confirm('Delete every non-admin user and their data? Super admin is kept.')) {
            $this->warn('Cancelled.');

            return self::FAILURE;
        }

        $result = $purge->purgeDemoUsers();

        $this->info("Deleted users: {$result['deleted_users']}");
        $this->info("Kept users (admin role): {$result['kept_users']}");
        $this->info("Kept manage admins: {$result['kept_admins']}");

        return self::SUCCESS;
    }
}
