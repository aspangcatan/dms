<?php

namespace App\Console\Commands;

use App\Services\DocumentAccessService;
use Illuminate\Console\Command;

/** Keeps stored statuses and history up to date. Expired access is already refused without it. */
class ExpireAccess extends Command
{
    protected $signature = 'access:expire';

    protected $description = 'Mark document access and shares that passed their end date as expired';

    public function handle(DocumentAccessService $access): int
    {
        ['expired' => $expired, 'failed' => $failed] = $access->expireLapsedAccess();
        $this->info("{$expired} marked as expired, {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
