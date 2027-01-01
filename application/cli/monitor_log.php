<?php
// php application/cli/monitor_log.php [YYYY-MM-DD]
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$day = $argv[1] ?? date('Y-m-d');
if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $day, $parts)
    || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
    fwrite(STDERR, "Gunakan tanggal YYYY-MM-DD.\n");
    exit(2);
}
$path = __DIR__.'/../logs/operasional/log-'.$day.'.php';
if (!is_readable($path) || is_link($path)) {
    fwrite(STDERR, "Belum ada log yang dapat dibaca untuk tanggal tersebut.\n");
    exit(2);
}
$totals = ['tanggal'=>$day, 'galat'=>[], 'aktivitas'=>[], 'refund_tercatat'=>0, 'cetak_bukti'=>0];
foreach (new SplFileObject($path, 'r') as $line) {
    if (preg_match('/^ERROR - .*? --> ([A-Z0-9_]+)/', $line, $match)) {
        $key = $match[1];
        $totals['galat'][$key] = ($totals['galat'][$key] ?? 0) + 1;
    } elseif (preg_match('/^INFO - .*? --> ACTIVITY (.+)/', $line, $match)) {
        $entry = json_decode($match[1], true);
        $role = $entry['role'] ?? '';
        if (!in_array($role, ['admin','kasir'], true)) continue;
        $totals['aktivitas'][$role] = ($totals['aktivitas'][$role] ?? 0) + 1;
        if (($entry['action'] ?? '') === 'refund.tercatat') $totals['refund_tercatat']++;
        if (($entry['action'] ?? '') === 'refund.cetak') $totals['cetak_bukti']++;
    }
}
echo json_encode($totals, JSON_PRETTY_PRINT), PHP_EOL;
exit(empty($totals['galat']) ? 0 : 1);
