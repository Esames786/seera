<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\EmployeeDocument;
use App\Models\EmployeeVisa;
use App\Models\Employee;
use App\Models\EndOfServiceRecord;
use App\Models\LeaveRequest;
use App\Models\OvertimeRecord;
use App\Models\PayrollRun;
use Illuminate\View\View;

class HrDashboardController extends Controller
{
    public function index(): View
    {
        $canViewAttendance = request()->user()->hasPermission('Attendance', 'view');
        $canViewPayroll = request()->user()->hasPermission('Payroll', 'view');
        $today = now()->toDateString();
        $expiryWindow = now()->addDays(60)->toDateString();

        $onLeaveToday = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $currentPayroll = $canViewPayroll ? PayrollRun::where('payroll_month', now()->month)
            ->where('payroll_year', now()->year)
            ->latest('id')
            ->first() : null;

        return view('admin.hr.dashboard', [
            'canViewAttendance' => $canViewAttendance,
            'canViewPayroll' => $canViewPayroll,
            'totalEmployees' => Employee::count(),
            'activeEmployees' => Employee::where('status', 'active')->count(),
            'presentToday' => $canViewAttendance ? AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'present')->count() : null,
            'lateToday' => $canViewAttendance ? AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'late')->count() : null,
            'absentToday' => $canViewAttendance ? AttendanceRecord::whereDate('attendance_date', $today)->where('status', 'absent')->count() : null,
            'onLeaveToday' => $onLeaveToday,
            'pendingLeaves' => LeaveRequest::where('status', 'pending')->count(),
            'pendingOvertime' => $canViewPayroll ? OvertimeRecord::where('status', 'pending')->count() : null,
            'currentPayroll' => $currentPayroll,
            'expiringIqamas' => Employee::whereNotNull('iqama_expiry_date')
                ->whereDate('iqama_expiry_date', '<=', $expiryWindow)
                ->count(),
            'expiringDocuments' => EmployeeDocument::whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', $expiryWindow)
                ->count(),
            'pendingEosb' => $canViewPayroll ? EndOfServiceRecord::where('status', 'draft')->count() : null,
            'pendingPayrollApprovals' => $canViewPayroll ? PayrollRun::whereIn('status', ['draft', 'processed'])->count() : null,
            'expiringEmployees' => Employee::with(['department', 'designation'])
                ->whereNotNull('iqama_expiry_date')
                ->whereDate('iqama_expiry_date', '<=', $expiryWindow)
                ->orderBy('iqama_expiry_date')
                ->limit(6)
                ->get(),
            'expiringWorkPermits' => Employee::whereNotNull('work_permit_expiry_date')->whereDate('work_permit_expiry_date', '<=', $expiryWindow)->count(),
            'expiringVisas' => EmployeeVisa::where('status', 'active')->whereDate('end_date', '<=', $expiryWindow)->whereHas('employee')->count(),
            'upcomingHrDates' => $this->upcomingHrDates($expiryWindow),
            'recentLeaves' => LeaveRequest::with(['employee', 'leaveType'])
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }

    /**
     * Probation ends, non-renewal notice dates, work permit and visa expiries due within the
     * window (client request, December 2026), oldest first; past dates up to 30 days back stay
     * visible so a missed date is not silently dropped.
     *
     * @return \Illuminate\Support\Collection<int, array{item: string, employee: Employee, date: \Illuminate\Support\Carbon}>
     */
    private function upcomingHrDates(string $expiryWindow): \Illuminate\Support\Collection
    {
        $floor = now()->subDays(30)->startOfDay();
        $rows = collect();
        Employee::with('department')->where('status', 'active')->orderBy('id')->chunkById(200, function ($employees) use (&$rows, $expiryWindow, $floor) {
            foreach ($employees as $employee) {
                foreach (['Probation ends' => $employee->probationEndDate(), 'Non-renewal notice due' => $employee->noticeDueDate(), 'Work permit expires' => $employee->work_permit_expiry_date] as $item => $date) {
                    if ($date && $date->toDateString() <= $expiryWindow && $date->gte($floor)) {
                        $rows->push(['item' => $item, 'employee' => $employee, 'date' => $date->copy()]);
                    }
                }
            }
        });
        EmployeeVisa::with('employee.department')->where('status', 'active')->whereDate('end_date', '<=', $expiryWindow)->whereDate('end_date', '>=', $floor->toDateString())
            ->get()->each(fn (EmployeeVisa $visa) => $visa->employee ? $rows->push(['item' => 'Visa expires', 'employee' => $visa->employee, 'date' => $visa->end_date->copy()]) : null);

        return $rows->sortBy(fn ($row) => $row['date']->timestamp)->values()->take(12);
    }
}
