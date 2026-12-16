<?php

namespace App\Console\Commands;

use App\Services\AccessReminderService;
use Illuminate\Console\Command;

class RemindAccessEnding extends Command
{
    protected $signature = 'access:remind';

    protected $description = 'Remind doctors whose document access ends soon';

    public function handle(AccessReminderService $reminders): int
    {
        $this->info("{$reminders->sendDue()} reminded.");

        return self::SUCCESS;
    }
}
