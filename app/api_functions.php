<?php

require_once 'bootstrap.php';
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\GuzzleException;

// Helper function to handle API requests
function makeApiRequest(string $endpoint, array $query, bool $getdata = false)
{
    $client = new Client([
        'timeout' => 60.0,
        'base_uri' => BPS_API_URL,
        'headers' => [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . API_KEY,
        ]
    ]);

	$endpoint = 'v1/api' . $endpoint;

    try {
        $response = $client->request('GET', $endpoint, [
            'query' => $query,
        ]);

        $body = $response->getBody()->getContents();

        if (empty($body)) {
            throw new Exception('Empty response body');
        }

        $data = json_decode($body, true);

        if ($data === null) {
            throw new Exception('Invalid JSON response');
        }

        if (!isset($data['status']) || $data['status'] !== 'OK') {
            throw new Exception('API error: ' . ($data['error'] ?? 'Unknown error'));
        }

        // Debug: Check the response structure
        // echo print_r($data); die(); // Uncomment if you want to debug the response

        // Check if the 'data' key exists and if it is structured as expected
		if ($getdata) {
			if (!isset($data['datacontent']) || !is_array($data['datacontent'])) {
				throw new Exception('Unexpected API response structure');
			}
		} else {
			if (!isset($data['data']) || !is_array($data['data']) || !isset($data['data'][1])) {
				throw new Exception('Unexpected API response structure');
			}
		}
        

        // Return the data
        return $data;
    } catch (RequestException $e) {
        throw new Exception('HTTP request failed: ' . $e->getMessage());
    } catch (GuzzleException $e) {
        throw new Exception('Guzzle error: ' . $e->getMessage());
    } catch (Exception $e) {
        throw $e;
    }
}

// Single-page fetch for Domains
function fetchDomains($apiKey = API_KEY, $type = 'all', $prov = null, $page = 1)
{
    try {
        $query = [
            'type' => $type,
            'key' => $apiKey,
            'page' => $page
        ];
        if ($prov !== null) {
            $query['prov'] = $prov;
        }
        $data = makeApiRequest('/domain', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching domains: type=$type, prov=$prov, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => $e->getMessage(), 'pages' => 1];
    }
}

// Fetch all Domains
function fetchAllDomains($apiKey = API_KEY, $type = 'all', $prov = null)
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'type' => $type,
                'key' => $apiKey,
                'page' => $page
            ];
            if ($prov !== null) {
                $query['prov'] = $prov;
            }
            $data = makeApiRequest('/domain', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all domains: type=$type, prov=$prov, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

// Single-page fetch for Subcat
function fetchSubcat($domainId, $apiKey = API_KEY, $lang = 'ind', $page = 1)
{
    try {
        $query = [
            'model' => 'subcat',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching subcat: domain=$domainId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

// Fetch all Subcat
function fetchAllSubcat($domainId, $apiKey = API_KEY, $lang = 'ind')
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'subcat',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all subcat: domain=$domainId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

// Single-page fetch for Subjects
function fetchSubjects($domainId, $apiKey = API_KEY, $subcatId = null, $lang = 'ind', $page = 1)
{
    try {
        $query = [
            'model' => 'subject',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        if ($subcatId !== null) {
            $query['subcat'] = $subcatId;
        }
        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching subjects: domain=$domainId, subcat=$subcatId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

// Fetch all Subjects
function fetchAllSubjects($domainId, $apiKey = API_KEY, $subcatId = null, $lang = 'ind')
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'subject',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            if ($subcatId !== null) {
                $query['subcat'] = $subcatId;
            }
            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all subjects: domain=$domainId, subcat=$subcatId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

function fetchPeriods($domainId, $apiKey = API_KEY, $varId = null, $lang = 'ind', $page = 1)
{
    try {
        $query = [
            'model' => 'th',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        if ($varId !== null) {
            $query['var'] = $varId;
        }
        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching period: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllPeriods($domainId, $varId = null, $apiKey = API_KEY, $lang = 'ind')
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'th',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            if ($varId !== null) {
                $query['var'] = $varId;
            }
            $data = makeApiRequest('/list', $query);
            $pageResults = $data['data'][1] ?? [];

            foreach ($pageResults as &$item) {
                $item['var_id'] = $varId;
            }

            $results = array_merge($results, $pageResults);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all period: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

function fetchUnits($domainId, $apiKey = API_KEY, $lang = 'ind', $page = 1)
{
    try {
        $query = [
            'model' => 'unit',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching unit: domain=$domainId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllUnits($domainId, $apiKey = API_KEY, $lang = 'ind')
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'unit',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all unit: domain=$domainId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

function fetchVariables(
	$domainId,
    $subjectId = null,
    $year = null,
    $vervar = null,
    $area = null,
    $apiKey = API_KEY,
    $lang = 'ind',
    $page = 1
) {
    try {
        $query = [
            'model' => 'var',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        if ($subjectId !== null) $query['subject'] = $subjectId;
        if ($year !== null) $query['year'] = $year;
        if ($area !== null) $query['area'] = $area;
        if ($vervar !== null) $query['vervar'] = $vervar;

        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching variable: domain=$domainId, subject=$subjectId, year=$year, vervar=$vervar, area=$area, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllVariables(
	$domainId,
    $subjectId = null,
    $year = null,
    $vervar = null,
    $area = null,
    $apiKey = API_KEY,
    $lang = 'ind'
) {
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'var',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            if ($subjectId !== null) $query['subject'] = $subjectId;
            if ($year !== null) $query['year'] = $year;
            if ($area !== null) $query['area'] = $area;
            if ($vervar !== null) $query['vervar'] = $vervar;

            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all variable: domain=$domainId, subject=$subjectId, year=$year, vervar=$vervar, area=$area, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

function fetchVerticalVariables($domainId, $varId = null, $apiKey = API_KEY, $lang = 'ind', $page = 1)
{
    try {
        $query = [
            'model' => 'vervar',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        if ($varId !== null) {
            $query['var'] = $varId;
        }
        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching vertical variable: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllVerticalVariables($domainId, $varId = null, $apiKey = API_KEY, $lang = 'ind')
{
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'vervar',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            if ($varId !== null) {
                $query['var'] = $varId;
            }
            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all vertical variable: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);
    return $results;
}

function fetchDerivedVariables(
    $domainId,
    $varId = null,
    $groupId = null,
    $nopage = 0,
	$apiKey = API_KEY,
    $lang = 'ind',
    $page = 1
) {
    try {
        $query = [
            'model' => 'turvar',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'nopage' => $nopage,
            'key' => $apiKey
        ];
        if ($varId !== null) $query['var'] = $varId;
        if ($groupId !== null) $query['group'] = $groupId;

        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching derived variable: domain=$domainId, var=$varId, group=$groupId, nopage=$nopage, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllDerivedVariables(
	$domainId,
    $varId = null,
    $groupId = null,
    $nopage = 0,
    $apiKey = API_KEY,
    $lang = 'ind'
) {
    $results = [];
    $page = 1;

    do {
        try {
            $query = [
                'model' => 'turvar',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'nopage' => $nopage,
                'key' => $apiKey
            ];
            if ($varId !== null) $query['var'] = $varId;
            if ($groupId !== null) $query['group'] = $groupId;

            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
            
            // If nopage=1, only fetch once
            if ($nopage == 1) break;

        } catch (Exception $e) {
            error_log("Error fetching all derived variable: domain=$domainId, var=$varId, group=$groupId, nopage=$nopage, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);

    return $results;
}

function fetchDerivedPeriods(
	$domainId,
    $varId = null,
    $lang = 'ind',
    $apiKey = API_KEY,
    $page = 1
) {
    try {
        $query = [
            'model' => 'turth',
            'domain' => $domainId,
            'lang' => $lang,
            'page' => $page,
            'key' => $apiKey
        ];
        if ($varId !== null) {
            $query['var'] = $varId;
        }

        $data = makeApiRequest('/list', $query);
        return [
            'status' => 'success',
            'data' => $data['data'][1],
            'pages' => $data['data'][0]['pages'] ?? 1
        ];
    } catch (Exception $e) {
        error_log("Error fetching derived period: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
        return ['status' => 'error', 'data' => [], 'pages' => 1];
    }
}

function fetchAllDerivedPeriods(
	$domainId,
    $varId = null,
    $apiKey = API_KEY,
    $lang = 'ind'
) {
    $results = [];
    $page = 1;
    do {
        try {
            $query = [
                'model' => 'turth',
                'domain' => $domainId,
                'lang' => $lang,
                'page' => $page,
                'key' => $apiKey
            ];
            if ($varId !== null) {
                $query['var'] = $varId;
            }

            $data = makeApiRequest('/list', $query);
            $results = array_merge($results, $data['data'][1]);
            $pages = $data['data'][0]['pages'] ?? 1;
            $page++;
        } catch (Exception $e) {
            error_log("Error fetching all derived period: domain=$domainId, var=$varId, lang=$lang, page=$page, error=" . $e->getMessage(), 3, PROJECT_ROOT . '/errors.log');
            return $results;
        }
    } while ($page <= $pages);

    return $results;
}

function fetchAllVariablesGroupedByDomain($apiKey = API_KEY)
{
    $grouped = [];
    $domains = fetchAllDomains($apiKey);
    foreach ($domains as $domain) {
        $domainId = $domain['domain_id'];
        $vars = fetchAllVariables($apiKey, $domainId);
        if (is_array($vars)) {
            $grouped[$domainId] = $vars;
        }
    }
    return $grouped;
}

function fetchData(array $params = [])
{
    $query = [
        'model' => 'data',
        'lang' => $params['lang'] ?? 'ind',
        'domain' => $params['domain'] ?? null,
        'var' => $params['var'] ?? null,
        'turvar' => $params['turvar'] ?? null,
        'vervar' => $params['vervar'] ?? null,
        'th' => $params['th'] ?? null,
        'turth' => $params['turth'] ?? null,
        'key' => API_KEY
    ];

    $query = array_filter($query, fn($v) => $v !== null);

    try {
        $data = makeApiRequest('/list', $query, true);

        $json = $data;

        if (!isset($json['status']) || $json['status'] !== 'OK') {
            return buildResponse('error', 400, 'BPS API Error', null);
        }

        $rawData = $json;
        $results = [];

        $var = $json['var'][0] ?? [];
        $subject = $json['subject'][0] ?? [];

        foreach ($json['vervar'] ?? [] as $vervar) {
            foreach ($json['turvar'] ?? [['val' => 0, 'label' => null]] as $turvar) {
                foreach ($json['tahun'] ?? [] as $tahun) {
                    foreach ($json['turtahun'] ?? [] as $turtahun) {
                        $key = 
                            $vervar['val'] .
                            $var['val'] .
                            $turvar['val'] .
                            $tahun['val'] .
                            $turtahun['val'];

                        if (!isset($json['datacontent'][$key])) continue;

                        $results[] = [
                            'subject_id' => $subject['val'] ?? null,
                            'subject_label' => $subject['label'] ?? null,
                            'var_id' => (int)($var['val'] ?? 0),
                            'var_label' => $var['label'] ?? null,
                            'var_unit' => $var['unit'] ?? null,
                            'var_subject' => $var['subj'] ?? null,
                            'var_def' => $var['def'] ?? null,
                            'var_decimal' => $var['decimal'] ?? null,
                            'var_note' => $var['note'] ?? null,
                            'turvar_id' => (int)($turvar['val'] ?? 0),
                            'turvar_label' => $turvar['label'] ?? null,
                            'labelvervar' => $json['labelvervar'] ?? null,
                            'vervar_id' => (int)($vervar['val'] ?? 0),
                            'vervar_label' => $vervar['label'] ?? null,
                            'tahun_val' => (int)($tahun['val'] ?? 0),
                            'tahun_label' => $tahun['label'] ?? null,
                            'turtahun_val' => (int)($turtahun['val'] ?? 0),
                            'turtahun_label' => $turtahun['label'] ?? null,
                            'metadata_activity' => $json['metadata']['activity'] ?? null,
                            'metadata_source' => $json['metadata']['source'] ?? null,
                            'data_value' => $json['datacontent'][$key]
                        ];
                    }
                }
            }
        }

        $page = max((int)($params['page'] ?? 1), 1);
        $perPage = max((int)($params['per_page'] ?? 10), 1);
        $total = count($results);
        $pages = max(1, (int)ceil($total / $perPage));

        $slicedResults = array_slice($results, ($page - 1) * $perPage, $perPage);

        return buildResponse(
            'success',
            200,
            'BPS data retrieved successfully',
            [
                'pagination' => [
                    'page' => $page,
                    'pages' => $pages,
                    'per_page' => $perPage,
                    'count' => count($slicedResults),
                    'total' => $total
                ],
                'results' => $slicedResults,
                'raw_data' => $rawData
            ]
        );

    } catch (Exception $e) {
        return buildResponse(
            'error',
            500,
            'Failed to retrieve BPS data: ' . $e->getMessage(),
            null
        );
    }
}

