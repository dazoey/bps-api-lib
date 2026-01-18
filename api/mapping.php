<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            $search       = $_GET['search'] ?? '';
            $sort         = $_GET['sort'] ?? 'id ASC';
            $page         = max((int) ($_GET['page'] ?? 1), 1);
            $perPageParam = $_GET['per_page'] ?? 10;
            $perPage      = $perPageParam === 'all'
                            ? 'all'
                            : max((int) $perPageParam, 0);
            $filters      = $_GET['filters'] ?? [];

            $validationErrors = validatePagination($page, $perPage);
            if (!empty($validationErrors)) {
                sendJson(
                    buildResponse(
                        'error',
                        422,
                        'Validation failed.',
                        null,
                        $validationErrors
                    ),
                    422
                );
            }

            $response = getMappings($search, $sort, $page, $perPage, $filters);
            $response = utf8ize($response);
            sendJson($response, $response['code'] ?? 200);
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) {
                throw new Exception("Invalid JSON input.");
            }

            // Check for the sync parameter and sync if true
            if (isset($input['sync']) && $input['sync'] == true) {
                $mappingId = $input['id'] ?? null;
                if (!$mappingId) {
                    sendJson(
                        buildResponse('error', 400, 'Missing mapping ID for sync.'),
                        400
                    );
                }

                // Call the sync function with the mapping ID
                $syncResponse = sync($mappingId);
                $syncResponse = utf8ize($syncResponse);
                sendJson($syncResponse, $syncResponse['code'] ?? 200);
            } else {
                // Create mapping if no sync
                $response = createMapping($input);
                $response = utf8ize($response);
                sendJson($response, $response['code'] ?? 200);
            }
            break;

        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) {
                throw new Exception("Invalid JSON input.");
            }
            $id = $_GET['id'] ?? $input['id'] ?? null;
            if (!$id) {
                sendJson(
                    buildResponse('error', 400, 'Missing mapping ID for update.'),
                    400
                );
            }
            $response = updateMapping((int)$id, $input);
            $response = utf8ize($response);
            sendJson($response, $response['code'] ?? 200);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                sendJson(
                    buildResponse('error', 400, 'Missing mapping ID for delete.'),
                    400
                );
            }
            $response = deleteMapping((int)$id);
            $response = utf8ize($response);
            sendJson($response, $response['code'] ?? 200);
            break;

        default:
            sendJson(
                buildResponse('error', 405, 'Method Not Allowed'),
                405
            );
    }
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
