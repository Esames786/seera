# Deployment: Monthly Attendance entry (31 December 2026)

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22`, on top of the 24 December release (server at `7ce6844`).

## What changes

The client's voice notes of 30 December (forwarded with the Manual Attendance screen): "select the user, select the month, the whole month's sheet appears, enter every date's check-in and check-out there, not day by day". Delivered as:

- **HR → Attendance → Monthly Entry** (screen HR-ATT-006): employee + month → every day of the month on one screen, typed as **hours per day** (Regular Hours / Over Time, the paper timesheet) or as **check-in and check-out** (*Enter as* switch), *Fill working days*, *Clear*, **Save Month**, **Print Month Sheet** (paper layout with days across, totals, Prepared / Approved / Signature / Date). Both modes write ordinary attendance records, so the register, the Attendance Sheet, the HR dashboard and payroll read them unchanged. GPS days stay as captured; future days are locked.
- **Monthly Entry Rules** (HR-ATT-007): default entry (hours), users may switch (yes), weekly off day (Friday), day start (07:00), hours per working day (10); Restore Default Rules. Stored in `app_settings` under `hr.monthly_attendance_rules` only once saved.
- Buttons: Attendance register → *Monthly Entry*; Manual Attendance → *Enter a whole month*; Attendance Sheet → *Monthly Entry*.
- Fix: the Attendance Sheet month selector and the Rental Timesheet month (new timesheet, list filter) parsed `YYYY-MM` with today's day number, so on the 31st a 30-day month rolled over to the next month (a November timesheet opened on 31 December would have been December). All three now parse the first of the month; the new screen does too.
- User guide 1.27: two new screens per language (53 desktop + 4 mobile per edition, 114 images), sections HR-ATT-006 / 007, screen index rows.

No migration, no Composer or frontend build change, no seeder, no data reset, no ZATCA change.

## Deploy (cPanel Terminal, unattended)

```bash
cd ~/seera
git fetch origin feature/seera-hr-dates-visas-attendance-2026-12-22
git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/deploy/2026-12-31-monthly-attendance.sh > /tmp/seera-deploy.sh
bash -n /tmp/seera-deploy.sh
bash /tmp/seera-deploy.sh; echo EXIT=$?
```

The script refuses to run unless the server is at `7ce6844`, the only local changes are `public/.htaccess` / `public/build.zip`, and the release adds no migration, Composer or build change. It takes a database dump (credentials from the installed `.env`, never typed), puts the site in maintenance, fast-forwards, rebuilds the autoloader and the view cache, checks the database name, the production-ZATCA flag, the rules class and the new routes, and reopens the site.

## After-deploy checks

| Screen | Check |
|---|---|
| Attendance register | *Monthly Entry* button next to *+ Manual Attendance* |
| Monthly Entry | Pick an employee and last month: 30 / 31 rows, Fridays marked *(off)*, *Fill working days with 10 h* fills the empty working days, totals update, Save Month reports "N days saved" |
| Enter as: Check-in and check-out | Same month shows Check In / Check Out columns with the worked hours of the saved days |
| Print Month Sheet | Landscape sheet with days across, Regular Hours / Over Time / Status rows, totals box, signature lines |
| Attendance Sheet | The same days appear with hours worked; totals match |
| Monthly Entry Rules | 07:00, 10 hours, Friday, hours per day; change and Restore Default Rules work (Attendance edit) |
| Arabic | Same screens in Arabic |

## Rollback

`git switch` back to `7ce6844`, `php artisan optimize:clear && php artisan view:cache`. No migration to undo; a saved `hr.monthly_attendance_rules` row in `app_settings` is harmless and can be deleted.

## Deploy outcome, 31 December 2026

Deployed by the owner (server at `bb6bad9`); the client entered November 2026 for SP-007 the same day and printed the month sheet.

## Follow-up release, 1 January 2027 (client feedback of 31 December)

- Total Hours = regular + overtime on every row and in the totals row (10 + 2 reads 12; a Friday with 5 overtime hours only reads 5:00; totals 260 + 30 = 290 like the printed sheet). The live totals script had overwritten the column heading instead of the totals cell.
- Printed sheets (monthly attendance and rental timesheet) keep their coloured headers and yellow off-day columns; browsers drop backgrounds by default.
- Summary card *Total hours (incl. overtime)*; guide text and screenshots refreshed.

Deploy with `scripts/deploy/2027-01-01-monthly-attendance-fixes.sh` (same procedure as above; expects the server at `bb6bad9`; code only):

```bash
cd ~/seera
git fetch origin feature/seera-hr-dates-visas-attendance-2026-12-22
git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/deploy/2027-01-01-monthly-attendance-fixes.sh > /tmp/seera-deploy.sh
bash -n /tmp/seera-deploy.sh
bash /tmp/seera-deploy.sh; echo EXIT=$?
```

Not a code issue, answered to the client: a payroll run lists employees only after **Process Payroll** (the run PR-202611-02 was still *Draft, not processed yet*). Under investigation with a read-only server check: the client reports employee bank names / IBANs missing on employees entered earlier; no December release touches employee rows (no migration on 31 December; 24 December added equipment columns only).

## Deploy outcome, 1 January 2027

The owner ran `scripts/deploy/2027-01-01-monthly-attendance-fixes.sh` in the cPanel Terminal at 01:57 server time. Result: `EXIT=0`, server at 40fcd32 (fast-forward from bb6bad9, 66 files, code only), private backup folder `~/seera-pre-monthly-fix-20270101-0157.QcA42Q`, monthly entry rules still at the shipped defaults, application live.

### Employee bank-field check (read-only), same session

`scripts/ops/check-employee-bank-fields.sh` reported 41 employees, 38 with an IBAN and 4 with a bank name. 37 employees were re-edited by the client's HR user between 17:18 and 20:36 on 31 December 2026 (activity log "Updated employee"), which is when the IBANs were re-entered. The dump line of that script printed "IBANs: 0" for every dump, including the one taken after the re-entry: the grep pattern used a backslash-escaped backtick inside single quotes, which GNU grep reads as a buffer-start anchor, so it never matched. The pattern is fixed (`grep -F`). Whether the older dumps (22, 23, 24 and 31 December) hold bank names or IBANs is therefore still unknown.

`scripts/ops/compare-employee-bank-dumps.php` (new, read-only) parses the `employees` table out of every `~/seera-pre-*/before.sql`, lists each employee's IBAN (masked to the last 4 characters) and bank name per dump next to the live value, and prints RESTORABLE (empty now, present in a dump) and DIFFERENT (IBAN changed) findings plus employee edits per day. Run from `~/seera`:

```
cd ~/seera && git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/ops/compare-employee-bank-dumps.php > /tmp/compare-bank.php && /opt/cpanel/ea-php83/root/usr/bin/php /tmp/compare-bank.php
```

Any restore is done by hand from that output only after the owner and the client confirm the values; the script itself never writes.

### Result of the dump comparison, 1 January 2027

Run on the server with `scripts/ops/compare-employee-bank-dumps.php` (after teaching it the host's mysqldump layout: `VALUES` on its own line, one row per line). Every pre-deploy dump from 22 December onwards already shows the same picture as the live table before the client's re-entry: 41 employees, 5 with an IBAN, 4 with a bank name. The 1 January dump and the live table show 38 IBANs (re-entered by the client's HR user on 31 December) and still 4 bank names. No dump holds a bank name or IBAN that is missing now, and none of the 5 old IBANs differ from today's. The only older database copy on the host is `~/seera-pre-77b91bb.Q4ERPJ/database.sql.gz` from 10 November 2026, taken before the clean-start database and before these employees were created (29 and 30 November), so it cannot help. The employee rows therefore had no IBAN/bank name on 22 December already; whatever happened, happened between creation (29–30 November) and 22 December, a period with no application-level backup. JetBackup 5 is installed on the host but its page did not load in the automated browser; the owner can check it by hand for a database snapshot of `techbrit_seera_clean` dated 1–21 December.
