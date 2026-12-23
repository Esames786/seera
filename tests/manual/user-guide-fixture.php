<?php

// CLI-only, fresh disposable SQLite training data. Never uses an existing database.
require __DIR__.'/../../vendor/autoload.php';
$root = realpath($argv[1] ?? '');
if (PHP_SAPI !== 'cli' || ! $root || ! preg_match('/^seera-guide-[a-f0-9]{32}$/', basename($root))) {
    throw new RuntimeException('A uniquely named disposable training directory is required.');
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite'
    || realpath(config('database.connections.sqlite.database')) !== realpath($root.'/training.sqlite')
    || config('zatca.production_enabled')) {
    throw new RuntimeException('Refusing a nonisolated database.');
}
if (($argv[2] ?? '') === 'state') {
    $state = [];
    foreach (Illuminate\Support\Facades\DB::select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name") as $table) {
        if (str_starts_with($table->name, 'sqlite_')
            || in_array($table->name, ['users', 'activity_logs', 'sessions', 'cache', 'cache_locks'], true)) continue;
        $rows = Illuminate\Support\Facades\DB::select('SELECT * FROM "'.str_replace('"', '""', $table->name).'" ORDER BY rowid');
        $state[$table->name] = ['rows' => count($rows), 'sha256' => hash('sha256', json_encode($rows))];
    }
    echo json_encode($state, JSON_PRETTY_PRINT);
    exit;
}
function unlinkedTrainingEmployee(): App\Models\Employee
{
    $found = App\Models\Employee::where('employee_code', 'GUIDE-EMP-01')->first();
    if ($found) return $found;
    $copy = App\Models\Employee::firstOrFail()->replicate();
    $copy->forceFill(['employee_code' => 'GUIDE-EMP-01', 'first_name' => 'Sara', 'last_name' => 'Training',
        'email' => 'sara.training@example.test', 'user_id' => null, 'iqama_number' => null,
        'passport_number' => null, 'iban' => null, 'insurance_number' => null, 'driving_license_number' => null])->save();
    return $copy;
}
if (($argv[2] ?? '') === 'complete-fixture' && is_file($root.'/fixture.private.json')) {
    $facts = json_decode(file_get_contents($root.'/fixture.private.json'), true, flags: JSON_THROW_ON_ERROR);
    $facts['ids']['unlinked_employee'] = unlinkedTrainingEmployee()->id;
    file_put_contents($root.'/fixture.private.json', json_encode($facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "Synthetic employee lookup fixture ready.\n";
    exit;
}
if (Illuminate\Support\Facades\DB::select("SELECT name FROM sqlite_master WHERE type='table'")) {
    throw new RuntimeException('Refusing to overwrite a nonempty training database.');
}
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => Database\Seeders\DatabaseSeeder::class, '--force' => true]);
$admin = App\Models\User::where('email', 'admin@example.com')->firstOrFail();
$password = bin2hex(random_bytes(20));
$admin->forceFill(['name' => 'Training Administrator', 'email' => 'trainer@example.test',
    'username' => 'training.admin', 'password' => Illuminate\Support\Facades\Hash::make($password),
    'must_change_password' => false, 'password_changed_at' => now(), 'language' => 'English'])->save();
foreach (App\Models\User::whereKeyNot($admin->id)->get() as $user) {
    $user->forceFill(['name' => 'Training User '.$user->id, 'email' => 'training-'.$user->id.'@example.test'])->save();
}
$customer = App\Models\Customer::firstOrFail();
$customer->update(['name' => 'Al Noor Training Development', 'code' => 'CUS-TRAIN-01', 'email' => 'customer@example.test', 'contact_person' => 'Training Customer Contact']);
$supplier = App\Models\Supplier::firstOrFail();
$supplier->update(['name' => 'Gulf Training Materials', 'code' => 'SUP-TRAIN-01', 'email' => 'supplier@example.test', 'contact_person' => 'Training Supplier Contact']);
$project = App\Models\Project::firstOrFail();
$project->update(['name' => 'Training Warehouse Renovation', 'code' => 'PRJ-TRAIN-01', 'customer_id' => $customer->id]);
$site = App\Models\Site::where('project_id', $project->id)->firstOrFail();
$site->update(['name' => 'Training Main Site']);
$employee = App\Models\Employee::firstOrFail();
$employee->update(['first_name' => 'Ahmed', 'last_name' => 'Training', 'email' => 'employee@example.test',
    'joining_date' => now()->subDays(150)->toDateString(), 'probation_end_date' => now()->addDays(30)->toDateString(),
    'contract_end_date' => now()->addDays(75)->toDateString(), 'work_permit_number' => 'WP-TRAIN-01', 'work_permit_expiry_date' => now()->addDays(45)->toDateString()]);
$employee->visas()->create(['visa_type' => 'multiple', 'duration_days' => 90, 'start_date' => now()->subDays(20)->toDateString(),
    'end_date' => now()->addDays(70)->toDateString(), 'visa_number' => 'EV-TRAIN-2026', 'status' => 'active', 'notes' => 'Training visa, fictional.']);
$trainingShift = App\Models\Shift::first();
foreach (range(1, 12) as $dayOffset) {
    $day = now()->startOfMonth()->addDays($dayOffset - 1);
    if ($day->isFriday() || $day->gt(now())) continue;
    $employee->attendanceRecords()->updateOrCreate(['attendance_date' => $day->toDateString()], [
        'shift_id' => $trainingShift?->id, 'project_id' => $project->id, 'site_id' => $site->id,
        'check_in' => $dayOffset % 4 === 0 ? '08:40:00' : '08:00:00', 'check_out' => $dayOffset % 5 === 0 ? '22:00:00' : '17:00:00',
        'late_minutes' => $dayOffset % 4 === 0 ? 40 : 0, 'overtime_minutes' => $dayOffset % 5 === 0 ? 300 : 0,
        'status' => $dayOffset % 4 === 0 ? 'late' : 'present', 'source' => 'manual', 'geofence_status' => 'unknown']);
}
$excavator = App\Models\EquipmentAsset::updateOrCreate(['asset_code' => 'EQ-TRAIN-02'], ['name' => 'Wheel Excavator', 'asset_type' => 'vehicle', 'registration_number' => '3517-TRN',
    'ownership_type' => 'rented', 'owner_name' => 'Training Owner', 'status' => 'available', 'meter_type' => 'hours', 'current_meter' => 0, 'created_by' => $admin->id]);
$rentalRules = App\Support\Equipment\RentalTimesheetRules::current();
$rentalMonth = now()->subMonthNoOverflow()->startOfMonth();
$rentalContract = App\Models\EquipmentRentalContract::updateOrCreate(['contract_number' => 'RC-TRAIN-01'], ['equipment_asset_id' => $excavator->id, 'customer_id' => $customer->id,
    'project_id' => $project->id, 'operator_employee_id' => $employee->id, 'po_number' => 'PO-TRAIN-4471', 'subject' => $rentalRules->get('subject'), 'po_value' => 18000,
    'working_days' => 26, 'hours_per_day' => 10, 'monthly_hours' => 260, 'hourly_rate' => 69.230769, 'overtime_rate' => 69.230769, 'vat_rate' => 15,
    'start_date' => $rentalMonth->toDateString(), 'status' => 'active', 'created_by' => $admin->id]);
$rentalService = app(App\Services\Equipment\RentalTimesheetService::class);
$rentalSheet = $rentalService->open($rentalContract, $rentalMonth, $admin, $rentalRules);
$rentalHours = [];
foreach ($rentalSheet->days as $sheetDay) {
    $rentalHours[$sheetDay->work_date->toDateString()] = ['regular' => $sheetDay->is_off ? '' : ($sheetDay->work_date->day === 3 ? '6.5' : '10'), 'overtime' => $sheetDay->work_date->day === 12 ? '2' : ''];
}
$rentalService->saveHours($rentalSheet, $rentalHours, 'Training timesheet, fictional hours.', $admin, App\Support\Equipment\RentalTimesheetRules::fromArray(['sync_attendance' => false] + $rentalRules->values));
App\Models\CompanyProfile::first()?->update(['name' => 'SEERA Training Company', 'name_ar' => 'شركة سيرا للتدريب', 'email' => 'company@example.test', 'website' => null, 'logo_path' => null]);
$manifest = ['synthetic' => true, 'id' => basename($root), 'source' => trim(shell_exec('git rev-parse HEAD')),
    'user' => $admin->email, 'password' => $password,
    'ids' => ['customer' => $customer->id, 'supplier' => $supplier->id, 'project' => $project->id,
        'site' => $site->id, 'employee' => $employee->id, 'user' => $admin->id,
        'item' => App\Models\Item::firstOrFail()->id, 'warehouse' => App\Models\Warehouse::firstOrFail()->id,
        'unlinked_employee' => unlinkedTrainingEmployee()->id, 'rental_timesheet' => $rentalSheet->id, 'rental_contract' => $rentalContract->id]];
file_put_contents($root.'/fixture.private.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Fresh synthetic training fixture ready. Credentials remain in its private directory.\n";
