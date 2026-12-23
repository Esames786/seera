# Attendance pay rules — deployment guide, 23 December 2026

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22` (same branch as the 22 December release; the server is at `f75f7a0`). The release adds one screen, **HR → Payroll → Pay Rules** (HR-PAY-006), one company-wide rule set with shipped defaults, and the attendance-driven amounts on every payroll row.

**What changes on the server:** code, one migration (`2026_12_23_000001_add_app_settings_and_attendance_pay_rules`: the `app_settings` key / value table and five additive columns on `payroll_run_items`: `absence_days`, `absence_deduction`, `late_deduction`, `attendance_overtime_amount`, `pay_rule_notes`, all defaulted or nullable). No Composer change, no frontend build change, no seeder, no data reset, no `.env` change, no ZATCA change.

**Business effect:** from the first payroll run processed after the deploy, absent days, half days, approved unpaid leave and late minutes are deducted and overtime minutes are paid under the defaults (daily rate = (basic + allowances) ÷ 30, 8 hours a day, late minutes at the minute rate, overtime on the basic hourly rate × 1.5, approved overtime records still paid unless linked to a counted attendance day). Runs already processed keep their stored amounts until someone reprocesses them. An administrator or any user with Payroll edit changes the rules on the screen; "Attendance affects pay = No" restores the earlier fixed monthly pay. Accounting is unchanged (gross = net + deductions on every row).

## 1. Read-only preflight

```bash
cd ~/seera
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
git rev-parse --short HEAD                                  # expected f75f7a0
git status --short --untracked-files=no                     # only public/.htaccess / public/build.zip overrides
$PHP artisan migrate:status | grep -c Pending               # expected 0
```

## 2. Deploy

Fetch the guarded script from the branch and run it; it reads the database credentials from the installed `.env` for the backup dump (nothing is typed or printed), verifies the starting revision, the single migration and the unchanged Composer / build files, puts the site in maintenance, backs up `.env`, `.htaccess` and the database, fast-forwards, migrates, checks the schema and the rules in force, rebuilds the Blade cache and reopens the site.

```bash
cd ~/seera
git fetch origin feature/seera-hr-dates-visas-attendance-2026-12-22
git show origin/feature/seera-hr-dates-visas-attendance-2026-12-22:scripts/deploy/2026-12-23-pay-rules.sh > /tmp/seera-deploy.sh
bash -n /tmp/seera-deploy.sh && bash /tmp/seera-deploy.sh
```

If a step fails after `artisan down`, the site stays in maintenance: send the output; do not continue by hand. Rollback = `git switch --detach f75f7a0`, `artisan optimize:clear`, `view:cache`, `artisan up` (the migration is additive and may stay).

## 3. After the deploy

| Screen | Check |
|---|---|
| HR Registers → Pay Rules | Opens; "Shipped defaults are in use"; worked example shows daily rate 150.00 |
| Payroll → Pay Rules button | Visible on the payroll list |
| Payroll run → Process (a draft or processed run) | Deductions column shows absence / late amounts where attendance has them; net never negative |
| Payslip | Absence Deduction (days), Late Deduction (minutes), Attendance Overtime (hours) lines and the daily rate note |
| Arabic interface | Pay Rules screen fully translated |
| Activity Log | "Updated attendance pay rules" after a save; "Restored default attendance pay rules" after a restore |

## Outcome



Deployed 23 December 2026 from the cPanel terminal with the unattended script (`c3e0f59` on the branch): server moved from `f75f7a0` to `c3e0f59`; migration `2026_12_23_000001_add_app_settings_and_attendance_pay_rules` ran (53 ms); schema check OK; rules in force reported as the shipped defaults; Blade cache rebuilt; site live; exit code 0. Private backup folder `~/seera-pre-pay-rules-20261223-0058.*` (database dump 621,365 bytes, `.env`, `.htaccess`, previous head); the credentials temp file was removed by the script. An earlier attempt with the interactive password prompt stalled until the web-terminal session was aborted and changed nothing on the server, which is why the script now reads the dump credentials from the installed `.env`.
