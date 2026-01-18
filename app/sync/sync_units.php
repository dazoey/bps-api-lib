<?php
require_once __DIR__ . '/../bootstrap.php';

$start = new DateTime();
echo "Start units sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "Truncating bps_units..." . PHP_EOL;
$pdo->exec("TRUNCATE TABLE bps_units");

echo "Fetching domains..." . PHP_EOL;
$domains = fetchAllDomains(API_KEY);
echo "Fetched " . count($domains) . " domains" . PHP_EOL;

$stmt = $pdo->prepare(
    "INSERT INTO bps_units (domain_id, unit_id, unit, created_at, updated_at)
     VALUES (:domain_id, :unit_id, :unit, NOW(), NOW())"
);

$total = 0;
foreach ($domains as $domain) {
    $domainId = $domain['domain_id'];
    echo "Fetching units for domain $domainId..." . PHP_EOL;

    $units = fetchAllUnits($domainId, API_KEY);
    echo "Fetched " . count($units) . " units for domain $domainId" . PHP_EOL;
    $total += count($units);

    foreach ($units as $u) {
        $stmt->execute([
            ':domain_id' => $domainId,
            ':unit_id'   => $u['unit_id'] ?? null,
            ':unit'      => $u['unit'] ?? null,
        ]);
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

echo "Duration: $intervalFormatted" . PHP_EOL;
echo "Finished units sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = "[" . $start->format('Y-m-d H:i:s') . "] Synced $total units in $intervalFormatted" . PHP_EOL;
file_put_contents(__DIR__ . '/sync_units.log', $logMessage, FILE_APPEND);
