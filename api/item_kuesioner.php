<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    $search   			= $_GET['search']   ?? '';
    $sort     			= $_GET['sort']     ?? 'id_itemkuesioner ASC';
    $page     			= (int) ($_GET['page'] ?? 1);

    $perPageParam 		= $_GET['per_page'] ?? 10;
    $perPage 			= $perPageParam === 'all' ? 0 : (int) $perPageParam;

    $filters = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input['filters'] ?? null)) {
            $filters = $input['filters'];
        }
    }

    if (isset($_GET['filters']) && is_array($_GET['filters'])) {
        $filters = array_merge($filters, $_GET['filters']);
    }

    echo json_encode(getItemKuesioner($search, $sort, $page, $perPage, $filters));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'code' => 500,
        'message' => 'An unexpected error occurred.',
        'errors' => [['field' => null, 'message' => $e->getMessage()]]
    ]);
}
