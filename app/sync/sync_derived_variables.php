<?php
require_once __DIR__ . '/../bootstrap.php';

// Parse resume flags
$opts = getopt('', ['resume-domain::', 'resume-var::']);
$resumeDom = isset($opts['resume-domain']) ? $opts['resume-domain'] : null;
$resumeVarId = isset($opts['resume-var']) ? $opts['resume-var'] : null;

// Enforce both-or-none for resume flags
if (($resumeDom === null) ^ ($resumeVarId === null)) {
    fwrite(STDERR, "Error: You must provide both --resume-domain AND --resume-var together.\n");
    exit(1);
}

$start = new DateTime();
echo "Start derived variable sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Only truncate if NOT resuming
if ($resumeDom === null) {
    echo "Truncating bps_derived_variables..." . PHP_EOL;
    $pdo->exec("TRUNCATE TABLE bps_derived_variables");
}

// Load all distinct domain+var pairs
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

// Prepare insert statement including var_id
$stmt = $pdo->prepare(
    "INSERT INTO bps_derived_variables (
        domain_id, var_id, turvar_id, turvar, group_turvar_id, name_group_turvar, created_at, updated_at
     ) VALUES (
        :domain_id, :var_id, :turvar_id, :turvar, :group_turvar_id, :name_group_turvar, NOW(), NOW()
     )"
);

$total = 0;
$skipping = ($resumeDom !== null);

foreach ($vars as $v) {
    $domainId = $v['domain_id'];
    $varId = $v['var_id'];

    // Skip until we hit the exact (domain, var) pair
    if ($skipping) {
        if ($domainId == $resumeDom && $varId == $resumeVarId) {
            echo "Resuming at domain {$domainId}, var {$varId}" . PHP_EOL;
            $skipping = false;
        } else {
            continue;
        }
    }

    echo "→ Domain {$domainId}, Var {$varId}" . PHP_EOL;
    $derivedVars = fetchAllDerivedVariables($domainId, $varId);
    echo "   Fetched " . count($derivedVars) . " items." . PHP_EOL;

    foreach ($derivedVars as $dv) {
        $stmt->execute([
            ':domain_id' => $domainId,
            ':var_id' => $varId,
            ':turvar_id' => $dv['turvar_id'] ?? null,
            ':turvar' => $dv['turvar'] ?? null,
            ':group_turvar_id' => $dv['group_turvar_id'] ?? null,
            ':name_group_turvar' => $dv['name_group_turvar'] ?? null,
        ]);
        $total++;
    }
}

$end = new DateTime();
$duration = $start->diff($end);
$intervalFormatted = sprintf(
    '%d hour%s %d minute%s %d second%s',
    $duration->h,
    $duration->h !== 1 ? 's' : '',
    $duration->i,
    $duration->i !== 1 ? 's' : '',
    $duration->s,
    $duration->s !== 1 ? 's' : ''
);

echo "Finished! Synced {$total} items in {$intervalFormatted}" . PHP_EOL;
file_put_contents(
    __DIR__ . '/sync_derived_variables.log',
    sprintf("[%s] Synced %d items in %s\n",
        $start->format('Y-m-d H:i:s'),
        $total,
        $intervalFormatted
    ),
    FILE_APPEND
);