<?php
require_once __DIR__ . '/../bootstrap.php';

$opts = getopt('', ['resume-domain::', 'resume-var::']);
$resumeDomain = $opts['resume-domain'] ?? null;
$resumeVar    = $opts['resume-var']    ?? null;

$start = new DateTime();
echo "Start vertical variable sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// only truncate if we're NOT resuming
if (!$resumeDomain && !$resumeVar) {
    echo "Truncating bps_vertical_variables..." . PHP_EOL;
    $pdo->exec("TRUNCATE TABLE bps_vertical_variables");
}

// load all domains
$domains = $pdo
    ->query("SELECT domain_id FROM bps_domains")
    ->fetchAll(PDO::FETCH_COLUMN);

$insert = $pdo->prepare("
    INSERT INTO bps_vertical_variables (
        domain_id, var_id, vervar_id, vervar,
        item_ver_id, group_ver_id, name_group_ver_id,
        created_at, updated_at
    ) VALUES (
        :domain_id, :var_id, :vervar_id, :vervar,
        :item_ver_id, :group_ver_id, :name_group_ver_id,
        NOW(), NOW()
    )
");

$total     = 0;
$skipping  = (bool)$resumeDomain;
foreach ($domains as $domainId) {
    // if we have a resume point *and* haven't reached it yet, keep skipping domains
    if ($skipping) {
        if ($domainId === $resumeDomain) {
            echo "Resuming at domain {$domainId}" . PHP_EOL;
            $skipping = false;
        } else {
            continue;
        }
    }

    echo "→ Domain: {$domainId}" . PHP_EOL;

    // fetch vars for this domain
    $stmtVars = $pdo->prepare("SELECT var_id FROM bps_variables WHERE domain_id = :domain");
    $stmtVars->execute([':domain' => $domainId]);
    $vars = $stmtVars->fetchAll(PDO::FETCH_COLUMN);

    // if we're resuming in the middle of a domain, drop all vars < resumeVar
    if ($domainId === $resumeDomain && $resumeVar !== null) {
        $vars = array_filter($vars, fn($v) => $v >= $resumeVar);
    }

    echo "   → " . count($vars) . " vars for {$domainId}" . PHP_EOL;

    foreach ($vars as $varId) {
        echo "     • Fetching verticals for var={$varId}..." . PHP_EOL;
        $verticals = fetchAllVerticalVariables($domainId, $varId);
        echo "       → Got " . count($verticals) . " items." . PHP_EOL;

		$pdo->beginTransaction();
        foreach ($verticals as $v) {
            $insert->execute([
                ':domain_id'         => $domainId,
                ':var_id'            => $varId,
                ':vervar_id'         => $v['kode_ver_id']       ?? null,
                ':vervar'            => $v['vervar']            ?? null,
                ':item_ver_id'       => $v['item_ver_id']       ?? null,
                ':group_ver_id'      => $v['group_ver_id']      ?? null,
                ':name_group_ver_id' => $v['name_group_ver_id'] ?? null,
            ]);
        }

		$pdo->commit();
        $total += count($verticals);
    }

    // once we've done the resume-domain, clear resumeVar so subsequent domains process all vars
    if ($domainId === $resumeDomain) {
        $resumeVar = null;
    }
}


// log & finish
$end = new DateTime();
$dur = $start->diff($end);
printf(
    "Finished! Synced %d items in %d:%02d:%02d\n",
    $total, $dur->h, $dur->i, $dur->s
);
file_put_contents(
    __DIR__ . '/sync_vertical_variables.log',
    sprintf("[%s] Synced %d items in %d:%02d:%02d\n",
        $start->format('Y-m-d H:i:s'),
        $total, $dur->h, $dur->i, $dur->s
    ),
    FILE_APPEND
);
