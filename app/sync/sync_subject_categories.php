<?php
require_once __DIR__ . '/../bootstrap.php';

$start = new DateTime();
echo "Start subject category sync at " . $start->format('Y-m-d H:i:s') . PHP_EOL;

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "Truncating bps_subject_categories..." . PHP_EOL;
$pdo->exec("TRUNCATE TABLE bps_subject_categories");

echo "Fetching domains..." . PHP_EOL;
$domains = fetchAllDomains(API_KEY);
echo "Fetched " . count($domains) . " domains" . PHP_EOL;

$stmt = $pdo->prepare(
    "INSERT INTO bps_subject_categories (domain_id, subcat_id, title, created_at, updated_at)
     VALUES (:domain_id, :subcat_id, :title, NOW(), NOW())"
);

$total = 0;
foreach ($domains as $domain) {
    $domainId = $domain['domain_id'];
    echo "Fetching subcategories for domain {$domainId}..." . PHP_EOL;

    $subcats = fetchAllSubcat($domainId, API_KEY);

    foreach ($subcats as $subcat) {
        if (
            !isset($subcat['subcat_id']) ||
            !isset($subcat['title'])
        ) {
            echo "Error: Missing subcategory fields in entry: " . json_encode($subcat) . PHP_EOL;
            exit(1);
        }

        $stmt->execute([
            ':domain_id' => $domainId,
            ':subcat_id' => $subcat['subcat_id'],
            ':title'     => $subcat['title'],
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
echo "Duration: $intervalFormatted" . PHP_EOL;
echo "Finished subject category sync at " . $end->format('Y-m-d H:i:s') . PHP_EOL;

$logMessage = "[" . $start->format('Y-m-d H:i:s') . "] Synced {$total} subject categories in $intervalFormatted" . PHP_EOL;
file_put_contents(__DIR__ . '/sync_subject_categories.log', $logMessage, FILE_APPEND);
