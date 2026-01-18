<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    $lang     		= $_GET['lang']     ?? 'ind';   // Default to 'ind' if not provided
    $domainId 		= $_GET['domain']   ?? '0000';  // Default to '0000' if not provided
    $varId    		= $_GET['var']      ?? '1';     // Default to '1' if not provided
    $turvarId 		= $_GET['turvar']   ?? null;    // Optional
    $vervarId 		= $_GET['vervar']   ?? null;    // Optional
    $th       		= $_GET['th']       ?? '119';   // Default to '119' if not provided
    $turth    		= $_GET['turth']    ?? null;    // Optional
    $page     		= (int)($_GET['page'] ?? 1);    // Default to 1 if not provided
    $perPage  		= (int)($_GET['per_page'] ?? 10); // Default to 10 if not provided

    $page = max($page, 1);
    $perPage = max(min($perPage, 1000), 1);

    if (!$domainId || !$varId || !$th) {
        echo json_encode(buildResponse(
            'error',
            400,
            'Missing required parameters: domain, var, and th are required.',
            null,
            [['field' => 'domain/var/th', 'message' => 'domain, var, and th are required']]
        ));
        exit;
    }

    $result = fetchData([
        'lang'     => $lang,
        'domain'   => $domainId,
        'var'      => $varId,
        'turvar'   => $turvarId,
        'vervar'   => $vervarId,
        'th'       => $th,
        'turth'    => $turth,
        'page'     => $page,
        'per_page' => $perPage
    ]);

    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(buildResponse(
        'error',
        500,
        'Failed to fetch data: ' . $e->getMessage(),
        null,
        [['field' => null, 'message' => $e->getMessage()]]
    ));
}
