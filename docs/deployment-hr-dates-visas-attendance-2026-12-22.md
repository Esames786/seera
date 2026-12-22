# HR dates, exit / re-entry visas, reminders and attendance sheet — deployment guide, 22 December 2026

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22` (base `c9a4e0c`; the server was found at `48ea709` of the same clean-start line, so this release also carries the November record-controls UI hotfix b1818c2 and its reviewed `public/build.zip`). Release commit: see the branch log. Scope note: [client-requirements-2026-12-22.md](client-requirements-2026-12-22.md).

**What changes on the server:** code (including the November UI hotfix, with its build ZIP extracted to `public/build`), one migration (`2026_12_22_000001_add_hr_dates_and_employee_visas`: three nullable employee columns, the `employee_visas` table, four nullable reference columns on payroll items), Arabic entries, user guide pages. No Composer change, no new asset build (`public/build.zip` unchanged), no seeder, no data reset, no ZATCA change. The migration is additive and resumable; existing rows are untouched.

**Operator switches (.env, optional):** `SEERA_HR_REMINDERS_ENABLED=true` turns on the daily in-app reminders (probation end 14 days before, non-renewal notice date 7 days before, work permit 30 days before, visa half its length before and at most 30 days). Defaults for the day counts are in `.env.example` (`SEERA_HR_*`). Reminders are delivered by the Laravel scheduler at 08:05; the scheduler needs the usual cPanel cron `* * * * * /opt/cpanel/ea-php83/root/usr/bin/php /home/techbrit/seera/artisan schedule:run` (check with `artisan schedule:list`). Without the cron, run `artisan seera:hr-date-reminders --send` by hand.

## 1. Read-only preflight

```bash
cd ~/seera
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
git rev-parse --short HEAD                                  # expected 48ea709
git status --short --untracked-files=no                     # only public/.htaccess / public/build.zip overrides
$PHP artisan migrate:status | grep -c Pending               # expected 0
$PHP artisan schedule:list | grep -E 'overdue|hr-date'       # shows the two reminder commands
```

## 2. Deploy

```bash
(
set -euo pipefail
cd ~/seera
umask 077
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
BRANCH=feature/seera-hr-dates-visas-attendance-2026-12-22
PREVIOUS_SHA=48ea709
DBNAME=techbrit_seera_clean
DBUSER=techbrit_seera_clean

test -x "$PHP"; command -v mysqldump >/dev/null
test "$(git rev-parse --short HEAD)" = "$PREVIOUS_SHA"
test -z "$(git diff --cached --name-only)"
CHANGES="$(mktemp "$HOME/seera-changes.XXXXXX")"
git diff --name-only > "$CHANGES"
while IFS= read -r p; do case "$p" in public/.htaccess|public/build.zip|'') ;; *) echo "STOP: review local change: $p"; exit 1 ;; esac; done < "$CHANGES"
git fetch origin "refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"
RELEASE="$(git rev-parse "origin/$BRANCH")"
git merge-base --is-ancestor HEAD "$RELEASE"
git diff --quiet "$PREVIOUS_SHA" "$RELEASE" -- composer.json composer.lock   # the build ZIP changes (hotfix), verified by hash in the script
test "$(git diff --name-only "$PREVIOUS_SHA" "$RELEASE" -- database/migrations | wc -l)" = 1

CNF="$(mktemp "$HOME/seera-my.XXXXXX")"
read -r -s -p "MySQL password for $DBUSER: " DBPW; echo
printf '[client]\nhost=127.0.0.1\nport=3306\nuser=%s\npassword=%s\n' "$DBUSER" "$DBPW" > "$CNF"; unset DBPW

$PHP artisan down
BACKUP_DIR="$(mktemp -d "$HOME/seera-pre-hr-dates-$(date +%Y%m%d-%H%M).XXXXXX")"
printf 'Private backup folder: %s\n' "$BACKUP_DIR"
git rev-parse HEAD > "$BACKUP_DIR/previous-head.txt"
cp -p .env "$BACKUP_DIR/env.private"
mysqldump --defaults-extra-file="$CNF" --quick --no-tablespaces --skip-lock-tables --single-transaction "$DBNAME" > "$BACKUP_DIR/before.sql"
test -s "$BACKUP_DIR/before.sql"

git restore --source=HEAD -- public/build.zip
if git show-ref --verify --quiet "refs/heads/$BRANCH"; then git switch "$BRANCH"; git merge --ff-only "$RELEASE"; else git switch --create "$BRANCH" --track "origin/$BRANCH"; fi
test "$(git rev-parse HEAD)" = "$RELEASE"
cmp -s .env "$BACKUP_DIR/env.private"
$PHP artisan optimize:clear
if [ -f composer.phar ]; then $PHP composer.phar dump-autoload --optimize --no-interaction; else PATH="$(dirname "$PHP"):$PATH" composer dump-autoload --optimize --no-interaction; fi
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== "techbrit_seera_clean" || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } echo "Database target and ZATCA guard: OK\n";'
$PHP artisan migrate --force --path=database/migrations/2026_12_22_000001_add_hr_dates_and_employee_visas.php
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $s=Schema::connection(null); foreach (["probation_end_date","work_permit_number","work_permit_expiry_date"] as $c) { if (!$s->hasColumn("employees",$c)) throw new RuntimeException("missing employees.$c"); } if (!$s->hasTable("employee_visas")) throw new RuntimeException("missing employee_visas"); foreach (["absent_days","late_minutes","worked_minutes","attendance_overtime_minutes"] as $c) { if (!$s->hasColumn("payroll_run_items",$c)) throw new RuntimeException("missing payroll_run_items.$c"); } echo "Schema: OK\n";'
test "$($PHP artisan migrate:status | grep -c Pending || true)" = 0
$PHP artisan view:cache
$PHP artisan seera:hr-date-reminders            # dry run: lists what would be reminded today, sends nothing
$PHP artisan list | grep -F seera:hr-date-reminders
test -s docs/user-guide/VISUAL-EXAMPLES.html && test -s docs/user-guide/VISUAL-EXAMPLES-AR.html
rm -f "$CNF" "$CHANGES"
git log -1 --oneline
$PHP artisan up
printf 'Release installed. Keep the private folder: %s\n' "$BACKUP_DIR"
)
```

## 3. After the deploy

- Log in as the Super Admin: HR Dashboard shows the two new cards and the Upcoming HR Dates table; Employee View shows Probation End, Non-renewal Notice Due, Work Permit and the Exit / Re-entry Visas block; Employee Edit / Manage has the Visas tab and the Probation End field; Employee View → Attendance → Monthly sheet opens the sheet; Payroll Run → Sheet links work; User Guide → Visual Examples shows the three new screens.
- Enable reminders when HR is ready: add `SEERA_HR_REMINDERS_ENABLED=true` to `.env`, run `$PHP artisan config:clear` (only if a config cache exists) and check `$PHP artisan seera:hr-date-reminders` (dry run) then `--send` once by hand; later runs come from the scheduler.
- Rollback: `git switch feature/seera-clean-start-two-accounts-2026-11-11` at the recorded previous head, `artisan optimize:clear`, `view:cache`, `artisan up`. The added columns and the empty `employee_visas` table are harmless to the previous code; restore `before.sql` only if data must be reverted.

Production ZATCA stays disabled. No pay rule changes are included (sprint D awaits the owner's policy answers).

**Authoritative script:** `scripts/deploy/2026-12-22-hr-dates.sh` on the branch (fetch it with `git show origin/<branch>:scripts/deploy/2026-12-22-hr-dates.sh > /tmp/seera-deploy.sh`). It derives the database name and user from the installed `.env`, requires the name `techbrit_seera_clean`, verifies the build ZIP hash and extracts it, and stops before `artisan up` on any failed check.

## Outcome, 22 December 2026

Deployed by the owner from the cPanel terminal with the script above: server moved from `48ea709` to `f75f7a0`, migration `2026_12_22_000001_add_hr_dates_and_employee_visas` ran (99 ms), schema check OK, build ZIP hash verified and extracted, Blade cache rebuilt, `seera:hr-date-reminders` dry run listed 4 upcoming reminders, site reopened; backup folder `~/seera-pre-hr-dates-20261222-0557.*`. One defect in the first version of the script: `grep -c Pending | grep -qx 0` exits non-zero under `pipefail` when there is no pending migration, which stopped the run after the schema check while the site was still in maintenance; the remaining steps were run by hand and the script is corrected above. `SEERA_HR_REMINDERS_ENABLED` is not yet set on the server, so reminders are dry-run only until the operator enables them.
