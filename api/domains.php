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
	if (isset($_GET['filters']) && is_array($_GET['filters'])) {
		foreach ($_GET['filters'] as $key => $value) {
			if ($key === 'domain_id') {
				// preserve leading zeros
				$filters[$key] = (string)$value;
			} else {
				$filters[$key] = is_numeric($value) ? (int)$value : $value;
			}
		}
	}

	// ✅ Validate
    $validationErrors = array_merge(
        validateFilters($filters, 'domains'),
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

    $response = getDomains($search, $sort, $page, $perPage, $filters);

    sendJson($response, $response['code'] ?? 200);
} catch (Throwable $e) {
    sendJson(
        buildResponse(
            'error',
            500,
            'Unexpected error.',
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        ),
        500
    );
}
