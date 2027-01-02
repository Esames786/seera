<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EquipmentAsset;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Client request of 1 January 2027 (Tabish, voice note): a saved equipment document (insurance, registration …) could only be
 * viewed or downloaded; an expired one could not be renewed, corrected or removed. The Documents section of the equipment,
 * customer and supplier edit forms now lets an authorized user change the details, replace the file or delete the row on save.
 */
class RecordDocumentEditingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function file(string $name = 'insurance.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 120, 'application/pdf');
    }

    /** @return array<string, mixed> */
    private function assetData(string $code): array
    {
        return ['asset_code' => $code, 'name' => 'Roller '.$code, 'asset_type' => 'equipment', 'ownership_type' => 'owned', 'meter_type' => 'hours'];
    }

    private function asset(array $documents): EquipmentAsset
    {
        $code = 'DOC-'.++$this->seq;
        $this->post(route('admin.equipment.store'), $this->assetData($code) + ['new_documents' => $documents])->assertSessionHasNoErrors();

        return EquipmentAsset::where('asset_code', $code)->firstOrFail();
    }

    public function test_saved_equipment_document_details_can_be_changed_and_insurance_expiry_follows(): void
    {
        $asset = $this->asset([['document_type' => 'insurance', 'document_number' => 'INS-1', 'issue_date' => '2026-01-01', 'expiry_date' => '2026-12-31', 'file' => $this->file()]]);
        $document = $asset->documents()->sole();

        $this->get(route('admin.equipment.edit', $asset))
            ->assertOk()
            ->assertSee('Saved documents')
            ->assertSee('name="existing_documents['.$document->id.'][expiry_date]"', false)
            ->assertSee('Delete on save')
            ->assertSee('Expired');

        $this->put(route('admin.equipment.update', $asset), $this->assetData($asset->asset_code) + ['status' => 'available', 'existing_documents' => [
            $document->id => ['document_type' => 'insurance', 'document_number' => 'INS-2027', 'issue_date' => '2027-01-01', 'expiry_date' => '2027-12-31'],
        ]])->assertSessionHasNoErrors()->assertRedirect();

        $document->refresh();
        $this->assertSame('INS-2027', $document->document_number);
        $this->assertSame('2027-12-31', $document->expiry_date->toDateString());
        $this->assertSame('2027-12-31', $asset->fresh()->insurance_expiry_date->toDateString());
        $this->assertSame('valid', $document->expiryState());
        $this->assertDatabaseHas('activity_logs', ['action' => 'Updated document', 'module' => 'Equipment']);
        $this->get(route('admin.equipment.edit', $asset))->assertSee('Valid');
    }

    public function test_saved_equipment_document_file_can_be_replaced_and_the_old_file_is_removed(): void
    {
        $asset = $this->asset([['document_type' => 'insurance', 'expiry_date' => '2026-06-30', 'file' => $this->file('old-policy.pdf')]]);
        $document = $asset->documents()->sole();
        $oldPath = $document->getAttribute('path');
        Storage::disk('local')->assertExists($oldPath);

        $this->put(route('admin.equipment.update', $asset), $this->assetData($asset->asset_code) + ['status' => 'available', 'existing_documents' => [
            $document->id => ['document_type' => 'insurance', 'expiry_date' => '2027-06-30', 'file' => $this->file('new-policy.pdf')],
        ]])->assertSessionHasNoErrors();

        $document->refresh();
        $this->assertSame('new-policy.pdf', $document->original_filename);
        $this->assertNotSame($oldPath, $document->getAttribute('path'));
        Storage::disk('local')->assertExists($document->getAttribute('path'));
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertSame(1, $asset->documents()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'Replaced document', 'module' => 'Equipment']);
        $this->get(route('admin.equipment.documents.file', [$asset, $document->id]))->assertOk();
    }

    public function test_saved_equipment_document_can_be_deleted_on_save(): void
    {
        $asset = $this->asset([
            ['document_type' => 'registration', 'file' => $this->file('registration.pdf')],
            ['document_type' => 'insurance', 'file' => $this->file('insurance.pdf')],
        ]);
        $registration = $asset->documents()->where('document_type', 'registration')->sole();
        $insurance = $asset->documents()->where('document_type', 'insurance')->sole();
        $path = $registration->getAttribute('path');

        $this->put(route('admin.equipment.update', $asset), $this->assetData($asset->asset_code) + ['status' => 'available', 'existing_documents' => [
            $registration->id => ['document_type' => 'registration', 'delete' => '1'],
            $insurance->id => ['document_type' => 'insurance'],
        ]])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('equipment_documents', ['id' => $registration->id]);
        $this->assertDatabaseHas('equipment_documents', ['id' => $insurance->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Deleted document', 'module' => 'Equipment']);
    }

    public function test_other_assets_documents_are_ignored_and_bad_rows_are_rejected_without_changes(): void
    {
        $mine = $this->asset([['document_type' => 'permit', 'document_number' => 'P-1', 'file' => $this->file()]]);
        $other = $this->asset([['document_type' => 'permit', 'document_number' => 'P-OTHER', 'file' => $this->file()]]);
        $foreign = $other->documents()->sole();

        $this->put(route('admin.equipment.update', $mine), $this->assetData($mine->asset_code) + ['status' => 'available', 'existing_documents' => [
            $foreign->id => ['document_type' => 'permit', 'document_number' => 'HIJACKED', 'delete' => '1'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame('P-OTHER', $foreign->fresh()->document_number);

        $own = $mine->documents()->sole();
        $this->put(route('admin.equipment.update', $mine), $this->assetData($mine->asset_code) + ['status' => 'available', 'existing_documents' => [
            $own->id => ['document_type' => 'permit', 'document_number' => 'P-2', 'issue_date' => '2027-02-01', 'expiry_date' => '2027-01-01'],
        ]])->assertSessionHasErrors(['existing_documents.'.$own->id.'.expiry_date']);
        $this->assertSame('P-1', $own->fresh()->document_number);

        $this->put(route('admin.equipment.update', $mine), $this->assetData($mine->asset_code) + ['status' => 'available', 'existing_documents' => [
            $own->id => ['document_type' => 'not-a-type'],
        ]])->assertSessionHasErrors(['existing_documents.'.$own->id.'.document_type']);
    }

    public function test_customer_saved_documents_follow_the_same_rules(): void
    {
        $this->post(route('admin.master.customers.store'), ['name' => 'Doc Customer', 'type' => 'Company', 'status' => 'active', 'new_documents' => [
            ['document_type' => 'cr', 'document_number' => 'CR-1', 'expiry_date' => '2026-03-01', 'file' => $this->file('cr.pdf')],
            ['document_type' => 'vat', 'file' => $this->file('vat.pdf')],
        ]])->assertSessionHasNoErrors();
        $customer = Customer::where('name', 'Doc Customer')->firstOrFail();
        $cr = $customer->documents()->where('document_type', 'cr')->sole();
        $vat = $customer->documents()->where('document_type', 'vat')->sole();
        $vatPath = $vat->getAttribute('path');

        $this->get(route('admin.master.customers.edit', $customer))->assertOk()->assertSee('Saved documents')->assertSee('Delete on save');

        $this->put(route('admin.master.customers.update', $customer), ['name' => 'Doc Customer', 'type' => 'Company', 'status' => 'active', 'existing_documents' => [
            $cr->id => ['document_type' => 'cr', 'document_number' => 'CR-2027', 'expiry_date' => '2028-03-01', 'file' => $this->file('cr-renewed.pdf')],
            $vat->id => ['document_type' => 'vat', 'delete' => '1'],
        ]])->assertSessionHasNoErrors();

        $cr->refresh();
        $this->assertSame('CR-2027', $cr->document_number);
        $this->assertSame('cr-renewed.pdf', $cr->original_filename);
        $this->assertSame('2028-03-01', $cr->expiry_date->toDateString());
        $this->assertDatabaseMissing('customer_documents', ['id' => $vat->id]);
        Storage::disk('local')->assertMissing($vatPath);
        $this->assertSame(1, $customer->documents()->count());
        $this->assertSame(2, DB::table('activity_logs')->where('module', 'Customers')->whereIn('action', ['Replaced document', 'Deleted document'])->count());
    }

    public function test_equipment_edit_shows_the_saved_documents_in_arabic(): void
    {
        $asset = $this->asset([['document_type' => 'insurance', 'expiry_date' => '2026-01-31', 'file' => $this->file()]]);
        $this->admin->update(['language' => 'Arabic']);

        $this->get(route('admin.equipment.edit', $asset))
            ->assertOk()
            ->assertSee('المستندات المحفوظة')
            ->assertSee('حذف عند الحفظ')
            ->assertDontSee('Saved documents');
    }
}
