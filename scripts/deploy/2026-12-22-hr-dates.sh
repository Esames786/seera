#!/usr/bin/env bash
# SEERA production deploy, 22 December 2026: HR dates, exit / re-entry visas, HR date reminders, attendance sheet.
# Also carries the November record-controls UI hotfix (b1818c2 / c9a4e0c: shared manual-code controls and the reviewed
# public/build.zip) that the server at 48ea709 never received. One additive migration. No Composer change, no seeder,
# no data reset, no ZATCA change. The migration runs on the live database named in .env (techbrit_seera_clean).
# Usage on the cPanel host:  bash /tmp/seera-deploy.sh   (asks once for the MySQL password for the backup dump)
set -euo pipefail
cd ~/seera
umask 077
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
BRANCH=feature/seera-hr-dates-visas-attendance-2026-12-22
PREVIOUS_SHA=48ea709
EXPECTED_DB="${EXPECTED_DB:-techbrit_seera_clean}"
BUILD_SHA=A0B6A8840C633152048487712FF8EEF78B190CCF559A29927240715FD0CD9115

test -x "$PHP"; command -v mysqldump >/dev/null; command -v unzip >/dev/null
test "$(git rev-parse --short HEAD)" = "$PREVIOUS_SHA"
test -z "$(git diff --cached --name-only)"
test ! -L public/build
CHANGES="$(mktemp "$HOME/seera-changes.XXXXXX")"
git diff --name-only > "$CHANGES"
while IFS= read -r p; do case "$p" in public/.htaccess|public/build.zip|'') ;; *) echo "STOP: review local change: $p"; exit 1 ;; esac; done < "$CHANGES"
git fetch origin "refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"
RELEASE="$(git rev-parse "origin/$BRANCH")"
git merge-base --is-ancestor HEAD "$RELEASE"
git diff --quiet "$PREVIOUS_SHA" "$RELEASE" -- composer.json composer.lock
test "$(git diff --name-only "$PREVIOUS_SHA" "$RELEASE" -- database/migrations | wc -l)" = 1
printf 'Release candidate %s verified: code, the November UI hotfix build and one migration.\n' "$(git rev-parse --short "$RELEASE")"

DBNAME="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.database");')"
DBUSER="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.username");')"
test "$DBNAME" = "$EXPECTED_DB"
printf 'Database: %s (user %s)\n' "$DBNAME" "$DBUSER"
CNF="$(mktemp "$HOME/seera-my.XXXXXX")"
read -r -s -p "MySQL password for $DBUSER (typed by the operator, not echoed): " DBPW; echo
printf '[client]\nhost=127.0.0.1\nport=3306\nuser=%s\npassword=%s\n' "$DBUSER" "$DBPW" > "$CNF"; unset DBPW
mysql --defaults-extra-file="$CNF" -N -e "select count(*) from information_schema.tables where table_schema='$DBNAME'" | sed 's/^/tables now: /'

$PHP artisan down
BACKUP_DIR="$(mktemp -d "$HOME/seera-pre-hr-dates-$(date +%Y%m%d-%H%M).XXXXXX")"
printf 'Private backup folder: %s\n' "$BACKUP_DIR"
git rev-parse HEAD > "$BACKUP_DIR/previous-head.txt"
git branch --show-current > "$BACKUP_DIR/previous-branch.txt"
cp -p .env "$BACKUP_DIR/env.private"
cp -p public/.htaccess "$BACKUP_DIR/public.htaccess"
cp -p public/build.zip "$BACKUP_DIR/previous-build.zip"
if [ -d public/build ]; then cp -a public/build "$BACKUP_DIR/previous-build"; fi
mysqldump --defaults-extra-file="$CNF" --quick --no-tablespaces --skip-lock-tables --single-transaction "$DBNAME" > "$BACKUP_DIR/before.sql"
test -s "$BACKUP_DIR/before.sql"
printf 'Backup: %s bytes\n' "$(wc -c < "$BACKUP_DIR/before.sql")"

git restore --source=HEAD -- public/build.zip
if git show-ref --verify --quiet "refs/heads/$BRANCH"; then git switch "$BRANCH"; git merge --ff-only "$RELEASE"; else git switch --create "$BRANCH" --track "origin/$BRANCH"; fi
test "$(git rev-parse HEAD)" = "$RELEASE"
cmp -s .env "$BACKUP_DIR/env.private"
cmp -s public/.htaccess "$BACKUP_DIR/public.htaccess"
$PHP artisan optimize:clear
if [ -f composer.phar ]; then $PHP composer.phar dump-autoload --optimize --no-interaction; else PATH="$(dirname "$PHP"):$PATH" composer dump-autoload --optimize --no-interaction; fi
echo "$BUILD_SHA  public/build.zip" | sha256sum -c -
unzip -t public/build.zip >/dev/null
umask 022
unzip -oq public/build.zip -d public/build
find public/build -type d -exec chmod 755 {} +
find public/build -type f -exec chmod 644 {} +
umask 077
test -f public/build/manifest.json
EXPECTED_DB="$EXPECTED_DB" $PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== getenv("EXPECTED_DB") || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } echo "Database target and ZATCA guard: OK\n";'
$PHP artisan migrate --force --path=database/migrations/2026_12_22_000001_add_hr_dates_and_employee_visas.php
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $s=$a->make("db")->connection()->getSchemaBuilder(); foreach (["probation_end_date","work_permit_number","work_permit_expiry_date"] as $c) { if (!$s->hasColumn("employees",$c)) throw new RuntimeException("missing employees.$c"); } if (!$s->hasTable("employee_visas")) throw new RuntimeException("missing employee_visas"); foreach (["absent_days","late_minutes","worked_minutes","attendance_overtime_minutes"] as $c) { if (!$s->hasColumn("payroll_run_items",$c)) throw new RuntimeException("missing payroll_run_items.$c"); } echo "Schema: OK\n";'
test "$($PHP artisan migrate:status | grep -c Pending || true)" = 0   # grep -c exits 1 on zero matches; never let pipefail stop the run here
$PHP artisan view:cache
$PHP artisan seera:hr-date-reminders
$PHP artisan list | grep -F seera:hr-date-reminders
test -s docs/user-guide/VISUAL-EXAMPLES.html && test -s docs/user-guide/VISUAL-EXAMPLES-AR.html
rm -f "$CNF" "$CHANGES"
git log -1 --oneline
$PHP artisan up
printf 'Release installed. Keep the private folder: %s\n' "$BACKUP_DIR"
