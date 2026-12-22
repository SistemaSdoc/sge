<?php

namespace App\Console\Commands;

use App\Models\Central\DeveloperErrorEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('developer-errors:prune')]
#[Description('Remove error events older than the configured retention period')]
class PruneDeveloperErrorEvents extends Command
{
    public function handle(): int
    {
        $retentionDays = (int) config('developer_errors.retention_days');
        $deleted = DeveloperErrorEvent::query()
            ->where('occurred_at', '<', now()->subDays($retentionDays))
            ->delete();

        $this->info("Removed {$deleted} developer error event(s).");

        return self::SUCCESS;
    }
}
