<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRunItem extends Model
{
    protected $fillable = [
        'payroll_run_id', 'employee_id', 'basic_salary', 'total_allowances',
        'overtime_amount', 'total_deductions', 'gross_amount', 'net_amount',
        'present_days', 'leave_days', 'absent_days', 'late_minutes', 'worked_minutes', 'attendance_overtime_minutes',
        'absence_days', 'absence_deduction', 'late_deduction', 'attendance_overtime_amount', 'pay_rule_notes', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'total_allowances' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'absence_days' => 'decimal:2',
            'absence_deduction' => 'decimal:2',
            'late_deduction' => 'decimal:2',
            'attendance_overtime_amount' => 'decimal:2',
        ];
    }

    public function payrollRun()
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
