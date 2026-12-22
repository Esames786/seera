<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attendance pay rules (client request, December 2026): a small key / value settings
 * store for business rules an administrator may change from the screen, and the
 * attendance-driven amounts stored on every payroll row (absence, late, overtime from
 * attendance) so a payslip explains itself. Resumable: every step checks first.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->json('value')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('payroll_run_items', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_run_items', 'absence_days')) {
                $table->decimal('absence_days', 6, 2)->default(0)->after('attendance_overtime_minutes');
            }
            if (! Schema::hasColumn('payroll_run_items', 'absence_deduction')) {
                $table->decimal('absence_deduction', 12, 2)->default(0)->after('absence_days');
            }
            if (! Schema::hasColumn('payroll_run_items', 'late_deduction')) {
                $table->decimal('late_deduction', 12, 2)->default(0)->after('absence_deduction');
            }
            if (! Schema::hasColumn('payroll_run_items', 'attendance_overtime_amount')) {
                $table->decimal('attendance_overtime_amount', 12, 2)->default(0)->after('late_deduction');
            }
            if (! Schema::hasColumn('payroll_run_items', 'pay_rule_notes')) {
                $table->text('pay_rule_notes')->nullable()->after('attendance_overtime_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_run_items', function (Blueprint $table) {
            foreach (['absence_days', 'absence_deduction', 'late_deduction', 'attendance_overtime_amount', 'pay_rule_notes'] as $column) {
                if (Schema::hasColumn('payroll_run_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        Schema::dropIfExists('app_settings');
    }
};
