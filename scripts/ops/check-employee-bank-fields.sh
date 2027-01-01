#!/usr/bin/env bash
# Read-only check for the client's report of 31 December 2026: employee bank names / IBANs missing on employees entered
# earlier. Prints counts and yes/no flags only (never an IBAN), the last employee edits from the activity log, and how
# many Saudi IBANs each pre-deploy database dump held in the employees table, so the moment they disappeared can be
# pinned to a date. Changes nothing. Usage on the cPanel host:  bash /tmp/check-bank.sh
set -uo pipefail
cd ~/seera
PHP=/opt/cpanel/ea-php83/root/usr/bin/php
$PHP artisan tinker --execute='
$all = DB::table("employees")->count();
$iban = DB::table("employees")->whereNotNull("iban")->where("iban", "!=", "")->count();
$bank = DB::table("employees")->whereNotNull("bank_name")->where("bank_name", "!=", "")->count();
echo "Employees now: $all | with IBAN: $iban | with bank name: $bank", PHP_EOL, PHP_EOL, "Per employee (newest edit first):", PHP_EOL;
foreach (DB::table("employees")->orderByDesc("updated_at")->get(["employee_code", "first_name", "status", "created_at", "updated_at", "iban", "bank_name", "payment_method"]) as $r) {
    printf("%-10s %-14s %-9s created %s  updated %s  iban:%-3s bank:%-3s %s\n", $r->employee_code, mb_substr($r->first_name, 0, 14), $r->status, substr($r->created_at, 0, 16), substr($r->updated_at, 0, 16), $r->iban ? "yes" : "-", $r->bank_name ? "yes" : "-", $r->payment_method);
}
echo PHP_EOL, "Last 40 employee edits (activity log):", PHP_EOL;
foreach (DB::table("activity_logs")->where("action", "like", "%employee%")->orderByDesc("id")->limit(40)->get(["created_at", "user_name", "action", "description"]) as $l) {
    echo $l->created_at, "  ", $l->user_name, "  ", $l->action, "  ", $l->description, PHP_EOL;
}
'
echo
echo "Saudi IBANs inside the employees table of each pre-deploy dump (SA + 22 digits):"
for f in "$HOME"/seera-pre-*/before.sql; do
    [ -f "$f" ] || continue
    n="$(grep -o 'INSERT INTO `employees`.*' "$f" | grep -oE "'SA[0-9]{22}'" | sort -u | wc -l)"
    printf '%s  (%s)  IBANs: %s\n' "$f" "$(date -r "$f" '+%Y-%m-%d %H:%M')" "$n"
done
