<?php

require_once 'bootstrap.php';

function sync(int $mappingId = 0)
{
    $log = [];
    try {
        if ($mappingId <= 0) {
            return buildResponse(
                'error',
                422,
                'mappingId must be a positive integer',
                null,
                [['field' => 'mappingId', 'message' => 'Invalid mapping id']]
            );
        }

        // 1) Load mapping
        $log['fetch_mapping'] = "Fetching mapping with ID = {$mappingId}";
        $mapping = loadMapping($mappingId, $log);
        $log['fetch_mapping_result'] = $mapping;

        // 2) Determine th_id list
        $log['get_periods'] = "Fetching periods for domain={$mapping['domain']}, var={$mapping['var']}";
        $thIds = getThIds($mapping, $log);
        $log['get_periods_result'] = $thIds;

        // 3) Fetch data for each th_id
        $log['fetch_data'] = "Fetching data for each th_id: " . implode(', ', $thIds);
        $allRows = fetchDataForThIds($thIds, $mapping, $log);
        $log['fetch_data_result'] = $allRows;

        // 4) Replace data into jawaban_kuesioner table
        if (!empty($allRows)) {
            replaceDataIntoJawabanKuesioner($allRows, $mapping, $log);
        } else {
            return buildResponse(
                'error',
                500,
                'Sync failed: no data to sync',
                ['log' => $log],
                ['message' => "Data is empty"]
            );
        }

		// Update last_sync_at in mapping_bps table after successful sync
		$conn = getPDO();
		$stmt = $conn->prepare(
			"UPDATE mapping_bps SET last_sync_at = NOW() WHERE id = :mappingId"
		);
		$stmt->bindParam(':mappingId', $mappingId, PDO::PARAM_INT);
		$stmt->execute();
		$conn = null;

		// Log the update operation
		$log['update_last_sync_at'] = "last_sync_at updated for mapping ID = {$mappingId}";


        return buildResponse(
            'success',
            200,
            'Data synchronized successfully',
            ['log' => $log]
        );

    } catch (Throwable $e) {
        $log['exception'] = "Exception: " . $e->getMessage();
        return buildResponse(
            'error',
            500,
            'Sync failed: ' . $e->getMessage(),
            ['log' => $log],
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

// 1) Load mapping
function loadMapping(int $mappingId, array &$log)
{
    $mapRes = getMappings('', 'id ASC', 1, 1, ['id' => $mappingId]);
    $log['get_mapping_status'] = "getMappings() status: " . ($mapRes['status'] ?? 'N/A') . ", count: " . count($mapRes['data'] ?? []);

    if (($mapRes['status'] ?? '') !== 'success' || empty($mapRes['data'])) {
        throw new Exception('Mapping not found');
    }

    $m = $mapRes['data'];
    $missing = [];
    if (empty($m['id_itemkuesioner'])) $missing[] = 'id_itemkuesioner';
    if (empty($m['domain']))           $missing[] = 'domain';
    if (empty($m['var']))              $missing[] = 'var';
    if ($missing) {
        throw new Exception('Mapping is missing required fields');
    }

    return $m;
}

// 2) Determine th_id list
function getThIds(array $mapping, array &$log)
{
    $thIds = [];
    if (!empty($mapping['tahun_id'])) {
        $log['fixed_tahun_id'] = "Mapping has fixed tahun_id = {$mapping['tahun_id']}";
        $thIds = [(string)$mapping['tahun_id']];
    } else {
        $log['fetch_periods'] = "Fetching periods for domain={$mapping['domain']}, var={$mapping['var']}";
        $pRes = getPeriods(
            '', 
            'th_id ASC', 
            1,
            0, 
            [
                'domain_id' => $mapping['domain'],
                'var_id'    => $mapping['var']
            ]
        );

        $log['get_periods_status'] = "getPeriods() status: " . ($pRes['status'] ?? 'N/A') . ", count: " . count($pRes['data']['results'] ?? []);
        $log['get_periods_result'] = $pRes['data']['results'] ?? [];

        if (($pRes['status'] ?? '') !== 'success') {
            throw new Exception('Failed to enumerate periods');
        }
        $thIds = array_values(array_unique(array_map(
            fn($r) => (string)$r['th_id'],
            $pRes['data']['results'] ?? []
        )));
        if (!$thIds) {
            throw new Exception('No periods found for mapping');
        }
    }

    return $thIds;
}

// 3) Fetch data for each th_id
function fetchDataForThIds(array $thIds, array $mapping, array &$log)
{
    $allRows = [];
    foreach ($thIds as $th_id) {
        $log['fetch_data_for_th_id'][$th_id] = "Fetching data for th_id = {$th_id}";

        $params = [
            'domain' => $mapping['domain'],
            'var'    => $mapping['var'],
            'th'     => $th_id
        ];
        if (!empty($mapping['vervar'])) $params['vervar'] = $mapping['vervar'];
        if (!empty($mapping['turvar'])) $params['turvar'] = $mapping['turvar'];
        if (!empty($mapping['turth']))  $params['turth']  = $mapping['turth'];

        $resp = fetchData(array_merge($params, [
            'page'      => 1,
            'per_page'  => 10000
        ]));

        $statusOk = ($resp['status'] ?? '') === 'success';
        $rows = $statusOk ? ($resp['data']['results'] ?? []) : [];
        $log['fetch_data_status'][$th_id] = "fetchData() status: " . ($resp['status'] ?? 'N/A') . ", rows: " . count($rows);
        $log['fetch_data_result'][$th_id] = $rows;

        $rows = array_values(array_filter($rows, function ($r) {
            return is_numeric($r['data_value'] ?? null);
        }));

        $allRows = array_merge($allRows, $rows);
    }

    return $allRows;
}

// 4) Replace data into jawaban_kuesioner table
function replaceDataIntoJawabanKuesioner(array $allRows, array $mapping, array &$log)
{
    try {
        $conn = getPDO();

        $replacedCount = 0;
        $replacedData = [];

        // Parse turth_id into an array for comparison
        $turthIds = parseTurthIds($mapping['turth_id'] ?? null); // Helper function to split '61,62' into [61, 62]
        $hasTurthSelection = !empty($turthIds);

        foreach ($allRows as $row) {
            // If turth_id was provided, skip the row unless it matches one of the selected turth_ids
            if ($hasTurthSelection && !in_array((string)($row['turtahun_val'] ?? ''), $turthIds, true)) {
                continue;
            }

            // Check the condition for 'vervar' and 'domain' logic
            if (!empty($mapping['vervar']) && $mapping['vervar'] == "wilayah") {
                // If 'vervar' is 'wilayah', check the domain and 'verval'
                if ($mapping['domain'] != '0000' && $row['vervar_id'] == '9999') {
                    $query = "SELECT id_wilayah FROM wilayah WHERE kode_bps = :kode_bps";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':kode_bps', $mapping['domain']);
                    $stmt->execute();
                    $id_wilayah = $stmt->fetchColumn();

                    // Log fetching process for id_wilayah when domain != 0000 and vervar = 9999
                    $log['fetch_id_wilayah_domain'][$mapping['domain']] = "Fetching id_wilayah where kode_bps = {$mapping['domain']}";
                } else {
                    // Otherwise, use 'vervar_id' to fetch 'id_wilayah'
                    $query = "SELECT id_wilayah FROM wilayah WHERE kode_bps = :kode_bps";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':kode_bps', $row['vervar_id']);
                    $stmt->execute();
                    $id_wilayah = $stmt->fetchColumn();

                    // Log fetching process for id_wilayah using vervar_id
                    $log['fetch_id_wilayah_vervar'][$row['vervar_id']] = "Fetching id_wilayah where kode_bps = {$row['vervar_id']}";
                }
            } else {
                if ($mapping['domain'] == '0000') $mapping['domain'] = 9999;
                // Fallback if 'vervar' is not 'wilayah'
                $query = "SELECT id_wilayah FROM wilayah WHERE kode_bps = :kode_bps";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':kode_bps', $mapping['domain']);
                $stmt->execute();
                $id_wilayah = $stmt->fetchColumn();

                $log['fetch_id_wilayah_domain'][$mapping['domain']] = "Fallback fetching id_wilayah where kode_bps = {$mapping['domain']}";
            }

            if ($id_wilayah) {
                $stmt = $conn->prepare(
                    "REPLACE INTO jawaban_kuesioner (
                        id_itemkuesioner, 	
                        id_wilayah, 
                        id_user, 
                        nilai, 
                        id_sumberdata, 
                        sumberdata, 
                        tahun_data, 
                        valid, 
                        keterangan, 
                        tgl_simpan, 
                        user_valid, 
                        tgl_valid
                    )
                    VALUES (
                        :id_itemkuesioner, 
                        :id_wilayah, 
                        :id_user, 
                        :nilai, 
                        :id_sumberdata, 
                        :sumberdata, 
                        :tahun_data, 
                        :valid, 
                        :keterangan, 
                        now(), 
                        :user_valid, 
                        now()
                    )");

                $stmt->bindParam(':id_itemkuesioner', $mapping['id_itemkuesioner']);
                $stmt->bindParam(':id_wilayah', $id_wilayah);
                $stmt->bindParam(':id_user', $id_user);
                $stmt->bindParam(':nilai', $row['data_value']);
                $stmt->bindParam(':id_sumberdata', $id_sumberdata);
                $stmt->bindParam(':sumberdata', $sumberdata);
                $stmt->bindParam(':tahun_data', $row['tahun_label']);
                $stmt->bindParam(':valid', $valid);
                $stmt->bindParam(':keterangan', $keterangan);
                $stmt->bindParam(':user_valid', $user_valid);

                $id_user = "iga_dkn";
                $id_sumberdata = 999;
                $sumberdata = "BPS API";
                $valid = 1;
                $keterangan = "";
                $user_valid = "iga_dkn";

                $stmt->execute();

                $replacedCount++;
                $replacedData[] = [
                    'id_itemkuesioner' => $mapping['id_itemkuesioner'],
                    'id_wilayah' => $id_wilayah,
                    'nilai' => $row['data_value'],
                    'tahun_data' => $row['tahun_label'],
                    'verval' => $row['vervar_id'],
                ];
            }
        }

        $log['replace_data_count'] = "Total rows replaced: {$replacedCount}";
        $log['replaced_data'] = $replacedData;

        if ($replacedCount === 0) {
            $log['no_data_replaced'] = "No valid data to replace.";
        }

        $conn = null;

    } catch (PDOException $e) {
        $log['replace_data_error'] = "Error: " . $e->getMessage();
        throw new Exception('Failed to insert data into jawaban_kuesioner');
    }
}

// Parse comma-separated turth_id into an array of strings (e.g., ["61","62"])
function parseTurthIds(?string $turthIdRaw): array
{
    if (!$turthIdRaw) return [];
    return array_values(array_filter(array_map(
        fn($v) => trim($v),
        explode(',', $turthIdRaw)
    ), fn($v) => $v !== '' && ctype_digit($v)));
}
