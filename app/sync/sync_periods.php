<?php
require_once __DIR__ . '/../bootstrap.php';

// parse resume flags
$opts       = getopt('', ['resume-domain::', 'resume-var::']);
$resumeDom  = isset($opts['resume-domain']) ? $opts['resume-domain'] : null;
$resumeVar  = isset($opts['resume-var'])    ? $opts['resume-var']    : null;

// enforce both-or-none
if (($resumeDom === null) ^ ($resumeVar === null)) {
    fwrite(STDERR, "Error: You must provide both --resume-domain AND --resume-var together.\n");
    exit(1);
}

$start = new DateTime();
echo "Start periods sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// only truncate if NOT resuming
if ($resumeDom === null) {
    echo "Truncating bps_periods..." . PHP_EOL;
    $pdo->exec("TRUNCATE TABLE bps_periods");
}

echo "Fetching distinct domain + var pairs from bps_variables..." . PHP_EOL;
$vars = $pdo->query("
    SELECT DISTINCT domain_id, var_id
      FROM bps_variables
     WHERE var_id IS NOT NULL
    ORDER BY domain_id, var_id
")->fetchAll(PDO::FETCH_ASSOC);

echo "Fetched " . count($vars) . " variable pairs" . PHP_EOL;

$stmt = $pdo->prepare("
    INSERT INTO bps_periods (
        domain_id, var_id, th_id, th, created_at, updated_at
    ) VALUES (
        :domain_id, :var_id, :th_id, :th, NOW(), NOW()
    )
");

$total    = 0;
$skipping = ($resumeDom !== null);

foreach ($vars as $v) {
    $dom = $v['domain_id'];
    $varr = $v['var_id'];

    // skip until exact match of both domain & var
    if ($skipping) {
        if ($dom == $resumeDom && $varr == $resumeVar) {
            echo "Resuming at domain {$dom} var {$varr}" . PHP_EOL;
            $skipping = false;
        } else {
            continue;
        }
    }

    echo "→ Fetching periods for domain {$dom}, var {$varr}..." . PHP_EOL;
    $periods = fetchAllPeriods($dom, $varr);
    echo "   Fetched " . count($periods) . " periods" . PHP_EOL;

    foreach ($periods as $p) {
        $stmt->execute([
            ':domain_id' => $dom,
            ':var_id'    => $varr,
            ':th_id'     => $p['th_id'] ?? null,
            ':th'        => $p['th']    ?? null,
        ]);
        $total++;
    }
}

$end      = new DateTime();
$dur      = $start->diff($end);
$interval = sprintf(
    '%d hour%s %d minute%s %d second%s',
    $dur->h, $dur->h !== 1 ? 's' : '',
    $dur->i, $dur->i !== 1 ? 's' : '',
    $dur->s, $dur->s !== 1 ? 's' : ''
);

echo "Duration: $interval" . PHP_EOL;
echo "Finished periods sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = sprintf(
    "[%s] Synced %d periods in %s\n",
    $start->format('Y-m-d H:i:s'),
    $total,
    $interval
);
file_put_contents(__DIR__ . '/sync_periods.log', $logMessage, FILE_APPEND);
