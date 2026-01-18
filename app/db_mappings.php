<?php
require_once 'bootstrap.php';

function getMappings(
    string $search = '',
    string $sort = 'id ASC',
    int|string $page = 1,
    int|string $perPage = 10,
    array $filters = []
) {
    try {
        $pdo = getPDO();

        $allowedSorts = ['id ASC', 'id DESC'];
        $sort = in_array($sort, $allowedSorts) ? $sort : 'id ASC';

        $params = [];
        $where = 'WHERE 1';

		// If ID is provided, fetch and return only one record (shortcut mode)
        if (isset($filters['id']) && $filters['id'] !== '') {
            $params[':id'] = $filters['id'];
            $where .= " AND mapping_bps.id = :id";

            $query = "
                SELECT 
                    mapping_bps.id,
                    mapping_bps.id_itemkuesioner,
                    item_kuesioner.id_pertanyaan,
                    item_kuesioner.pertanyaan,
                    mapping_bps.domain,
                    bps_domains.domain_name,
                    mapping_bps.var,
                    bps_variables.title AS var_title,
                    mapping_bps.vervar,
                    bps_vertical_variables.vervar as vervar_title,
                    mapping_bps.turvar,
                    bps_derived_variables.turvar as turvar_label,
                    mapping_bps.val_tahun as tahun_id,
                    bps_periods.th as tahun_label,
                    mapping_bps.val_turtahun as turth_id,
                    bps_derived_periods.turth as turth_label,
                    mapping_bps.scope_wilayah,
                    mapping_bps.keterangan,
					mapping_bps.last_sync_at
                FROM mapping_bps
                LEFT JOIN item_kuesioner ON item_kuesioner.id_itemkuesioner = mapping_bps.id_itemkuesioner
                LEFT JOIN bps_domains ON bps_domains.domain_id = mapping_bps.domain
                LEFT JOIN bps_variables 
                    ON bps_variables.domain_id = mapping_bps.domain 
                    AND bps_variables.var_id = mapping_bps.var
				LEFT JOIN bps_vertical_variables
					ON bps_vertical_variables.vervar_id = mapping_bps.vervar
					AND bps_vertical_variables.var_id = mapping_bps.var
					AND bps_vertical_variables.domain_id = mapping_bps.domain
                LEFT JOIN bps_derived_variables 
                    ON bps_derived_variables.turvar_id = mapping_bps.turvar
                    AND bps_derived_variables.var_id = mapping_bps.var
                    AND bps_derived_variables.domain_id = mapping_bps.domain
                LEFT JOIN bps_periods 
                    ON bps_periods.domain_id = mapping_bps.domain 
                    AND bps_periods.var_id = mapping_bps.var
                    AND bps_periods.th_id = mapping_bps.val_tahun
                LEFT JOIN bps_derived_periods 
                    ON bps_derived_periods.domain_id = mapping_bps.domain 
                    AND bps_derived_periods.var_id = mapping_bps.var 
                    AND bps_derived_periods.turth_id = mapping_bps.val_turtahun
                $where
                LIMIT 1
            ";

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return buildResponse('success', 200, 'Mapping retrieved successfully', $result);
            } else {
                return buildResponse('error', 404, 'Mapping not found');
            }
        }

		if (!empty($search)) {
            $where .= " AND (
				item_kuesioner.pertanyaan LIKE :search
				OR bps_variables.title LIKE :search
			)";
            $params[':search'] = "%$search%";
        }

        foreach ($filters as $key => $value) {
            if ($value === '' || $value === null) continue;

            switch ($key) {
                case 'id':
                case 'id_itemkuesioner':
                case 'domain':
                case 'var':
                case 'vervar':
                case 'turvar':
                case 'val_tahun':
                case 'val_turtahun':
                    $where .= " AND mapping_bps.$key = :$key";
                    $params[":$key"] = $value;
                    break;
            }
        }

        $countQuery = "
            SELECT COUNT(*)
            FROM mapping_bps
            LEFT JOIN item_kuesioner ON item_kuesioner.id_itemkuesioner = mapping_bps.id_itemkuesioner
			LEFT JOIN bps_domains ON bps_domains.domain_id = mapping_bps.domain
			LEFT JOIN bps_variables 
				ON bps_variables.domain_id = mapping_bps.domain 
				AND bps_variables.var_id = mapping_bps.var
			LEFT JOIN bps_vertical_variables
				ON bps_vertical_variables.vervar_id = mapping_bps.vervar
				AND bps_vertical_variables.var_id = mapping_bps.var
				AND bps_vertical_variables.domain_id = mapping_bps.domain
			LEFT JOIN bps_derived_variables 
				ON bps_derived_variables.turvar_id = mapping_bps.turvar
				AND bps_derived_variables.var_id = mapping_bps.var
				AND bps_derived_variables.domain_id = mapping_bps.domain
			LEFT JOIN bps_periods 
				ON bps_periods.domain_id = mapping_bps.domain 
				AND bps_periods.var_id = mapping_bps.var
				AND bps_periods.th_id = mapping_bps.val_tahun
			LEFT JOIN bps_derived_periods 
				ON bps_derived_periods.domain_id = mapping_bps.domain 
				AND bps_derived_periods.var_id = mapping_bps.var 
				AND bps_derived_periods.turth_id = mapping_bps.val_turtahun
            $where
        ";
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = 0;
        $limit = (int)$perPage;
        if ($perPage !== 'all') {
            $offset = ((int)$page - 1) * $limit;
        }

        $query = "
            SELECT 
				mapping_bps.id,
				mapping_bps.id_itemkuesioner,
				item_kuesioner.id_pertanyaan,
				item_kuesioner.pertanyaan,
				mapping_bps.domain,
				bps_domains.domain_name,
				mapping_bps.var,
				bps_variables.title AS var_title,
				mapping_bps.vervar,
				bps_vertical_variables.vervar as vervar_title,
				mapping_bps.turvar,
				bps_derived_variables.turvar as turvar_label,
				mapping_bps.val_tahun as tahun_id,
				bps_periods.th as tahun_label,
				mapping_bps.val_turtahun as turth_id,
				bps_derived_periods.turth as turth_label,
				mapping_bps.scope_wilayah,
				mapping_bps.keterangan,
				mapping_bps.last_sync_at
			FROM mapping_bps
			LEFT JOIN item_kuesioner ON item_kuesioner.id_itemkuesioner = mapping_bps.id_itemkuesioner
			LEFT JOIN bps_domains ON bps_domains.domain_id = mapping_bps.domain
			LEFT JOIN bps_variables 
				ON bps_variables.domain_id = mapping_bps.domain 
				AND bps_variables.var_id = mapping_bps.var
			LEFT JOIN bps_vertical_variables
				ON bps_vertical_variables.vervar_id = mapping_bps.vervar
				AND bps_vertical_variables.var_id = mapping_bps.var
				AND bps_vertical_variables.domain_id = mapping_bps.domain
			LEFT JOIN bps_derived_variables 
				ON bps_derived_variables.turvar_id = mapping_bps.turvar
				AND bps_derived_variables.var_id = mapping_bps.var
				AND bps_derived_variables.domain_id = mapping_bps.domain
			LEFT JOIN bps_periods 
				ON bps_periods.domain_id = mapping_bps.domain 
				AND bps_periods.var_id = mapping_bps.var
				AND bps_periods.th_id = mapping_bps.val_tahun
			LEFT JOIN bps_derived_periods 
				ON bps_derived_periods.domain_id = mapping_bps.domain 
				AND bps_derived_periods.var_id = mapping_bps.var 
				AND bps_derived_periods.turth_id = mapping_bps.val_turtahun
            $where
            ORDER BY $sort
        ";

        if ($perPage !== 'all') {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($perPage !== 'all') {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalPages = ($perPage === 'all') ? 1 : ceil($total / $limit);

        return buildResponse(
            'success',
            200,
            'Mappings retrieved successfully',
            [
                'pagination' => [
                    'page' => (int)$page,
                    'pages' => $totalPages,
                    'per_page' => $perPage === 'all' ? $total : (int)$perPage,
                    'count' => count($results),
                    'total' => $total
                ],
                'results' => $results
            ]
        );
    } catch (PDOException $e) {
        return buildResponse(
            'error',
            500,
            'Failed to retrieve mappings: ' . $e->getMessage(),
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

function createMapping(array $data)
{
    try {
        $pdo = getPDO();

        $stmt = $pdo->prepare("
            INSERT INTO mapping_bps (
                id_itemkuesioner, domain, var, vervar, vervar_label,
                turvar, turvar_label, val_tahun, tahun,
                val_turtahun, turtahun, scope_wilayah, keterangan
            ) VALUES (
                :id_itemkuesioner, :domain, :var, :vervar, :vervar_label,
                :turvar, :turvar_label, :val_tahun, :tahun,
                :val_turtahun, :turtahun, :scope_wilayah, :keterangan
            )
        ");

        $stmt->execute([
            ':id_itemkuesioner' => $data['id_itemkuesioner'],
            ':domain' => $data['domain'],
            ':var' => $data['var'],
            ':vervar' => $data['vervar'] ?? null,
            ':vervar_label' => $data['vervar_label'] ?? null,
            ':turvar' => $data['turvar'] ?? null,
            ':turvar_label' => $data['turvar_label'] ?? null,
            ':val_tahun' => $data['tahun_id'] ?? null,
            ':tahun' => $data['tahun'] ?? null,
            ':val_turtahun' => $data['turth_id'] ?? null,
            ':turtahun' => $data['turtahun'] ?? null,
            ':scope_wilayah' => $data['scope_wilayah'] ?? null,
            ':keterangan' => $data['keterangan'] ?? null,
        ]);

        return buildResponse(
            'success',
            200,
            'Mapping created successfully.',
            ['id' => $pdo->lastInsertId()]
        );
    } catch (PDOException $e) {
        return buildResponse(
            'error',
            500,
            'Failed to create mapping: ' . $e->getMessage(),
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

function updateMapping(int $id, array $data): array
{
    try {
        $pdo = getPDO();

        // Validate required fields
        $required = ['id_itemkuesioner', 'domain', 'var'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                return buildResponse('error', 422, "Field '$field' is required.", null, [
                    ['field' => $field, 'message' => 'This field is required.']
                ]);
            }
        }

        // Build update fields dynamically
        $fields = [
            'id_itemkuesioner', 'domain', 'var', 'vervar', 'vervar_label',
            'turvar', 'turvar_label', 'val_tahun', 'tahun',
            'val_turtahun', 'turtahun', 'scope_wilayah', 'keterangan'
        ];

        $setClause = [];
        $params = [];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $setClause[] = "`$field` = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($setClause)) {
            return buildResponse('error', 400, 'No valid fields provided for update.');
        }

        $params[':id'] = $id;

        $sql = "UPDATE mapping_bps SET " . implode(', ', $setClause) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return buildResponse('success', 200, 'Mapping updated successfully.', $data);
    } catch (PDOException $e) {
        return buildResponse('error', 500, 'Failed to update mapping: ' . $e->getMessage(), null, [
            ['field' => null, 'message' => $e->getMessage()]
        ]);
    }
}

function deleteMapping(int $id): array
{
    try {
        $pdo = getPDO();

        // Check existence
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM mapping_bps WHERE id = :id");
        $checkStmt->execute([':id' => $id]);
        if ($checkStmt->fetchColumn() == 0) {
            return buildResponse('error', 404, 'Mapping not found.', null, [
                ['field' => 'id', 'message' => 'Mapping not found.']
            ]);
        }

        // Delete it
        $stmt = $pdo->prepare("DELETE FROM mapping_bps WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return buildResponse('success', 200, 'Mapping deleted successfully.');
    } catch (PDOException $e) {
        return buildResponse('error', 500, 'Failed to delete mapping: ' . $e->getMessage(), null, [
            ['field' => null, 'message' => $e->getMessage()]
        ]);
    }
}
