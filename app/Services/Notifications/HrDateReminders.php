<?php

namespace App\Services\Notifications;

use App\Models\Employee;
use App\Models\EmployeeVisa;
use App\Models\User;
use App\Notifications\HrDateNotification;
use App\Services\UserAccessScopeService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

/**
 * HR date reminders (client request, December 2026): probation end, the non-renewal
 * notice date (contract end minus the notice period), work permit expiry and exit /
 * re-entry visa expiry. Each rule opens an alert window of a configurable number of
 * days before its target date; inside the window one in-app notification per
 * recipient, employee, rule and target date is created, so a daily run never repeats
 * an alert and a rerun on the same day changes nothing.
 */
class HrDateReminders
{
    public const EVENTS = ['probation_ending', 'notice_due', 'work_permit_expiring', 'visa_expiring'];

    /**
     * @return Collection<int, array{event: string, employee: Employee, target: Carbon, lead: int, reference: string}>
     */
    public function due(?CarbonInterface $today = null): Collection
    {
        $today = Carbon::instance($today ?? today())->startOfDay();
        $config = config('seera.hr_reminders', []);
        $items = collect();
        $within = fn (?CarbonInterface $target, int $lead) => $target
            && $target->copy()->startOfDay()->gte($today)
            && $target->copy()->startOfDay()->subDays(max(0, $lead))->lte($today);

        Employee::withoutGlobalScope('user_access')->where('status', 'active')->orderBy('id')
            ->chunkById(200, function ($employees) use (&$items, $config, $within) {
                foreach ($employees as $employee) {
                    $rules = [
                        'probation_ending' => [$employee->probationEndDate(), (int) ($config['probation_alert_days'] ?? 14)],
                        'notice_due' => [$employee->noticeDueDate(), (int) ($config['notice_alert_days'] ?? 7)],
                        'work_permit_expiring' => [$employee->work_permit_expiry_date, (int) ($config['work_permit_alert_days'] ?? 30)],
                    ];
                    foreach ($rules as $event => [$target, $lead]) {
                        if ($within($target, $lead)) {
                            $items->push($this->item($event, $employee, Carbon::instance($target), $lead));
                        }
                    }
                }
            });

        EmployeeVisa::with('employee')->where('status', 'active')
            ->whereDate('end_date', '>=', $today->toDateString())->orderBy('id')
            ->chunkById(200, function ($visas) use (&$items, $within) {
                foreach ($visas as $visa) {
                    $lead = EmployeeVisa::alertLeadDays((int) $visa->duration_days);
                    if ($visa->employee && $visa->employee->status === 'active' && $within($visa->end_date, $lead)) {
                        $items->push($this->item('visa_expiring', $visa->employee, $visa->end_date->copy(), $lead));
                    }
                }
            });

        return $items;
    }

    /** @return array{event: string, employee: Employee, target: Carbon, lead: int, reference: string} */
    private function item(string $event, Employee $employee, Carbon $target, int $lead): array
    {
        return [
            'event' => $event, 'employee' => $employee, 'target' => $target->startOfDay(), 'lead' => $lead,
            'reference' => $employee->employee_code.' · '.$employee->name.' · '.$target->toDateString(),
        ];
    }

    /** HR readers inside their record scope, plus the employee's own linked account. */
    public function canReceive(User $actor, Employee $employee): bool
    {
        if ($actor->status !== 'active') {
            return false;
        }
        if ($employee->user_id && (int) $employee->user_id === (int) $actor->id && config('seera.hr_reminders.notify_employee', true)) {
            return true;
        }
        if (! $actor->hasPermission('HR', 'view')) {
            return false;
        }

        return $this->visibleEmployeeIds($actor, [$employee->id]) !== [];
    }

    /**
     * The employee IDs among the given ones the actor may see: all of them for an HR reader
     * within record scope, plus the actor's own employee record.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    public function visibleEmployeeIds(User $actor, array $ids): array
    {
        if ($actor->status !== 'active' || $ids === []) {
            return [];
        }
        $visible = [];
        if (config('seera.hr_reminders.notify_employee', true)) {
            $own = Employee::withoutGlobalScope('user_access')->where('user_id', $actor->id)->whereIn('id', $ids)->pluck('id')->all();
            $visible = array_merge($visible, array_map('intval', $own));
        }
        if ($actor->hasPermission('HR', 'view')) {
            $query = Employee::query();
            (new UserAccessScopeService)->apply($query, $query->getModel(), $actor);
            $visible = array_merge($visible, array_map('intval', $query->whereIn('id', $ids)->pluck('id')->all()));
        }

        return array_values(array_unique($visible));
    }

    /** Create the missing notifications for every due item; returns how many were created. */
    public function publish(?CarbonInterface $today = null): int
    {
        if (! config('seera.hr_reminders.enabled')) {
            return 0;
        }
        $today = Carbon::instance($today ?? today())->startOfDay();
        $created = 0;
        foreach ($this->due($today) as $item) {
            $created += DB::transaction(function () use ($item, $today) {
                $delivered = 0;
                User::where('status', 'active')->orderBy('id')->chunkById(100, function ($users) use ($item, $today, &$delivered) {
                    foreach ($users as $actor) {
                        if (! $this->canReceive($actor, $item['employee'])) {
                            continue;
                        }
                        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'seera:hr-date:'.$actor->getMorphClass().':'.$actor->id.':'.$item['event'].':'.$item['employee']->id.':'.$item['target']->toDateString())->toString();
                        $notice = $actor->notifications()->firstOrCreate(['id' => $id], [
                            'type' => HrDateNotification::class,
                            'data' => [
                                'event' => $item['event'], 'module' => 'HR',
                                'source_type' => 'employee', 'source_id' => (int) $item['employee']->id,
                                'reference' => $item['reference'], 'target_date' => $item['target']->toDateString(),
                                'reminder_date' => $today->toDateString(),
                            ],
                        ]);
                        $delivered += (int) $notice->wasRecentlyCreated;
                    }
                });

                return $delivered;
            }, 3);
        }

        return $created;
    }
}
