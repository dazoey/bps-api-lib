<?php
require_once __DIR__ . '/../bootstrap.php';

$start = new DateTime();
echo "Start variable sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "Truncating bps_variables..." . PHP_EOL;
$pdo->exec("TRUNCATE TABLE bps_variables");

$domains = fetchAllDomains(API_KEY);
echo "Fetched " . count($domains) . " domains" . PHP_EOL;

$stmt = $pdo->prepare(
    "INSERT INTO bps_variables (
        domain_id, var_id, title, sub_id, def, notes, vertical, unit,
        graph_id, graph_name, created_at, updated_at
     ) VALUES (
        :domain_id, :var_id, :title, :sub_id, :def, :notes, :vertical, :unit,
        :graph_id, :graph_name, NOW(), NOW()
     )"
);

$total = 0;
// $startFromDomainId = 6308;

foreach ($domains as $d) {
	// if ($d['domain_id'] < $startFromDomainId) {
    //     continue;
    // }
    $domainId = $d['domain_id'];
    echo "Fetching variables for domain {$domainId}..." . PHP_EOL;
    $variables = fetchAllVariables($domainId);
    echo "Fetched " . count($variables) . " variables for domain {$domainId}" . PHP_EOL;

    foreach ($variables as $v) {
		if (!isset($v['var_id']) || $v['var_id'] === null) {
			continue;
		}
        $stmt->execute([
            ':domain_id'  => $domainId,
            ':var_id'     => $v['var_id'],
            ':title'      => $v['title'] ?? null,
            ':sub_id'     => $v['sub_id'] ?? null,
            ':def'        => $v['def'] ?? null,
            ':notes'      => $v['notes'] ?? null,
            ':vertical'   => $v['vertical'] ?? null,
            ':unit'       => $v['unit'] ?? null,
            ':graph_id'   => $v['graph_id'] ?? null,
            ':graph_name' => $v['graph_name'] ?? null,
        ]);
    }

    $total += count($variables);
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

echo "Duration: $intervalFormatted" . PHP_EOL;
echo "Finished variable sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = "[" . $start->format('Y-m-d H:i:s') . "] Synced {$total} variables in {$intervalFormatted}" . PHP_EOL;
file_put_contents(__DIR__ . '/sync_variables.log', $logMessage, FILE_APPEND);
