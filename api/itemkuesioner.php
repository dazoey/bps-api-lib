<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'status'  => 'error',
            'code'    => 405,
            'message' => 'Method Not Allowed. Use POST with JSON body.',
        ]);
        exit;
    }

    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);

    if (!is_array($input) || !isset($input['data']) || !is_array($input['data'])) {
        http_response_code(422);
        echo json_encode([
            'status'  => 'error',
            'code'    => 422,
            'message' => "Invalid payload. Expecting JSON with a 'data' array.",
            'example' => [
                'data' => [
                    [
                        'id_itemkuesioner' => 0,
                        'nama_wilayah'     => '',
                        'nilai'            => 0,
                        'id_bulandata'     => 0,
                        'tahun_data'       => 0,
						'keterangan'	   => ''
                    ]
                ]
            ]
        ]);
        exit;
    }

    $result = upsert_jawaban_kuesioner($input['data']);

    echo json_encode([
        'status'  => 'ok',
        'code'    => 200,
        'summary' => [
            'total'   => count($input['data']),
            'success' => $result['success'],
            'failed'  => $result['failed'],
        ],
        'items'   => $result['items'],
        'fatal'   => isset($result['fatal']) ? $result['fatal'] : null,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'code'    => 500,
        'message' => 'An unexpected error occurred.',
        'errors'  => [
            ['field' => null, 'message' => $e->getMessage()]
        ]
    ]);
}
