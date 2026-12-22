<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * December HR requests: probation end, work permit expiry (the non-renewal notice date
 * is derived from the contract end date and not stored), exit / re-entry visas and the
 * attendance totals kept on each payroll item for reference. Additive and resumable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'probation_end_date')) {
                $table->date('probation_end_date')->nullable()->after('contract_end_date');
            }
            if (! Schema::hasColumn('employees', 'work_permit_number')) {
                $table->string('work_permit_number', 50)->nullable()->after('passport_expiry_date');
            }
            if (! Schema::hasColumn('employees', 'work_permit_expiry_date')) {
                $table->date('work_permit_expiry_date')->nullable()->after('work_permit_number');
            }
        });

        if (! Schema::hasTable('employee_visas')) {
            Schema::create('employee_visas', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->string('visa_type', 10);
                $table->unsignedSmallInteger('duration_days');
                $table->date('start_date');
                $table->date('end_date');
                $table->string('visa_number', 60)->nullable();
                $table->string('status', 20)->default('active');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['employee_id', 'end_date']);
            });
        }

        Schema::table('payroll_run_items', function (Blueprint $table) {
            foreach (['absent_days', 'late_minutes', 'worked_minutes', 'attendance_overtime_minutes'] as $column) {
                if (! Schema::hasColumn('payroll_run_items', $column)) {
                    $table->unsignedInteger($column)->nullable()->after('leave_days');
                }
            }
        });

        // The two new standard document types join the catalogue like the September ones; existing rows stay.
        $existing = DB::table('lookup_values')->where('type', 'document_type')->pluck('value')->all();
        $rows = [];
        foreach (['Work Permit' => 25, 'Exit / Re-entry Visa' => 26] as $value => $sort) {
            if (! in_array($value, $existing, true)) {
                $rows[] = ['type' => 'document_type', 'value' => $value, 'sort_order' => $sort, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()];
            }
        }
        if ($rows !== []) {
            DB::table('lookup_values')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_visas');
        Schema::table('payroll_run_items', function (Blueprint $table) {
            $table->dropColumn(['absent_days', 'late_minutes', 'worked_minutes', 'attendance_overtime_minutes']);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['probation_end_date', 'work_permit_number', 'work_permit_expiry_date']);
        });
    }
};
