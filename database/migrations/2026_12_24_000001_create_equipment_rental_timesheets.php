<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Equipment rental timesheets (client request, December 2026): a rental contract per
 * machine + customer PO, one monthly timesheet per contract with hours per day, the
 * hourly rate from the PO value, VAT, and the customer invoice raised from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('equipment_assets', 'owner_name')) {
            Schema::table('equipment_assets', function (Blueprint $table) {
                $table->string('owner_name', 120)->nullable()->after('ownership_type');
            });
        }

        if (! Schema::hasTable('equipment_rental_contracts')) {
            Schema::create('equipment_rental_contracts', function (Blueprint $table) {
                $table->id();
                $table->string('contract_number', 40);
                $table->foreignId('equipment_asset_id')->constrained('equipment_assets')->restrictOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('operator_employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('po_number', 80)->nullable();
                $table->string('subject', 150)->nullable();
                $table->decimal('po_value', 15, 2)->default(0);
                $table->unsignedSmallInteger('working_days')->default(26);
                $table->decimal('hours_per_day', 4, 1)->default(10);
                $table->decimal('monthly_hours', 8, 2)->default(260);
                $table->decimal('hourly_rate', 14, 6)->default(0);
                $table->decimal('overtime_rate', 14, 6)->default(0);
                $table->decimal('vat_rate', 5, 2)->default(15);
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->string('status', 16)->default('active');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique('contract_number', 'eq_rental_contracts_number_unique');
                $table->index(['equipment_asset_id', 'status'], 'eq_rental_contracts_asset_status_idx');
                $table->index(['customer_id', 'status'], 'eq_rental_contracts_customer_status_idx');
            });
        }

        if (! Schema::hasTable('equipment_rental_timesheets')) {
            Schema::create('equipment_rental_timesheets', function (Blueprint $table) {
                $table->id();
                $table->string('timesheet_number', 40);
                $table->foreignId('contract_id')->constrained('equipment_rental_contracts')->restrictOnDelete();
                $table->foreignId('equipment_asset_id')->constrained('equipment_assets')->restrictOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('operator_employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('regular_hours', 8, 2)->default(0);
                $table->decimal('overtime_hours', 8, 2)->default(0);
                $table->decimal('total_hours', 8, 2)->default(0);
                $table->decimal('hourly_rate', 14, 6)->default(0);
                $table->decimal('overtime_rate', 14, 6)->default(0);
                $table->decimal('regular_amount', 15, 2)->default(0);
                $table->decimal('overtime_amount', 15, 2)->default(0);
                $table->decimal('taxable_amount', 15, 2)->default(0);
                $table->decimal('vat_rate', 5, 2)->default(15);
                $table->decimal('vat_amount', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status', 16)->default('draft');
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('customer_invoice_id')->nullable()->constrained('customer_invoices')->nullOnDelete();
                $table->timestamp('attendance_synced_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique('timesheet_number', 'eq_rental_timesheets_number_unique');
                $table->unique(['contract_id', 'period_start'], 'eq_rental_timesheets_contract_period_unique');
                $table->index(['equipment_asset_id', 'period_start'], 'eq_rental_timesheets_asset_period_idx');
                $table->index(['customer_id', 'status'], 'eq_rental_timesheets_customer_status_idx');
            });
        }

        if (! Schema::hasTable('equipment_rental_timesheet_days')) {
            Schema::create('equipment_rental_timesheet_days', function (Blueprint $table) {
                $table->id();
                $table->foreignId('timesheet_id')->constrained('equipment_rental_timesheets')->cascadeOnDelete();
                $table->date('work_date');
                $table->decimal('regular_hours', 5, 2)->default(0);
                $table->decimal('overtime_hours', 5, 2)->default(0);
                $table->boolean('is_off')->default(false);
                $table->timestamps();
                $table->unique(['timesheet_id', 'work_date'], 'eq_rental_timesheet_days_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_rental_timesheet_days');
        Schema::dropIfExists('equipment_rental_timesheets');
        Schema::dropIfExists('equipment_rental_contracts');
        if (Schema::hasColumn('equipment_assets', 'owner_name')) {
            Schema::table('equipment_assets', fn (Blueprint $table) => $table->dropColumn('owner_name'));
        }
    }
};
