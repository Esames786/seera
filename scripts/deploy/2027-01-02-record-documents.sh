#!/usr/bin/env bash
# SEERA production deploy, 2 January 2027: saved documents on the equipment, customer and supplier edit forms can be changed,
# renewed with a replacement file or deleted on save (client request of 1 January), plus the updated user guide and
# "Issues & Fixes" page. Same branch; the server is expected at 40fcd32. Code only: no migration, no Composer change, no
# frontend build change, no seeder, no data reset, no ZATCA change. Nothing stored changes.
# Usage on the cPanel host:  bash /tmp/seera-deploy.sh   (unattended; the backup dump uses the credentials of the installed .env)
set -euo pipefail
cd ~/seera
umask 077
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
BRANCH=feature/seera-hr-dates-visas-attendance-2026-12-22
PREVIOUS_SHA=40fcd32
EXPECTED_DB="${EXPECTED_DB:-techbrit_seera_clean}"

test -x "$PHP"; command -v mysqldump >/dev/null
test "$(git rev-parse --short HEAD)" = "$PREVIOUS_SHA"
test -z "$(git diff --cached --name-only)"
CHANGES="$(mktemp "$HOME/seera-changes.XXXXXX")"
git diff --name-only > "$CHANGES"
while IFS= read -r p; do case "$p" in public/.htaccess|public/build.zip|'') ;; *) echo "STOP: review local change: $p"; exit 1 ;; esac; done < "$CHANGES"
git fetch origin "refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"
RELEASE="$(git rev-parse "origin/$BRANCH")"
git merge-base --is-ancestor HEAD "$RELEASE"
git diff --quiet "$PREVIOUS_SHA" "$RELEASE" -- composer.json composer.lock public/build.zip database/migrations
printf 'Release candidate %s verified: code only; no migration, Composer or build change.\n' "$(git rev-parse --short "$RELEASE")"

DBNAME="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.database");')"
DBUSER="$($PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.mysql.username");')"
test "$DBNAME" = "$EXPECTED_DB"
printf 'Database: %s (user %s)\n' "$DBNAME" "$DBUSER"
CNF="$(mktemp "$HOME/seera-my.XXXXXX")"
trap 'rm -f "$CNF" "$CHANGES"' EXIT
# The dump credentials come from the installed .env through the application config, written only to the 0600
# temp file above and removed on exit; nothing is typed or printed.
$PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $c=config("database.connections.mysql"); printf("[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n", $c["host"] ?: "127.0.0.1", $c["port"] ?: 3306, $c["username"], $c["password"]);' > "$CNF"
test -s "$CNF"

$PHP artisan down
BACKUP_DIR="$(mktemp -d "$HOME/seera-pre-docs-edit-$(date +%Y%m%d-%H%M).XXXXXX")"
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
EXPECTED_DB="$EXPECTED_DB" $PHP -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.mysql.database") !== getenv("EXPECTED_DB") || config("zatca.production_enabled")) { fwrite(STDERR, "STOP: database target or ZATCA configuration\n"); exit(1); } $r=App\Support\Hr\MonthlyAttendanceRules::current(); echo "Database target and ZATCA guard: OK; monthly entry rules: ", $r->isDefault() ? "shipped defaults" : "customised", " - ", $r->summaryText(), "\n";'
test "$($PHP artisan migrate:status | grep -c Pending || true)" = 0   # grep -c exits 1 on zero matches; never let pipefail stop the run here
$PHP artisan view:cache
grep -q "existing_documents" resources/views/components/admin/record-documents.blade.php && grep -q "function existingDocuments" app/Services/RecordUploads.php
test -s docs/user-guide/VISUAL-EXAMPLES.html && test -s docs/user-guide/VISUAL-EXAMPLES-AR.html
git log -1 --oneline
$PHP artisan up
printf 'Release installed. Keep the private folder: %s\n' "$BACKUP_DIR"
