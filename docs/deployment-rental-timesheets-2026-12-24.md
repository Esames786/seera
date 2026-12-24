# Deployment: rental contracts and rental timesheets (24 December 2026)

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22`, deployed on top of the 23 December pay-rules release (server at `c3e0f59`). Delivers the client's machine timesheet (WhatsApp, 23 December): Rental Contracts, Rental Timesheets with the hours-per-day grid, Timesheet Rules (company defaults, changeable) and Create Customer Invoice; Pay Rules gains the working-days divisor.

## What changes on the server

| Item | Change |
|---|---|
| Code | New controllers, service, models, views and routes under Equipment; sidebar link *Rental Timesheets*; Pay Rules option; 177 Arabic strings |
| Database | One additive migration: `owner_name` on `equipment_assets`; tables `equipment_rental_contracts`, `equipment_rental_timesheets`, `equipment_rental_timesheet_days` |
| Data | Nothing stored changes. No seeder, no reset. Existing payroll runs and invoices untouched |
| Composer / frontend build | No change (`composer.lock` and `public/build.zip` identical) |
| ZATCA | No change; production ZATCA stays disabled |
| Permissions | Uses the existing Equipment module: view / create / edit / approve / post; invoicing also needs Accounts Receivable create. Roles that should approve timesheets need Equipment — approve granted on the Roles screen |

## Preflight (local, done before the push)

- `php artisan test --filter=RentalTimesheetTest` and the Equipment / Payroll / Attendance / GoLiveReset / permission regressions.
- Full accelerated Laravel suite and JavaScript tests.
- User-guide capture (51 desktop + 4 mobile screens per language) and the guide validator.

## Deploy (cPanel Terminal, unattended)

```bash
cd ~/seera
git fetch origin feature/seera-hr-dates-visas-attendance-2026-12-22
git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/deploy/2026-12-24-rental-timesheets.sh > /tmp/seera-deploy.sh
bash -n /tmp/seera-deploy.sh
bash /tmp/seera-deploy.sh
```

The script refuses to run unless the server is at `c3e0f59`, the only local changes are `public/.htaccess` / `public/build.zip`, and the release adds exactly this one migration. It reads the dump credentials from the installed `.env` through the application config into a 0600 temp file removed on exit, takes `before.sql`, `.env`, `.htaccess` and the previous HEAD into a private `~/seera-pre-rental-<date>.XXXXXX` folder, puts the site in maintenance, fast-forwards, runs the one migration, verifies the schema and the rules in force, caches views, checks the new routes and reopens the site.

## After-deploy checks

| Screen | Check |
|---|---|
| Equipment & Vehicles | Buttons *Rental Contracts* and *Rental Timesheets*; sidebar shows *Rental Timesheets* |
| Timesheet Rules | Shows 26 working days × 10 hours = 260 hours, Friday off, VAT 15 %; example 69.23 / 17,757.69 |
| Rental Contracts → + New | Pick the excavator, client, operator, PO 18,000, 26 days, 10 hours: preview shows 260 h · SAR 69.23; Save |
| Rental Timesheets → + New Timesheet | Contract + November 2026 → grid with Fridays highlighted; *Fill 10 h* → totals 260 h / 18,000.00 / VAT 2,700.00; Save |
| Timesheet page | Approve → Print opens the landscape sheet; Create Customer Invoice → draft invoice on Accounts Receivable with the same amounts |
| Operator → Attendance Sheet | Present records with hours for the days entered |
| Pay Rules | Daily rate divisor offers *Monthly wage ÷ working days* with *Working days per month* 26 |
| Arabic | Same screens in Arabic |

## Rollback

`git switch` back to `c3e0f59`, `php artisan optimize:clear && php artisan view:cache`, then `php artisan migrate:rollback --path=database/migrations/2026_12_24_000001_create_equipment_rental_timesheets.php --force` (drops the three tables and the column) or restore `before.sql` from the private folder.

## Deploy outcome, 24 December 2026

Run by the owner in the cPanel Terminal with `bash /tmp/seera-deploy.sh` (unattended script, credentials read from the installed `.env`). Result:

- Started from `c3e0f59`, finished at `7ce6844` on `feature/seera-hr-dates-visas-attendance-2026-12-22`.
- Database target and ZATCA guard: OK (`techbrit_seera_clean`, production ZATCA disabled).
- Migration `2026_12_24_000001_create_equipment_rental_timesheets` ran (only migration of the release).
- Schema check OK; timesheet rules in force: shipped defaults (26 working days × 10 hours = 260 hours, hourly rate = PO ÷ standard hours, Friday off, VAT 15 %, overtime at the same hourly rate, operator attendance filled from the timesheet).
- Blade templates cached, application live, `EXIT=0`.
- Private rollback folder kept on the server: `/home/techbrit/seera-pre-rental-20261224.*` (previous HEAD, local-changes patch, `.env`, `.htaccess`, build, storage/app, SQL dump).

After-deploy HTTP check from outside: `/login` 200; `/admin/equipment/timesheets`, `/admin/equipment/rentals`, `/admin/equipment/timesheet-rules` and the user guide pages redirect to login (302) as expected for signed-out requests. Guide images are inlined in the HTML, so no separate image URL exists.

Tinker check on the server after the deploy (read-only): HEAD `7ce6844`, database `techbrit_seera_clean`, migration batch 4, table `equipment_rental_timesheet_days` present, column `equipment_assets.owner_name` present, timesheet rules = working_days 26, hours_per_day 10.0, weekly_off friday, vat_rate 15.0, overtime_multiplier 1.0, sync_attendance true, subject "Supply of Rental Machines"; `zatca.production_enabled` false.
