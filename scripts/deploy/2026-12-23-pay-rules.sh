#!/usr/bin/env bash
# SEERA production deploy, 23 December 2026: attendance pay rules (company defaults, changeable from HR → Payroll → Pay Rules).
# Same branch as the 22 December release; the server is expected at f75f7a0. One additive migration (app_settings table and
# five nullable / defaulted payroll_run_items columns). No Composer change, no frontend build change, no seeder, no data
# reset, no ZATCA change. Existing payroll runs keep their stored amounts; the rules apply to runs processed afterwards.
# Usage on the cPanel host:  bash /tmp/seera-deploy.sh   (unattended; the backup dump uses the credentials of the installed .env)
set -euo pipefail
cd ~/seera
umask 077
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
BRANCH=feature/seera-hr-dates-visas-attendance-2026-12-22
PREVIOUS_SHA=f75f7a0
EXPECTED_DB="${EXPECTED_DB:-techbrit_seera_clean}"
MIGRATION=database/migrations/2026_12_23_000001_add_app_settings_and_attendance_pay_rules.php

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
git diff --name-only "$PREVIOUS_SHA" "$RELEASE" -- database/migrations | grep -qxF "$MIGRATION"
printf 'Release candidate %s verified: code and one migration; no Composer or build change.\n' "$(git rev-parse --short "$RELEASE")"

DBNAME="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.database");')"
DBUSER="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.username");')"
test "$DBNAME" = "$EXPECTED_DB"
printf 'Database: %s (user %s)\n' "$DBNAME" "$DBUSER"
CNF="$(mktemp "$HOME/seera-my.XXXXXX")"
trap 'rm -f "$CNF" "$CHANGES"' EXIT
# The dump credentials come from the installed .env through the application config, written only to the 0600
# temp file above and removed on exit; nothing is typed or printed (the earlier interactive prompt stalled the web terminal).
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $c=config("database.connections.mysql"); printf("[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n", $c["host"] ?: "127.0.0.1", $c["port"] ?: 3306, $c["username"], $c["password"]);' > "$CNF"
test -s "$CNF"
mysql --defaults-extra-file="$CNF" -N -e "select count(*) from information_schema.tables where table_schema='$DBNAME'" | sed 's/^/tables now: /'

$PHP artisan down
BACKUP_DIR="$(mktemp -d "$HOME/seera-pre-pay-rules-$(date +%Y%m%d-%H%M).XXXXXX")"
printf 'Private backup folder: %s\n' "$BACKUP_DIR"
git rev-parse HEAD > "$BACKUP_DIR/previous-head.txt"
cp -p .env "$BACKUP_DIR/env.private"
cp -p public/.htaccess "$BACKUP_DIR/public.htaccess"
mysqldump --defaults-extra-file="$CNF" --quick --no-tablespaces --skip-lock-tables --single-transaction "$DBNAME" > "$BACKUP_DIR/before.sql"
test -s "$BACKUP_DIR/before.sql"
printf 'Backup: %s bytes\n' "$(wc -c < "$BACKUP_DIR/before.sql")"

git switch "$BRANCH"
git merge --ff-only "$RELEASE"
test "$(git rev-parse HEAD)" = "$RELEASE"
cmp -s .env "$BACKUP_DIR/env.private"
cmp -s public/.htaccess "$BACKUP_DIR/public.htaccess"
$PHP artisan optimize:clear
if [ -f composer.phar ]; then $PHP composer.phar dump-autoload --optimize --no-interaction; else PATH="$(dirname "$PHP"):$PATH" composer dump-autoload --optimize --no-interaction; fi
test -f public/build/manifest.json
EXPECTED_DB="$EXPECTED_DB" $PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== getenv("EXPECTED_DB") || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } echo "Database target and ZATCA guard: OK\n";'
$PHP artisan migrate --force --path="$MIGRATION"
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $s=$a->make("db")->connection()->getSchemaBuilder(); if (!$s->hasTable("app_settings")) throw new RuntimeException("missing app_settings"); foreach (["absence_days","absence_deduction","late_deduction","attendance_overtime_amount","pay_rule_notes"] as $c) { if (!$s->hasColumn("payroll_run_items",$c)) throw new RuntimeException("missing payroll_run_items.$c"); } $r=App\Support\Payroll\AttendancePayRules::current(); echo "Schema: OK; pay rules in force: ", $r->isDefault() ? "shipped defaults" : "customised", " - ", $r->summaryText(), "\n";'
test "$($PHP artisan migrate:status | grep -c Pending || true)" = 0   # grep -c exits 1 on zero matches; never let pipefail stop the run here
$PHP artisan view:cache
test -s docs/user-guide/VISUAL-EXAMPLES.html && test -s docs/user-guide/VISUAL-EXAMPLES-AR.html
git log -1 --oneline
$PHP artisan up
printf 'Release installed. Keep the private folder: %s\n' "$BACKUP_DIR"
