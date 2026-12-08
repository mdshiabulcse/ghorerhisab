<?php

namespace App\Console\Commands;

use App\Services\UserErrorLogService;
use Illuminate\Console\Command;

class PruneLogsCommand extends Command
{
    protected $signature = 'ghorerhisab:prune-logs {--days=15 : Keep this many days}';

    protected $description = 'Delete Laravel daily logs and user error rows older than N days';

    public function handle(UserErrorLogService $logs): int
    {
        $days = max(1, (int) $this->option('days'));
        $result = $logs->pruneOlderThan($days);

        $this->info('Pruned '.count($result['deleted_files']).' log file(s), '.$result['deleted_rows'].' user error row(s). Keep days: '.$days);

        foreach ($result['deleted_files'] as $file) {
            $this->line(' - '.$file);
        }

        return self::SUCCESS;
    }
}
