<?php
// Read-only: compares each employee's bank name and IBAN in the live database with every pre-deploy database dump
// (~/seera-pre-*/before.sql), so a value that existed on an earlier date and is missing now can be found and restored
// by hand. Prints IBANs masked (last 4 characters only) and changes nothing.
// Usage on the cPanel host, from ~/seera:
//   /opt/cpanel/ea-php83/root/usr/bin/php /tmp/compare-bank.php            (dumps under $HOME)
//   /opt/cpanel/ea-php83/root/usr/bin/php /tmp/compare-bank.php /other/dir (dumps under another folder)
declare(strict_types=1);

$base = getcwd();
if (! is_file($base.'/vendor/autoload.php') || ! is_file($base.'/bootstrap/app.php')) {
    fwrite(STDERR, "Run this from the application folder (cd ~/seera).\n");
    exit(1);
}
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$root = rtrim((string) ($argv[1] ?? (getenv('HOME') ?: '')), '/');
$dumpFiles = glob($root.'/seera-pre-*/before.sql') ?: [];
usort($dumpFiles, fn ($a, $b) => filemtime($a) <=> filemtime($b));

function mask(?string $iban): string
{
    $iban = trim((string) $iban);
    if ($iban === '') {
        return '-';
    }
    return '…'.substr($iban, -4).'('.strlen($iban).')';
}

function parseTuples(string $sql): array
{
    $rows = [];
    $n = strlen($sql);
    $i = strpos($sql, 'VALUES ');
    if ($i === false) {
        return $rows;
    }
    $i += 7;
    while ($i < $n) {
        if ($sql[$i] !== '(') {
            $i++;
            continue;
        }
        $i++;
        $row = [];
        while ($i < $n) {
            $c = $sql[$i];
            if ($c === "'") {
                $i++;
                $s = '';
                while ($i < $n) {
                    $c = $sql[$i];
                    if ($c === '\\') {
                        $nx = $sql[$i + 1] ?? '';
                        $s .= match ($nx) {
                            'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", default => $nx,
                        };
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        $i++;
                        break;
                    }
                    $s .= $c;
                    $i++;
                }
                $row[] = $s;
            } elseif (substr($sql, $i, 4) === 'NULL') {
                $row[] = null;
                $i += 4;
            } else {
                $j = $i;
                while ($i < $n && $sql[$i] !== ',' && $sql[$i] !== ')') {
                    $i++;
                }
                $row[] = trim(substr($sql, $j, $i - $j));
            }
            while ($i < $n && $sql[$i] === ' ') {
                $i++;
            }
            if ($i < $n && $sql[$i] === ',') {
                $i++;
                continue;
            }
            if ($i < $n && $sql[$i] === ')') {
                $i++;
            }
            break;
        }
        $rows[] = $row;
    }
    return $rows;
}

function employeesFromDump(string $file): array
{
    $columns = [];
    $rows = [];
    $inCreate = false;
    $fh = fopen($file, 'r');
    if (! $fh) {
        return [];
    }
    while (($line = fgets($fh)) !== false) {
        if (str_starts_with($line, 'CREATE TABLE `employees` (')) {
            $inCreate = true;
            $columns = [];
            continue;
        }
        if ($inCreate) {
            if (preg_match('/^\s*`([^`]+)`/', $line, $m)) {
                $columns[] = $m[1];
            } elseif (str_starts_with(ltrim($line), ')')) {
                $inCreate = false;
            }
            continue;
        }
        if (str_starts_with($line, 'INSERT INTO `employees` ')) {
            foreach (parseTuples($line) as $tuple) {
                if (count($tuple) !== count($columns)) {
                    continue;
                }
                $row = array_combine($columns, $tuple);
                $rows[$row['employee_code'] ?? ('#'.($row['id'] ?? count($rows)))] = $row;
            }
        }
    }
    fclose($fh);
    return $rows;
}

$dumps = [];
foreach ($dumpFiles as $file) {
    $dumps[$file] = employeesFromDump($file);
}

$live = [];
foreach (DB::table('employees')->orderBy('employee_code')->get() as $r) {
    $live[$r->employee_code] = (array) $r;
}

$filled = fn (?string $v) => trim((string) $v) !== '';
$label = fn (string $file) => basename(dirname($file)).' ('.date('Y-m-d H:i', filemtime($file)).')';

echo "Dumps found under $root: ".count($dumps), PHP_EOL;
foreach ($dumps as $file => $rows) {
    $iban = count(array_filter($rows, fn ($r) => $filled($r['iban'] ?? null)));
    $bank = count(array_filter($rows, fn ($r) => $filled($r['bank_name'] ?? null)));
    printf("  %-60s employees %3d | with IBAN %3d | with bank name %3d\n", $label($file), count($rows), $iban, $bank);
}
printf("  %-60s employees %3d | with IBAN %3d | with bank name %3d\n", 'LIVE DATABASE NOW', count($live),
    count(array_filter($live, fn ($r) => $filled($r['iban'] ?? null))),
    count(array_filter($live, fn ($r) => $filled($r['bank_name'] ?? null))));

echo PHP_EOL, 'Per employee (IBAN masked to its last 4 characters; "-" = empty; "absent" = not in that dump):', PHP_EOL;
$short = array_map(fn ($f) => substr(basename(dirname($f)), 10, 20), array_keys($dumps));
printf("%-8s %-16s | %-22s", 'Code', 'Name', 'NOW iban / bank');
foreach ($short as $s) {
    printf(" | %-22s", $s);
}
echo PHP_EOL;
$codes = array_unique(array_merge(array_keys($live), ...array_map('array_keys', array_values($dumps))));
sort($codes);
foreach ($codes as $code) {
    $now = $live[$code] ?? null;
    $name = mb_substr(trim(($now['first_name'] ?? '').' '.($now['last_name'] ?? '')), 0, 16);
    printf("%-8s %-16s | %-22s", $code, $name, $now ? mask($now['iban'] ?? null).' / '.mb_substr((string) ($now['bank_name'] ?? '-'), 0, 10) : 'absent');
    foreach ($dumps as $rows) {
        $r = $rows[$code] ?? null;
        printf(" | %-22s", $r ? mask($r['iban'] ?? null).' / '.mb_substr($filled($r['bank_name'] ?? null) ? $r['bank_name'] : '-', 0, 10) : 'absent');
    }
    echo PHP_EOL;
}

echo PHP_EOL, 'Findings:', PHP_EOL;
$found = 0;
foreach ($live as $code => $now) {
    foreach (['bank_name' => 'bank name', 'iban' => 'IBAN'] as $field => $title) {
        if ($filled($now[$field] ?? null)) {
            continue;
        }
        foreach (array_reverse($dumps, true) as $file => $rows) {
            if (isset($rows[$code]) && $filled($rows[$code][$field] ?? null)) {
                $value = $field === 'iban' ? mask($rows[$code][$field]) : $rows[$code][$field];
                printf("  RESTORABLE %-9s %-8s empty now, %s in %s\n", $title, $code, $value, $label($file));
                $found++;
                break;
            }
        }
    }
    if ($filled($now['iban'] ?? null)) {
        foreach ($dumps as $file => $rows) {
            $old = $rows[$code]['iban'] ?? null;
            if ($filled($old) && trim((string) $old) !== trim((string) $now['iban'])) {
                printf("  DIFFERENT  IBAN      %-8s now %s, was %s in %s\n", $code, mask($now['iban']), mask($old), $label($file));
                $found++;
            }
        }
    }
}
if ($found === 0) {
    echo '  Nothing restorable: no dump holds a bank name or IBAN that is missing or different now.', PHP_EOL;
}

echo PHP_EOL, 'Employee edits per day (activity log, last 60 days):', PHP_EOL;
$logs = DB::table('activity_logs')->where('action', 'like', '%employee%')
    ->where('created_at', '>=', now()->subDays(60))
    ->selectRaw('date(created_at) as d, user_name, count(*) as c')->groupBy('d', 'user_name')->orderBy('d')->get();
foreach ($logs as $l) {
    printf("  %s  %-36s %d\n", $l->d, $l->user_name, $l->c);
}
