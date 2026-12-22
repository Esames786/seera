<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeVisa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeVisaPanelTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        $this->employee = Employee::firstOrFail();
    }

    private function panel(array $query = [])
    {
        return $this->getJson(route('admin.hr.employees.workspace.panel', [$this->employee, 'visas'] + $query));
    }

    public function test_visas_panel_renders_inside_the_employee_workspace_with_its_fields_and_help(): void
    {
        $html = $this->panel()->assertOk()->json('html');
        $this->assertStringContainsString('Exit / Re-entry Visas', $html);
        foreach (['visa_type', 'duration_days', 'start_date', 'end_date', 'visa_number', 'status', 'notes'] as $field) {
            $this->assertStringContainsString('name="'.$field.'"', $html);
        }
        $this->assertStringContainsString('Single entry', $html);
        $this->assertStringContainsString('at most 30 days before', $html);
        $this->get(route('admin.hr.employees.edit', $this->employee))->assertOk()->assertSee('data-employee-related="visas"', false);
    }

    public function test_save_defaults_the_end_date_to_start_plus_duration_and_lists_the_alert_date(): void
    {
        $this->postJson(route('admin.hr.employees.workspace.save', [$this->employee, 'visas']), [
            'employee_id' => $this->employee->id, 'visa_type' => 'single', 'duration_days' => 30, 'start_date' => '2026-12-20',
            'visa_number' => 'EV-1001', 'status' => 'active', '_save_action' => 'stay',
        ])->assertOk()->assertJsonPath('message', 'Saved successfully. This section is up to date.');

        $visa = $this->employee->visas()->sole();
        $this->assertSame('2027-01-19', $visa->end_date->toDateString());
        $this->assertSame('2027-01-04', $visa->alertDate()->toDateString());
        $this->assertSame(auth()->id(), $visa->created_by);
        $html = $this->panel()->json('html');
        $this->assertStringContainsString('EV-1001', $html);
        $this->assertStringContainsString('2027-01-04', $html);
        $this->assertStringContainsString('Single entry', $html);

        // Explicit end date and an edit of the saved record keep the same row.
        $this->postJson(route('admin.hr.employees.workspace.save', [$this->employee, 'visas']), [
            'employee_id' => $this->employee->id, 'record_id' => $visa->id, 'visa_type' => 'multiple', 'duration_days' => 90,
            'start_date' => '2026-12-20', 'end_date' => '2027-03-01', 'visa_number' => 'EV-1001', 'status' => 'active',
        ])->assertOk();
        $this->assertSame(1, $this->employee->visas()->count());
        $this->assertSame('2027-03-01', $visa->fresh()->end_date->toDateString());
        $this->assertSame('multiple', $visa->fresh()->visa_type);
    }

    public function test_validation_rejects_unknown_duration_type_and_end_before_start(): void
    {
        $this->postJson(route('admin.hr.employees.workspace.save', [$this->employee, 'visas']), [
            'employee_id' => $this->employee->id, 'visa_type' => 'triple', 'duration_days' => 45, 'start_date' => '2026-12-20', 'end_date' => '2026-12-01', 'status' => 'active',
        ])->assertStatus(422)->assertJsonValidationErrors(['visa_type', 'duration_days', 'end_date']);
        $this->assertSame(0, EmployeeVisa::count());
    }

    public function test_delete_action_removes_the_visa_and_foreign_employee_records_are_refused(): void
    {
        $visa = $this->employee->visas()->create(['visa_type' => 'single', 'duration_days' => 60, 'start_date' => '2026-12-01', 'end_date' => '2027-01-30', 'status' => 'active']);
        $other = Employee::where('id', '!=', $this->employee->id)->firstOrFail();
        $this->postJson(route('admin.hr.employees.workspace.action', [$other, 'visas', $visa->id, 'delete']))->assertNotFound();
        $this->postJson(route('admin.hr.employees.workspace.action', [$this->employee, 'visas', $visa->id, 'delete']))->assertOk();
        $this->assertSame(0, EmployeeVisa::count());
    }

    public function test_work_permit_document_updates_the_employee_summary_and_the_type_lists_are_extended(): void
    {
        $this->employee->documents()->create(['document_type' => 'Work Permit', 'document_number' => 'WP-77', 'expiry_date' => '2027-06-30', 'status' => 'active']);
        $this->employee->syncDocumentSummary();
        $this->assertSame('WP-77', $this->employee->fresh()->work_permit_number);
        $this->assertSame('2027-06-30', $this->employee->fresh()->work_permit_expiry_date->toDateString());
        $this->assertTrue(\App\Models\EmployeeDocument::types()->contains('Exit / Re-entry Visa'));
    }
}
