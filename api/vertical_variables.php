<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    $search   			= $_GET['search']   ?? '';
    $sort     			= $_GET['sort']     ?? 'domain_id ASC';
    $page     			= (int) ($_GET['page'] ?? 1);

    $perPageParam 		= $_GET['per_page'] ?? 10;
    $perPage 			= $perPageParam === 'all' ? 0 : (int) $perPageParam;

    $filters = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input['filters'] ?? null)) {
            foreach ($input['filters'] as $key => $value) {
                $filters[$key] = $value;
            }
        }
    }

    if (isset($_GET['filters']) && is_array($_GET['filters'])) {
        foreach ($_GET['filters'] as $key => $value) {
            $filters[$key] = $value;
        }
    }

    $allowedSorts = [
        'domain_id ASC', 'domain_id DESC',
        'vervar_id ASC', 'vervar_id DESC',
        'var_id ASC', 'var_id DESC',
        'group_id ASC', 'group_id DESC',
        'group_name ASC', 'group_name DESC'
    ];

    if (!in_array($sort, $allowedSorts)) {
        $sort = 'domain_id ASC';
    }

    // ✅ Validation
    $validationErrors = array_merge(
        validateFilters($filters, 'vertical_variables'),
        validatePagination($page, $perPage)
    );

    if (!empty($validationErrors)) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'code' => 422,
            'message' => 'Validation failed.',
            'errors' => $validationErrors
        ]);
        exit;
    }

    $response = getVerticalVariables($search, $sort, $page, $perPage, $filters);

    http_response_code($response['code'] ?? 200);
    echo json_encode($response);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'code' => 500,
        'message' => 'An unexpected error occurred.',
        'errors' => [
            ['field' => null, 'message' => $e->getMessage()]
        ]
    ]);
}
