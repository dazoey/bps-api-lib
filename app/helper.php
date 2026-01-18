<?php
/**
 * Build a standardized JSON response
 * @param string $status success or error
 * @param int $code Status code (e.g., 200, 400, 500)
 * @param string $message Description of the result
 * @param mixed $data Payload data (e.g., array, object)
 * @param array|null $errors Detailed error info (optional)
 * @return array Standardized response array
 */
function buildResponse($status, $code, $message, $data = null, $errors = null) {
    return [
        'status' => $status,
        'code' => $code,
        'message' => $message,
        'timestamp' => date('c'), // ISO 8601 format (e.g., 2025-06-20T20:23:00+07:00)
        'data' => $data,
        'errors' => $errors
    ];
}

/**
 * Output JSON response and exit
 * @param string $status success or error
 * @param int $code Status code (e.g., 200, 400, 500)
 * @param string $message Description of the result
 * @param mixed $data Payload data (e.g., array, object)
 * @param array|null $errors Detailed error info (optional)
 * @param int $httpCode HTTP status code for headers
 */
function sendResponse($status, $code, $message, $data = null, $errors = null, $httpCode = 200) {
    header('Content-Type: application/json');
    http_response_code($httpCode);
    echo json_encode(buildResponse($status, $code, $message, $data, $errors), JSON_PRETTY_PRINT);
    exit;
}

function getPDO(): PDO
{
    static $pdo;
	try {
		$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
		$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		return $pdo;
	} catch (PDOException $e) {
		die("Connection failed: " . $e->getMessage());
	}
}

function sendJson(array $payload, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function utf8ize($mixed) {
    if (is_array($mixed)) {
        foreach ($mixed as $key => $value) {
            $mixed[$key] = utf8ize($value);
        }
    } elseif (is_string($mixed)) {
        return mb_convert_encoding($mixed, 'UTF-8', 'UTF-8');
    }
    return $mixed;
}