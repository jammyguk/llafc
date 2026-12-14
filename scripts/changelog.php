<?php
// Adds an entry to changes.json describing what changed between two data.json files (and two cups.json files).
// Usage: php scripts/changelog.php old-data.json new-data.json old-cups.json new-cups.json "YYYY-MM-DD HH:MM:SS UTC" [changes.json]
$j = fn($f) => json_decode(@file_get_contents($f ?? ''), true);
[$oldD, $newD, $oldC, $newC] = [$j($argv[1] ?? ''), $j($argv[2] ?? ''), $j($argv[3] ?? ''), $j($argv[4] ?? '')];
$when = $argv[5] ?? gmdate('Y-m-d H:i:s') . ' UTC';
$out = $argv[6] ?? 'changes.json';
// Use the same time the site shows as "last Full-Time update".
if (!empty($newD['updated'])) $when = $newD['updated'];
$clean = fn($s) => trim(html_entity_decode((string)$s, ENT_QUOTES));
$pair = fn($h, $a) => $clean($h) . ' v ' . $clean($a);
$isNum = fn($v) => $v !== null && $v !== '' && ctype_digit((string)$v);
$day = fn($s) => substr((string)$s, 0, 8);
$norm = function ($s) { $s = strtolower($s); foreach (['postponed' => 'POSTPONED', 'cancel' => 'CANCELLED', 'abandon' => 'ABANDONED'] as $k => $v) if (strpos($s, $k) !== false) return $v; return ''; };
$items = [];   // each: l = league id (or "cup:<name>"), k = kind, s = text

if ($oldD && $newD) {
    foreach (($newD['leagues'] ?? []) as $id => $N) {
        $O = $oldD['leagues'][$id] ?? null;
        if (!$O) continue;
        $key = fn($r) => $pair($r['homeTeam'] ?? '', $r['awayTeam'] ?? '') . '|' . $day($r['fixtureDateTime'] ?? '');
        $oldRes = []; foreach (($O['results'] ?? []) as $r) $oldRes[$key($r)] = $r;
        foreach (($N['results'] ?? []) as $r) {
            $h = $clean($r['homeTeam'] ?? ''); $a = $clean($r['awayTeam'] ?? '');
            $score = $isNum($r['homeScore'] ?? null) && $isNum($r['awayScore'] ?? null) ? "{$r['homeScore']}-{$r['awayScore']}" : null;
            $was = $oldRes[$key($r)] ?? null;
            if (!$was) {
                if (stripos(($r['score'] ?? '') . ($r['homeScore'] ?? ''), 'postponed') !== false) $items[] = ['l' => $id, 'k' => 'PP', 's' => "$h v $a", 'd' => $r['fixtureDateTime'] ?? ''];
                elseif ($score) $items[] = ['l' => $id, 'k' => 'FT', 's' => "$h $score $a", 'd' => $r['fixtureDateTime'] ?? ''];
            } elseif ($score && (($was['homeScore'] ?? '') . '-' . ($was['awayScore'] ?? '')) !== $score) {
                $items[] = ['l' => $id, 'k' => 'FT', 's' => "$h $score $a (CORRECTED)", 'd' => $r['fixtureDateTime'] ?? ''];
            }
        }
        $by = function ($list) use ($pair) { $m = []; foreach ($list as $f) $m[$pair($f['homeTeam'] ?? '', $f['awayTeam'] ?? '')][] = $f; return $m; };
        $of = $by($O['fixtures'] ?? []); $nf = $by($N['fixtures'] ?? []);
        foreach ($nf as $p => $list) {
            foreach ($list as $i => $f) {
                $o = $of[$p][$i] ?? null;
                $st = $norm($clean($f['status'] ?? ''));
                if (!$o) { $items[] = ['l' => $id, 'k' => 'NF', 's' => $p, 'd' => $f['fixtureDateTime'] ?? '']; continue; }
                $ost = $norm($clean($o['status'] ?? ''));
                if ($st !== $ost && $st !== '') $items[] = ['l' => $id, 'k' => 'PP', 's' => "$p ($st)", 'd' => $f['fixtureDateTime'] ?? ''];
                elseif (($f['fixtureDateTime'] ?? '') !== ($o['fixtureDateTime'] ?? '') || $clean($f['location'] ?? '') !== $clean($o['location'] ?? ''))
                    $items[] = ['l' => $id, 'k' => 'MV', 's' => $p, 'd' => $f['fixtureDateTime'] ?? '', 'o' => $o['fixtureDateTime'] ?? ''];
            }
        }
        foreach ($of as $p => $list) {
            if (count($list) > count($nf[$p] ?? [])) {
                $stillResult = false; foreach (($N['results'] ?? []) as $r) if ($pair($r['homeTeam'] ?? '', $r['awayTeam'] ?? '') === $p) $stillResult = true;
                if (!$stillResult) $items[] = ['l' => $id, 'k' => 'RM', 's' => $p, 'd' => $list[0]['fixtureDateTime'] ?? ''];
            }
        }
    }
}
if ($oldC && $newC) {
    $oc = []; foreach (($oldC['cups'] ?? []) as $c) $oc[$c['name']] = $c;
    foreach (($newC['cups'] ?? []) as $c) {
        $o = $oc[$c['name']] ?? null; if (!$o) continue;
        $seen = []; foreach (($o['results'] ?? []) as $r) $seen[$r['home'] . '|' . $r['away'] . '|' . $r['date']] = 1;
        foreach (($c['results'] ?? []) as $r) if (!isset($seen[$r['home'] . '|' . $r['away'] . '|' . $r['date']]))
            $items[] = ['l' => 'cup', 'k' => 'CUP', 's' => $r['home'] . ' ' . $r['hs'] . '-' . $r['as'] . ' ' . $r['away'] . '|' . $c['name'], 'd' => $r['date'] ?? ''];
    }
}
if (!$items) exit(0);
$log = $j($out); $log = is_array($log) && isset($log['log']) ? $log['log'] : [];
array_unshift($log, ['t' => $when, 'items' => array_slice($items, 0, 150)]);
$log = array_slice($log, 0, 300);
file_put_contents($out, json_encode(['log' => $log], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($items) . " changes logged\n";
