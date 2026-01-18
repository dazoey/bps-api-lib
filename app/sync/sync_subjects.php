<?php
require_once __DIR__ . '/../bootstrap.php';

$start = new DateTime();
echo "Start subjects sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "Truncating bps_subjects..." . PHP_EOL;
$pdo->exec("TRUNCATE TABLE bps_subjects");

echo "Fetching domains..." . PHP_EOL;
$domains = fetchAllDomains(API_KEY);
echo "Fetched " . count($domains) . " domains" . PHP_EOL;

$stmt = $pdo->prepare(
    "INSERT INTO bps_subjects (domain_id, sub_id, title, subcat_id, ntable, created_at, updated_at)
     VALUES (:domain_id, :sub_id, :title, :subcat_id, :ntable, NOW(), NOW())"
);

$total = 0;
foreach ($domains as $domain) {
    $domainId = $domain['domain_id'];
    echo "Fetching subjects for domain $domainId..." . PHP_EOL;

    $subjects = fetchAllSubjects($domainId, API_KEY);
    echo "Fetched " . count($subjects) . " subjects for domain $domainId" . PHP_EOL;
    $total += count($subjects);

    foreach ($subjects as $s) {
        $stmt->execute([
            ':domain_id'  => $domainId,
            ':sub_id'     => $s['sub_id'] ?? null,
            ':title'      => $s['title'] ?? null,
            ':subcat_id'  => $s['subcat_id'] ?? null,
            ':ntable'     => $s['ntabel'] ?? null,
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
echo "Finished subjects sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = "[" . $start->format('Y-m-d H:i:s') . "] Synced $total subjects in $intervalFormatted" . PHP_EOL;
file_put_contents(__DIR__ . '/sync_subjects.log', $logMessage, FILE_APPEND);
