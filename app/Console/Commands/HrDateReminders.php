<?php

namespace App\Console\Commands;

use App\Services\Notifications\HrDateReminders as Reminders;
use Illuminate\Console\Command;

class HrDateReminders extends Command
{
    protected $signature = 'seera:hr-date-reminders {--send : Create the in-app reminders; otherwise report only}';

    protected $description = 'Daily HR date alerts (probation end, non-renewal notice, work permit and visa expiry); dry-run by default';

    public function handle(Reminders $reminders): int
    {
        $due = $reminders->due();
        if (! $this->option('send')) {
            $this->line('Dry run: '.$due->count().' HR date reminder(s) inside their alert window; nothing sent.');
            foreach ($due as $item) {
                $this->line('  - '.$item['event'].' | '.$item['reference'].' | lead '.$item['lead'].' days');
            }

            return self::SUCCESS;
        }
        if (! config('seera.hr_reminders.enabled')) {
            $this->error('HR date reminders are disabled. Set SEERA_HR_REMINDERS_ENABLED=true before scheduling delivery.');

            return self::FAILURE;
        }
        $this->line('In-app HR reminders created: '.$reminders->publish());

        return self::SUCCESS;
    }
}
