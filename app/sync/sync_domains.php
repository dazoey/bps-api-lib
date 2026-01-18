<?php
require_once __DIR__ . '/../bootstrap.php';

$start = new DateTime();
echo "Start domain sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "Truncating bps_domains..." . PHP_EOL;
$pdo->exec("TRUNCATE TABLE bps_domains");

echo "Fetching domains..." . PHP_EOL;
$domains = fetchAllDomains(API_KEY);
echo "Fetched " . count($domains) . " domains" . PHP_EOL;

$stmt = $pdo->prepare(
    "INSERT INTO bps_domains (domain_id, domain_name, domain_url, created_at, updated_at)
     VALUES (:domain_id, :domain_name, :domain_url, NOW(), NOW())"
);

echo "Inserting " . count($domains) . " domains" . PHP_EOL;

foreach ($domains as $d) {
    if (
        !isset($d['domain_id']) ||
        !isset($d['domain_name']) ||
        !isset($d['domain_url'])
    ) {
        echo "Error: Missing domain fields in entry: " . json_encode($d) . PHP_EOL;
        exit(1);
    }

    $stmt->execute([
        ':domain_id'   => $d['domain_id'],
        ':domain_name' => $d['domain_name'],
        ':domain_url'  => $d['domain_url'],
    ]);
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
echo "Finished domain sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = "[" . $start->format('Y-m-d H:i:s') . "] Synced " . count($domains) . " domains in $intervalFormatted" . PHP_EOL;
file_put_contents(__DIR__ . '/sync_domains.log', $logMessage, FILE_APPEND);
