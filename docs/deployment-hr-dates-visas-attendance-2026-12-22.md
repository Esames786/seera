# HR dates, exit / re-entry visas, reminders and attendance sheet — deployment guide, 22 December 2026

Branch `feature/seera-hr-dates-visas-attendance-2026-12-22` (base `c9a4e0c`, the clean-start line installed on the server). Release commit: see the branch log. Scope note: [client-requirements-2026-12-22.md](client-requirements-2026-12-22.md).

**What changes on the server:** code, one migration (`2026_12_22_000001_add_hr_dates_and_employee_visas`: three nullable employee columns, the `employee_visas` table, four nullable reference columns on payroll items), Arabic entries, user guide pages. No Composer change, no new asset build (`public/build.zip` unchanged), no seeder, no data reset, no ZATCA change. The migration is additive and resumable; existing rows are untouched.

**Operator switches (.env, optional):** `SEERA_HR_REMINDERS_ENABLED=true` turns on the daily in-app reminders (probation end 14 days before, non-renewal notice date 7 days before, work permit 30 days before, visa half its length before and at most 30 days). Defaults for the day counts are in `.env.example` (`SEERA_HR_*`). Reminders are delivered by the Laravel scheduler at 08:05; the scheduler needs the usual cPanel cron `* * * * * /opt/cpanel/ea-php83/root/usr/bin/php /home/techbrit/seera/artisan schedule:run` (check with `artisan schedule:list`). Without the cron, run `artisan seera:hr-date-reminders --send` by hand.

## 1. Read-only preflight

```bash
cd ~/seera
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
git rev-parse --short HEAD                                  # expected c9a4e0c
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
PREVIOUS_SHA=c9a4e0c
DBNAME=techbrit_seera
DBUSER=techbrit_seera

test -x "$PHP"; command -v mysqldump >/dev/null
test "$(git rev-parse --short HEAD)" = "$PREVIOUS_SHA"
test -z "$(git diff --cached --name-only)"
CHANGES="$(mktemp "$HOME/seera-changes.XXXXXX")"
git diff --name-only > "$CHANGES"
while IFS= read -r p; do case "$p" in public/.htaccess|public/build.zip|'') ;; *) echo "STOP: review local change: $p"; exit 1 ;; esac; done < "$CHANGES"
git fetch origin "refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"
RELEASE="$(git rev-parse "origin/$BRANCH")"
git merge-base --is-ancestor HEAD "$RELEASE"
git diff --quiet "$PREVIOUS_SHA" "$RELEASE" -- composer.json composer.lock public/build.zip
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
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== "techbrit_seera" || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } echo "Database target and ZATCA guard: OK\n";'
$PHP artisan migrate --force --path=database/migrations/2026_12_22_000001_add_hr_dates_and_employee_visas.php
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $s=Schema::connection(null); foreach (["probation_end_date","work_permit_number","work_permit_expiry_date"] as $c) { if (!$s->hasColumn("employees",$c)) throw new RuntimeException("missing employees.$c"); } if (!$s->hasTable("employee_visas")) throw new RuntimeException("missing employee_visas"); foreach (["absent_days","late_minutes","worked_minutes","attendance_overtime_minutes"] as $c) { if (!$s->hasColumn("payroll_run_items",$c)) throw new RuntimeException("missing payroll_run_items.$c"); } echo "Schema: OK\n";'
$PHP artisan migrate:status | grep -c Pending | grep -qx 0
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
