# Deployment: editable saved documents (2 January 2027)

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22`. Server expected at 40fcd32 (the 1 January release). Code only: no migration, no Composer or build change, no seeder, no data reset, production ZATCA stays disabled.

## What changes

Client request of 1 January 2027 (Tabish, voice note with the equipment Edit screenshot: "documents only have View, no edit, no change, no delete; an expired insurance cannot be renewed", and the employee Documents tab: "we need same").

- The **Documents** section of the equipment, customer and supplier **Edit** forms (`resources/views/components/admin/record-documents.blade.php`) lists every saved document as an editable row: type, number, issue date, expiry date, validity badge (Valid / Expiring soon / Expired / Unknown), file name with View / Download, a file chooser to replace the file, and a **Delete on save** checkbox. Read-only views (customer / supplier View, users without Equipment create) keep the old list.
- `App\Services\RecordUploads::existingDocuments()` applies the rows inside the parent transaction: details updated, file replaced (old file removed after commit) or row deleted (file removed after commit). Only the record's own document ids are honoured; others are ignored. Validation: known type, expiry not before issue, PDF / JPG / PNG / WebP up to 10 MB. Activity log: Updated / Replaced / Deleted document. A registration or insurance document with an expiry date updates the asset's expiry, the same rule as the workspace upload.
- Permissions unchanged: the update routes already require Equipment edit, Customers edit or Suppliers edit.
- Arabic: 3 new keys (1,669 total).
- User guide 1.28 (equipment section) and the client "Issues & Fixes" page (new "January 2027 feedback" table, points J27-01 to J27-04).

## Verification before release

- `RecordDocumentEditingTest` 6/6 (details + expiry follow, replace + old file removed, delete on save, foreign ids ignored + bad rows rejected, customer rules, Arabic).
- Regressions and the accelerated full suite: see the outcome section below.

## Deploy (owner, cPanel Terminal)

```
cd ~/seera && git fetch origin feature/seera-hr-dates-visas-attendance-2026-12-22 && git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/deploy/2027-01-02-record-documents.sh > /tmp/seera-deploy.sh && bash -n /tmp/seera-deploy.sh && bash /tmp/seera-deploy.sh; echo EXIT=$?
```

The script verifies the server is at 40fcd32, dumps the database to a private `~/seera-pre-docs-edit-*` folder, puts the site in maintenance, fast-forwards, rebuilds the autoload and view cache, checks the database target and ZATCA guard, and brings the site back. Rollback: `git switch --detach 40fcd32`, `artisan optimize:clear`, `artisan view:cache`, `artisan up`.

## After deploy

1. Operations → Equipment & Vehicles → the roller with the expired insurance → Edit → Documents: the Insurance row shows **Expired**; choose the new policy file, set the new expiry, Save. The row shows **Valid**, the old file is gone, Activity shows "Replaced document".
2. Customer → Edit → Documents: the same rows appear.
3. User Guide → Issues & Fixes: the "January 2027 feedback" table.

## Verification outcome, 2 January 2027

- `RecordDocumentEditingTest` 6/6 (56 assertions).
- Accelerated full suite (ParaTest, 8 workers, OPcache): 989/989 passed.
- JavaScript tests 12/12. Guide rebuilt and validated (8 pages, 639 links, 114 images, 13 client issue rows).
- New-year note: `EquipmentCostTest`, `EmployeeHrContextTest` and `ClientChangeRequestsRound3Test` assumed the current year is 2026 (the seeder's VAT periods and the leave balance are relative to today); they now freeze time at 15 December 2026 before seeding. No application code changed for that.
