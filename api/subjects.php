<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    $search   = $_GET['search'] ?? '';
    $sort     = $_GET['sort'] ?? 'domain_id ASC';
    $page     = (int) ($_GET['page'] ?? 1);
    $perPageParam = $_GET['per_page'] ?? 10;
    $perPage = $perPageParam === 'all' ? 0 : (int) $perPageParam;

    $filters = [];

    // POST filters
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input['filters'] ?? null)) {
            foreach ($input['filters'] as $key => $value) {
                $filters[$key] = $value;
            }
        }
    }

    // GET filters
    if (isset($_GET['filters']) && is_array($_GET['filters'])) {
        foreach ($_GET['filters'] as $key => $value) {
            $filters[$key] = $value;
        }
    }

    // Validate
    $validationErrors = array_merge(
        validateFilters($filters, 'subjects'),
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

    // Allowed sorts
    $allowedSorts = [
        'domain_id ASC', 'domain_id DESC',
        'title ASC', 'title DESC',
        'sub_id ASC', 'sub_id DESC',
        'subcat_title ASC', 'subcat_title DESC'
    ];
    $sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

    $response = getSubjects($search, $sort, $page, $perPage, $filters);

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
