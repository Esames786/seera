#!/usr/bin/env bash
# SEERA production deploy, 22 December 2026: HR dates, exit / re-entry visas, HR date reminders, attendance sheet.
# Code plus one additive migration. No Composer change, no asset build, no seeder, no ZATCA change.
# Usage on the cPanel host:  bash scripts/deploy/2026-12-22-hr-dates.sh   (asks once for the MySQL password for the backup)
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
printf 'Release candidate %s verified: code plus one migration.\n' "$(git rev-parse --short "$RELEASE")"

CNF="$(mktemp "$HOME/seera-my.XXXXXX")"
read -r -s -p "MySQL password for $DBUSER (typed by the operator, not echoed): " DBPW; echo
printf '[client]\nhost=127.0.0.1\nport=3306\nuser=%s\npassword=%s\n' "$DBUSER" "$DBPW" > "$CNF"; unset DBPW

$PHP artisan down
BACKUP_DIR="$(mktemp -d "$HOME/seera-pre-hr-dates-$(date +%Y%m%d-%H%M).XXXXXX")"
printf 'Private backup folder: %s\n' "$BACKUP_DIR"
git rev-parse HEAD > "$BACKUP_DIR/previous-head.txt"
cp -p .env "$BACKUP_DIR/env.private"
mysqldump --defaults-extra-file="$CNF" --quick --no-tablespaces --skip-lock-tables --single-transaction "$DBNAME" > "$BACKUP_DIR/before.sql"
test -s "$BACKUP_DIR/before.sql"
printf 'Backup rows of users: %s\n' "$(grep -c "^INSERT INTO \`users\`" "$BACKUP_DIR/before.sql" || true)"

git restore --source=HEAD -- public/build.zip
if git show-ref --verify --quiet "refs/heads/$BRANCH"; then git switch "$BRANCH"; git merge --ff-only "$RELEASE"; else git switch --create "$BRANCH" --track "origin/$BRANCH"; fi
test "$(git rev-parse HEAD)" = "$RELEASE"
cmp -s .env "$BACKUP_DIR/env.private"
$PHP artisan optimize:clear
if [ -f composer.phar ]; then $PHP composer.phar dump-autoload --optimize --no-interaction; else PATH="$(dirname "$PHP"):$PATH" composer dump-autoload --optimize --no-interaction; fi
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== "techbrit_seera" || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } echo "Database target and ZATCA guard: OK\n";'
$PHP artisan migrate --force --path=database/migrations/2026_12_22_000001_add_hr_dates_and_employee_visas.php
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $s=$a->make("db")->connection()->getSchemaBuilder(); foreach (["probation_end_date","work_permit_number","work_permit_expiry_date"] as $c) { if (!$s->hasColumn("employees",$c)) throw new RuntimeException("missing employees.$c"); } if (!$s->hasTable("employee_visas")) throw new RuntimeException("missing employee_visas"); foreach (["absent_days","late_minutes","worked_minutes","attendance_overtime_minutes"] as $c) { if (!$s->hasColumn("payroll_run_items",$c)) throw new RuntimeException("missing payroll_run_items.$c"); } echo "Schema: OK\n";'
$PHP artisan migrate:status | grep -c Pending | grep -qx 0
$PHP artisan view:cache
$PHP artisan seera:hr-date-reminders
$PHP artisan list | grep -F seera:hr-date-reminders
test -s docs/user-guide/VISUAL-EXAMPLES.html && test -s docs/user-guide/VISUAL-EXAMPLES-AR.html
rm -f "$CNF" "$CHANGES"
git log -1 --oneline
$PHP artisan up
printf 'Release installed. Keep the private folder: %s\n' "$BACKUP_DIR"
