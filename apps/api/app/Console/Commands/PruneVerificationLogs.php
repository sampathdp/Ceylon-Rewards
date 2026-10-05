<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('verification:prune {--days= : Keep this many days (default: security.verification_log_retention_days)}')]
#[Description('Delete card verification log rows older than the retention window')]
class PruneVerificationLogs extends Command
{
    public function handle(): int
    {
        $option = $this->option('days');
        $days = $option === null ? (int) config('security.verification_log_retention_days') : (int) $option;

        if ($days < 1) {
            $this->components->error('Retention must be at least 1 day.');

            return self::FAILURE;
        }

        // An explicit query-builder delete: the model is append-only, and purging is a deliberate act (see AppendOnly).
        $deleted = 0;
        do {
            $batch = VerificationLog::query()->where('verified_at', '<', now()->subDays($days))->limit(5000)->delete();
            $deleted += $batch;
        } while ($batch === 5000);

        $this->components->twoColumnDetail('Verification logs deleted', (string) $deleted);

        return self::SUCCESS;
    }
}
