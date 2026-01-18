<?php
require_once __DIR__ . '/../bootstrap.php';

// parse resume flags
$opts        = getopt('', ['resume-domain::', 'resume-var::']);
$resumeDom   = isset($opts['resume-domain']) ? $opts['resume-domain'] : null;
$resumeVarId = isset($opts['resume-var'])    ? $opts['resume-var']    : null;

// enforce both-or-none
if (($resumeDom === null) ^ ($resumeVarId === null)) {
    fwrite(STDERR, "Error: You must provide both --resume-domain AND --resume-var together.\n");
    exit(1);
}

$start = new DateTime();
echo "Start derived period sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// only truncate if NOT resuming
if ($resumeDom === null) {
    echo "Truncating bps_derived_periods..." . PHP_EOL;
    $pdo->exec("TRUNCATE TABLE bps_derived_periods");
}

// load all distinct domain+var pairs
echo "Fetching distinct domain + var pairs from bps_variables..." . PHP_EOL;
$vars = $pdo
    ->query("
        SELECT DISTINCT domain_id, var_id
          FROM bps_variables
         WHERE var_id IS NOT NULL
         ORDER BY domain_id, var_id
    ")
    ->fetchAll(PDO::FETCH_ASSOC);

echo "Fetched " . count($vars) . " domain+var pairs" . PHP_EOL;

// prepare insert (now including var_id)
$stmt = $pdo->prepare(
    "INSERT INTO bps_derived_periods (
        domain_id, var_id, turth_id, turth, group_turth_id, name_group_turth,
        created_at, updated_at
     ) VALUES (
        :domain_id, :var_id, :turth_id, :turth, :group_turth_id, :name_group_turth,
        NOW(), NOW()
     )"
);

$total    = 0;
$skipping = ($resumeDom !== null);

foreach ($vars as $v) {
    $domainId = $v['domain_id'];
    $varId    = $v['var_id'];

    // skip until we hit the exact (domain, var) pair
    if ($skipping) {
        if ($domainId == $resumeDom && $varId == $resumeVarId) {
            echo "Resuming at domain {$domainId}, var {$varId}" . PHP_EOL;
            $skipping = false;
        } else {
            continue;
        }
    }

    echo "→ Domain {$domainId}, Var {$varId}" . PHP_EOL;
    $derived = fetchAllDerivedPeriods($domainId, $varId);
    echo "   Fetched " . count($derived) . " items." . PHP_EOL;

    foreach ($derived as $dp) {
        $stmt->execute([
            ':domain_id'        => $domainId,
            ':var_id'           => $varId,
            ':turth_id'         => $dp['turth_id']         ?? null,
            ':turth'            => $dp['turth']            ?? null,
            ':group_turth_id'   => $dp['group_turth_id']   ?? null,
            ':name_group_turth' => $dp['name_group_turth'] ?? null,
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

echo "Finished! Synced {$total} items in {$interval}" . PHP_EOL;
file_put_contents(
    __DIR__ . '/sync_derived_periods.log',
    sprintf("[%s] Synced %d items in %s\n",
        $start->format('Y-m-d H:i:s'),
        $total,
        $interval
    ),
    FILE_APPEND
);
