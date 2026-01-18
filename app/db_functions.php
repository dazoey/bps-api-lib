<?php
require_once 'bootstrap.php';
require_once 'db_mappings.php';

function getDomains(
	string $search = '',
	string $sort = 'domain_id ASC',
	int $page = 1,
	int $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		if (array_key_exists('domain_id', $filters)) {
			$stmt = $pdo->prepare("
                SELECT id, domain_id, domain_name, domain_url, created_at, updated_at
                  FROM bps_domains
                WHERE domain_id = :id
                LIMIT 1
            ");
			$stmt->execute([':id' => $filters['domain_id']]);
			$row = $stmt->fetch(PDO::FETCH_ASSOC);

			if (!$row) {
				return buildResponse(
					'error',
					404,
					"Domain '{$filters['domain_id']}' not found",
					null,
					[['field' => 'domain_id', 'message' => 'No such domain']]
				);
			}

			return buildResponse(
				'success',
				200,
				'Domain retrieved successfully',
				$row
			);
		}

		$page = max($page, 1);
		$perPage = max($perPage, 0);

		$sortOptions = [
			'domain_id ASC',
			'domain_id DESC',
			'domain_name ASC',
			'domain_name DESC'
		];
		$sort = in_array($sort, $sortOptions) ? $sort : 'domain_id ASC';

		$where = 'domain_name LIKE :search OR domain_id LIKE :search';
		$params = [':search' => "%$search%"];

		foreach ($filters as $field => $value) {
			if (in_array($field, ['domain_id', 'domain_url'])) {
				$paramName = ":filter_$field";
				$where .= " AND $field LIKE $paramName";
				$params[$paramName] = $field === 'domain_id' ? $value : "%$value%";
			}
		}

		$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bps_domains WHERE $where");
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();
		$totalPages = $perPage > 0 ? ceil($total / $perPage) : 1;

		$sql = "SELECT domain_id, domain_name, domain_url, created_at, updated_at
                FROM bps_domains
                WHERE $where
                ORDER BY $sort";

		if ($perPage > 0) {
			$offset = ($page - 1) * $perPage;
			$sql .= " LIMIT :perPage OFFSET :offset";
		}

		$stmt = $pdo->prepare($sql);

		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if ($perPage > 0) {
			$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

		return buildResponse(
			'success',
			200,
			'Domains retrieved successfully',
			[
				'pagination' => $perPage > 0
					? [
						'page' => $page,
						'pages' => $totalPages,
						'per_page' => $perPage,
						'count' => count($domains),
						'total' => $total
					]
					: null,
				'results' => $domains
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve domains: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getSubcat(
	string $search = '',
	string $sort = 'domain_id ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		$page = max(1, (int) $page);
		$isAll = $perPage === 'all';
		$limit = $isAll ? null : max(1, (int) $perPage);
		$offset = $isAll ? 0 : ($page - 1) * $limit;

		$allowedSorts = [
			'title ASC',
			'title DESC',
			'subcat_id ASC',
			'subcat_id DESC',
			'domain_id ASC',
			'domain_id DESC'
		];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'subcat_id ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= ' AND bps_subject_categories.title LIKE :search';
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if (in_array($key, ['domain_id', 'subcat_id']) && isset($value) && $value !== '' && $value !== null) {
				$paramKey = ":$key";
				$where .= " AND bps_subject_categories.$key = $paramKey";
				$params[$paramKey] = $value;
			}
		}

		$countSql = "
            SELECT COUNT(*)
            FROM bps_subject_categories
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_subject_categories.domain_id
            $where
        ";
		$countStmt = $pdo->prepare($countSql);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$sql = "
            SELECT 
                bps_subject_categories.domain_id,
                bps_domains.domain_name,
                bps_subject_categories.subcat_id,
                bps_subject_categories.title,
                bps_subject_categories.created_at,
                bps_subject_categories.updated_at
            FROM bps_subject_categories
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_subject_categories.domain_id
            $where
            ORDER BY $sort
        ";

		if (!$isAll) {
			$sql .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($sql);
		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if (!$isAll) {
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$subcats = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$totalPages = $isAll ? 1 : (int) ceil($total / $limit);

		return buildResponse(
			'success',
			200,
			'Subject categories retrieved successfully',
			[
				'pagination' => [
					'page' => $page,
					'pages' => $totalPages,
					'per_page' => $isAll ? $total : $limit,
					'count' => count($subcats),
					'total' => $total
				],
				'results' => $subcats
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve subject categories: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getSubjects(
	string $search = '',
	string $sort = 'domain_id ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		$page = max(1, (int) $page);
		$isAll = $perPage === 'all';
		$limit = $isAll ? null : max(1, (int) $perPage);
		$offset = $isAll ? 0 : ($page - 1) * $limit;

		$allowedSorts = [
			'domain_id ASC',
			'domain_id DESC',
			'title ASC',
			'title DESC',
			'sub_id ASC',
			'sub_id DESC',
			'subcat_title ASC',
			'subcat_title DESC'
		];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= " AND bps_subjects.title LIKE :search";
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if (in_array($key, ['sub_id', 'domain_id', 'subcat_id']) && isset($value) && $value !== '' && $value !== null) {
				$paramKey = ":$key";
				$where .= " AND bps_subjects.$key = $paramKey";
				$params[$paramKey] = $value;
			}
		}

		$countQuery = "
            SELECT COUNT(*)
			FROM bps_subjects
			LEFT JOIN bps_domains ON bps_domains.domain_id = bps_subjects.domain_id
			LEFT JOIN bps_subject_categories 
				ON bps_subject_categories.subcat_id = bps_subjects.subcat_id
				AND bps_subject_categories.domain_id = bps_subjects.domain_id
            $where
        ";
		$countStmt = $pdo->prepare($countQuery);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$query = "
            SELECT 
                bps_subjects.domain_id,
                bps_domains.domain_name,
                bps_subjects.subcat_id,
                bps_subject_categories.title as subcat_title,
                bps_subjects.sub_id,
                bps_subjects.title,
                bps_subjects.ntable,
                bps_subjects.created_at,
                bps_subjects.updated_at
            FROM bps_subjects
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_subjects.domain_id
            LEFT JOIN bps_subject_categories 
                ON bps_subject_categories.subcat_id = bps_subjects.subcat_id
                AND bps_subject_categories.domain_id = bps_subjects.domain_id
            $where
            ORDER BY $sort
        ";

		if (!$isAll) {
			$query .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($query);
		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if (!$isAll) {
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$totalPages = $isAll ? 1 : (int) ceil($total / $limit);

		return buildResponse(
			'success',
			200,
			'Subjects retrieved successfully',
			[
				'pagination' => [
					'page' => $page,
					'pages' => $totalPages,
					'per_page' => $isAll ? $total : $limit,
					'count' => count($subjects),
					'total' => $total
				],
				'results' => $subjects
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve subjects: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getPeriods(
    string $search = '',
    string $sort = 'domain_id ASC',
    int|string $page = 1,
    int|string $perPage = 10,
    array $filters = []
) {
    try {
        $pdo = getPDO();

        // If a specific period is requested (all three filters: domain_id, var_id, th_id)
        if (array_key_exists('domain_id', $filters) && array_key_exists('var_id', $filters) && array_key_exists('th_id', $filters)) {
            $stmt = $pdo->prepare("
                SELECT 
                    bps_periods.domain_id,
                    bps_domains.domain_name,
                    bps_periods.var_id,
                    bps_variables.title as var_title,
                    bps_periods.th_id,
                    bps_periods.th,
                    bps_periods.created_at,
                    bps_periods.updated_at
                FROM bps_periods
                LEFT JOIN bps_domains ON bps_domains.domain_id = bps_periods.domain_id
                LEFT JOIN bps_variables 
                    ON bps_variables.var_id = bps_periods.var_id
                    AND bps_variables.domain_id = bps_periods.domain_id
                WHERE bps_periods.domain_id = :domain_id
                AND bps_periods.var_id = :var_id
                AND bps_periods.th_id = :th_id
                LIMIT 1
            ");
            $stmt->execute([
                ':domain_id' => $filters['domain_id'],
                ':var_id' => $filters['var_id'],
                ':th_id' => $filters['th_id']
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return buildResponse(
                    'error',
                    404,
                    "Period '{$filters['th_id']}' not found",
                    null,
                    [['field' => 'th_id', 'message' => 'No such period']]
                );
            }

            // Return single period response (like in getDomains)
            return buildResponse(
                'success',
                200,
                'Period retrieved successfully',
                $row
            );
        }

        // Pagination handling for multiple periods
        $page = max($page, 1);
        $perPage = max($perPage, 0);

        $sortOptions = [
            'domain_id ASC',
            'domain_id DESC',
            'th ASC',
            'th DESC',
            'th_id ASC',
            'th_id DESC',
            'var_id ASC',
            'var_id DESC'
        ];
        $sort = in_array($sort, $sortOptions) ? $sort : 'domain_id ASC';
		
		$params = [];
		$where = 'WHERE 1';

        if (!empty($search)) {
			$where = 'WHERE bps_periods.th LIKE :search LIKE :search OR bps_domains.domain_name LIKE :search';
        	$params = [':search' => "%$search%"];
		}

        // Apply additional filters
        foreach ($filters as $field => $value) {
            if (in_array($field, ['domain_id', 'var_id']) && isset($value) && $value !== '' && $value !== null) {
                $where .= " AND bps_periods.$field = :$field";
                $params[":$field"] = $value;
            }
        }

        // Count query to calculate total rows for pagination
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM bps_periods 
			LEFT JOIN bps_domains ON bps_domains.domain_id = bps_periods.domain_id
			LEFT JOIN bps_variables ON bps_variables.var_id = bps_periods.var_id
				AND bps_variables.domain_id = bps_periods.domain_id
			$where");
		
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = $perPage > 0 ? ceil($total / $perPage) : 1;

        // Query to fetch the periods
        $sql = "SELECT 
                    bps_periods.domain_id,
                    bps_domains.domain_name,
                    bps_periods.var_id,
                    bps_variables.title as var_title,
                    bps_periods.th_id,
                    bps_periods.th,
                    bps_periods.created_at,
                    bps_periods.updated_at
                FROM bps_periods
                LEFT JOIN bps_domains ON bps_domains.domain_id = bps_periods.domain_id
                LEFT JOIN bps_variables ON bps_variables.var_id = bps_periods.var_id
                	AND bps_variables.domain_id = bps_periods.domain_id
                $where
                ORDER BY $sort";

        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $sql .= " LIMIT :perPage OFFSET :offset";
        }

        $stmt = $pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        if ($perPage > 0) {
            $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        $periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Return the paginated response
        return buildResponse(
            'success',
            200,
            'Periods retrieved successfully',
            [
                'pagination' => $perPage > 0
                    ? [
                        'page' => $page,
                        'pages' => $totalPages,
                        'per_page' => $perPage,
                        'count' => count($periods),
                        'total' => $total
                    ]
                    : null,
                'results' => $periods
            ]
        );

    } catch (PDOException $e) {
        return buildResponse(
            'error',
            500,
            'Failed to retrieve periods: ' . $e->getMessage(),
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

function getUnits(
	string $search = '',
	string $sort = 'domain_id ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		$allowedSorts = [
			'unit ASC',
			'unit DESC',
			'unit_id ASC',
			'unit_id DESC',
			'domain_id ASC',
			'domain_id DESC'
		];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= " AND unit LIKE :search";
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if (in_array($key, ['domain_id']) && isset($value) && $value !== '' && $value !== null) {
				$where .= " AND bps_units.$key = :$key";
				$params[":$key"] = $value;
			}
		}

		$countQuery = "SELECT COUNT(*) FROM bps_units $where";
		$countStmt = $pdo->prepare($countQuery);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$offset = 0;
		$limit = (int) $perPage;

		if ($perPage !== 'all') {
			$offset = ((int) $page - 1) * $limit;
		}

		$query = "
            SELECT 
                bps_units.domain_id, 
                bps_domains.domain_name,
                bps_units.unit_id, 
                bps_units.unit,
                bps_units.created_at,
                bps_units.updated_at
            FROM bps_units 
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_units.domain_id
            $where 
            ORDER BY $sort
        ";

		if ($perPage !== 'all') {
			$query .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($query);

		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if ($perPage !== 'all') {
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$units = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$totalPages = ($perPage === 'all') ? 1 : ceil($total / $limit);

		return buildResponse(
			'success',
			200,
			'Units retrieved successfully',
			[
				'pagination' => [
					'page' => (int) $page,
					'pages' => $totalPages,
					'per_page' => $perPage === 'all' ? $total : (int) $perPage,
					'count' => count($units),
					'total' => $total
				],
				'results' => $units
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve units: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getVariables(
	string $search = '',
	string $sort = 'domain_id ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		if (array_key_exists('domain_id', $filters) && array_key_exists('var_id', $filters)) {
			$stmt = $pdo->prepare("
                SELECT 
                    v.domain_id,
                    d.domain_name,
                    v.var_id,
                    v.title,
                    v.sub_id,
                    s.title AS sub_name,
                    v.def,
                    v.notes,
                    v.vertical,
                    vv.vervar AS vertical_title,
                    v.unit,
                    v.graph_id,
                    v.graph_name,
                    v.created_at,
                    v.updated_at
                FROM bps_variables AS v
                LEFT JOIN bps_domains AS d  ON d.domain_id = v.domain_id
                LEFT JOIN bps_subjects AS s  ON s.sub_id    = v.sub_id
					AND s.domain_id = v.domain_id
                LEFT JOIN bps_vertical_variables AS vv ON vv.vervar_id  = v.vertical
                    AND vv.var_id     = v.var_id
					AND vv.domain_id  = v.domain_id
                WHERE v.domain_id = :domain_id
                  	AND v.var_id    = :var_id
                LIMIT 1
            ");
			$stmt->execute([
				':domain_id' => $filters['domain_id'],
				':var_id' => $filters['var_id']
			]);
			$variable = $stmt->fetch(PDO::FETCH_ASSOC);

			if (!$variable) {
				return buildResponse(
					'error',
					404,
					"Variable '{$filters['var_id']}' in domain '{$filters['domain_id']}' not found",
					null,
					[['field' => 'var_id', 'message' => 'No such variable']]
				);
			}

			return buildResponse(
				'success',
				200,
				'Variable retrieved successfully',
				$variable
			);
		}

		$allowedSorts = [
			'title ASC',
			'title DESC',
			'var_id ASC',
			'var_id DESC',
			'domain_id ASC',
			'domain_id DESC',
			'sub_id ASC',
			'sub_id DESC',
			'vertical ASC',
			'vertical DESC'
		];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= " AND bps_variables.title LIKE :search OR bps_variables.var_id LIKE :search";
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if ($value === '' || $value === null) {
				continue;
			}

			switch ($key) {
				case 'domain_id':
				case 'var_id':
				case 'sub_id':
					$where .= " AND bps_variables.$key = :$key";
					$params[":$key"] = $value;
					break;
				case 'vertical':
					$where .= " AND bps_variables.vertical = :vertical";
					$params[':vertical'] = $value;
					break;
			}
		}

		$countQuery = "
			SELECT COUNT(*) FROM bps_variables 
			LEFT JOIN bps_domains ON bps_domains.domain_id = bps_variables.domain_id
			LEFT JOIN bps_subjects 
				ON bps_subjects.sub_id = bps_variables.sub_id
				AND bps_subjects.domain_id = bps_variables.domain_id
			LEFT JOIN bps_vertical_variables 
				ON bps_vertical_variables.vervar_id = bps_variables.vertical
				AND bps_vertical_variables.var_id = bps_variables.var_id
				AND bps_vertical_variables.domain_id = bps_variables.domain_id
			$where
		";
		$countStmt = $pdo->prepare($countQuery);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$offset = 0;
		$limit = (int) $perPage;

		if ($perPage !== 'all') {
			$offset = ((int) $page - 1) * $limit;
		}

		$query = "
            SELECT 
                bps_variables.domain_id, 
                bps_domains.domain_name,
                bps_variables.var_id, 
                bps_variables.title,
                bps_variables.sub_id, 
                bps_subjects.title as sub_name, 
                bps_variables.def, 
                bps_variables.notes, 
                bps_variables.vertical,
                bps_vertical_variables.vervar as vertical_title,
                bps_variables.unit, 
                bps_variables.graph_id, 
                bps_variables.graph_name,
                bps_variables.created_at,
                bps_variables.updated_at
            FROM bps_variables 
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_variables.domain_id
			LEFT JOIN bps_subjects 
				ON bps_subjects.sub_id = bps_variables.sub_id
				AND bps_subjects.domain_id = bps_variables.domain_id
			LEFT JOIN bps_vertical_variables 
				ON bps_vertical_variables.vervar_id = bps_variables.vertical
				AND bps_vertical_variables.var_id = bps_variables.var_id
				AND bps_vertical_variables.domain_id = bps_variables.domain_id
			$where
            ORDER BY $sort
        ";

		if ($perPage !== 'all') {
			$query .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($query);

		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if ($perPage !== 'all') {
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$variables = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$totalPages = ($perPage === 'all') ? 1 : ceil($total / $limit);

		return buildResponse(
			'success',
			200,
			'Variables retrieved successfully',
			[
				'pagination' => [
					'page' => (int) $page,
					'pages' => $totalPages,
					'per_page' => $perPage === 'all' ? $total : (int) $perPage,
					'count' => count($variables),
					'total' => $total
				],
				'results' => $variables
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve variables: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getVerticalVariables(
	string $search = '',
	string $sort = 'domain_id ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
) {
	try {
		$pdo = getPDO();

		if (
            array_key_exists('domain_id', $filters) &&
            array_key_exists('var_id',    $filters) &&
            array_key_exists('vervar_id',$filters)
		) {
            $stmt = $pdo->prepare("
                SELECT 
                    v.domain_id,
                    d.domain_name,
                    v.var_id,
                    var.title AS var_title,
                    v.vervar_id,
                    v.vervar,
                    v.item_ver_id,
                    v.group_ver_id,
                    v.name_group_ver_id,
                    v.created_at,
                    v.updated_at
                FROM bps_vertical_variables AS v
                LEFT JOIN bps_domains            AS d   ON d.domain_id = v.domain_id
                LEFT JOIN bps_variables          AS var ON var.var_id    = v.var_id
					AND var.domain_id = v.domain_id
                WHERE v.domain_id   = :domain_id
                  	AND v.var_id      = :var_id
                  	AND v.vervar_id   = :vervar_id
                LIMIT 1
            ");
            $stmt->execute([
                ':domain_id'  => $filters['domain_id'],
                ':var_id'     => $filters['var_id'],
                ':vervar_id'  => $filters['vervar_id']
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (! $row) {
                return buildResponse(
                    'error',
                    404,
                    "Vertical variable '{$filters['vervar_id']}' not found in domain '{$filters['domain_id']}', var '{$filters['var_id']}'",
                    null,
                    [['field'=>'vervar_id','message'=>'No such vertical variable']]
                );
            }

            return buildResponse(
                'success',
                200,
                'Vertical variable retrieved successfully',
                $row
            );
        }

		$allowedSorts = [
			'vervar ASC',
			'vervar DESC',
			'vervar_id ASC',
			'vervar_id DESC',
			'var_id ASC',
			'var_id DESC',
			'domain_id ASC',
			'domain_id DESC',
		];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= " AND bps_vertical_variables.vervar LIKE :search OR bps_vertical_variables.vervar_id LIKE :search";
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if ($value === '' || $value === null) {
				continue;
			}

			switch ($key) {
				case 'domain_id':
					$where .= " AND bps_vertical_variables.domain_id = :domain_id";
					$params[':domain_id'] = $value;
					break;
				case 'var_id':
					$where .= " AND bps_vertical_variables.var_id = :var_id";
					$params[':var_id'] = $value;
					break;
			}
		}

		$countQuery = "
			SELECT 
				COUNT(*) 
			FROM bps_vertical_variables 
			LEFT JOIN bps_domains ON bps_domains.domain_id = bps_vertical_variables.domain_id
			LEFT JOIN bps_variables
				ON bps_variables.var_id = bps_vertical_variables.var_id
				AND bps_variables.domain_id = bps_vertical_variables.domain_id
			$where
		";
		$countStmt = $pdo->prepare($countQuery);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$offset = 0;
		$limit = (int) $perPage;

		if ($perPage !== 'all') {
			$offset = ((int) $page - 1) * $limit;
		}

		$query = "
            SELECT 
                bps_vertical_variables.domain_id,
                bps_domains.domain_name,
                bps_vertical_variables.var_id,
                bps_variables.title as var_title,
                bps_vertical_variables.vervar_id,
                bps_vertical_variables.vervar,
                bps_vertical_variables.item_ver_id,
                bps_vertical_variables.group_ver_id,
                bps_vertical_variables.name_group_ver_id,
                bps_vertical_variables.created_at,
                bps_vertical_variables.updated_at
            FROM bps_vertical_variables
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_vertical_variables.domain_id
			LEFT JOIN bps_variables
				ON bps_variables.var_id = bps_vertical_variables.var_id
				AND bps_variables.domain_id = bps_vertical_variables.domain_id
            $where
            ORDER BY $sort
        ";

		if ($perPage !== 'all') {
			$query .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($query);
		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
		}

		if ($perPage !== 'all') {
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
		}

		$stmt->execute();
		$verticalVars = $stmt->fetchAll(PDO::FETCH_ASSOC);

		$totalPages = ($perPage === 'all') ? 1 : ceil($total / $limit);

		return buildResponse(
			'success',
			200,
			'Vertical variables retrieved successfully',
			[
				'pagination' => [
					'page' => (int) $page,
					'pages' => $totalPages,
					'per_page' => $perPage === 'all' ? $total : (int) $perPage,
					'count' => count($verticalVars),
					'total' => $total
				],
				'results' => $verticalVars
			]
		);
	} catch (PDOException $e) {
		return buildResponse(
			'error',
			500,
			'Failed to retrieve vertical variables: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

function getDerivedVariables(
    string $search = '',
    string $sort = 'domain_id ASC',
    int|string $page = 1,
    int|string $perPage = 10,
    array $filters = []
): array {
    try {
        $pdo = getPDO();

        // If a specific derived variable is requested (domain_id, var_id, turvar_id filters provided)
        if (
            array_key_exists('domain_id', $filters) &&
            array_key_exists('var_id', $filters) &&
            array_key_exists('turvar_id', $filters)
        ) {
            $stmt = $pdo->prepare("
                SELECT 
                    v.domain_id,
                    d.domain_name,
                    v.var_id,
                    var.title AS var_title,
                    v.turvar_id,
                    v.turvar,
                    v.group_turvar_id,
                    v.name_group_turvar,
                    v.created_at,
                    v.updated_at
                FROM bps_derived_variables AS v
                LEFT JOIN bps_domains AS d  ON d.domain_id = v.domain_id
                LEFT JOIN bps_variables AS var ON var.var_id = v.var_id
                    AND var.domain_id = v.domain_id
                WHERE v.domain_id = :domain_id
                    AND v.var_id = :var_id
                    AND v.turvar_id = :turvar_id
                LIMIT 1
            ");
            $stmt->execute([
                ':domain_id' => $filters['domain_id'],
                ':var_id' => $filters['var_id'],
                ':turvar_id' => $filters['turvar_id']
            ]);
            $variable = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$variable) {
                return buildResponse(
                    'error',
                    404,
                    "Derived variable '{$filters['turvar_id']}' not found in domain '{$filters['domain_id']}', var '{$filters['var_id']}'",
                    null,
                    [['field' => 'turvar_id', 'message' => 'No such derived variable']]
                );
            }

            // Return the single derived variable (like in getDomains)
            return buildResponse(
                'success',
                200,
                'Derived variable retrieved successfully',
                $variable
            );
        }

        // Pagination handling for multiple derived variables
        $page = max($page, 1);
        $perPage = max($perPage, 0);

        // Allowable sort options
        $allowedSorts = [
            'turvar ASC',
            'turvar DESC',
            'turvar_id ASC',
            'turvar_id DESC',
            'group_turvar_id ASC',
            'group_turvar_id DESC',
            'domain_id ASC',
            'domain_id DESC'
        ];
        $sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

        // Prepare the search query
        $params = [];
        $where = 'WHERE 1';

        if (!empty($search)) {
            $where .= " AND bps_derived_variables.turvar LIKE :search";
            $params[':search'] = "%$search%";
        }

        foreach ($filters as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }

            switch ($key) {
                case 'domain_id':
                case 'var_id':
                case 'turvar_id':
                case 'group_turvar_id':
                    $where .= " AND bps_derived_variables.$key = :$key";
                    $params[":$key"] = $value;
                    break;
            }
        }

        // Count query to calculate total rows for pagination
        $countQuery = "SELECT COUNT(*) FROM bps_derived_variables $where";
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = $perPage > 0 ? ceil($total / $perPage) : 1;

        // Main query to fetch derived variables
        $query = "
            SELECT 
                bps_derived_variables.domain_id,
                bps_domains.domain_name,
                bps_derived_variables.var_id,
                bps_variables.title AS var_title,
                bps_derived_variables.turvar_id,
                bps_derived_variables.turvar,
                bps_derived_variables.group_turvar_id,
                bps_derived_variables.name_group_turvar,
                bps_derived_variables.created_at,
                bps_derived_variables.updated_at
            FROM bps_derived_variables
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_derived_variables.domain_id
            LEFT JOIN bps_variables
                ON bps_variables.var_id = bps_derived_variables.var_id
                AND bps_variables.domain_id = bps_derived_variables.domain_id
            $where
            ORDER BY $sort
        ";

        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $pdo->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        if ($perPage > 0) {
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Return the paginated response
        return buildResponse(
            'success',
            200,
            'Derived variables retrieved successfully',
            [
                'pagination' => [
                    'page' => (int) $page,
                    'pages' => $totalPages,
                    'per_page' => $perPage === 'all' ? $total : (int) $perPage,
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
            'Failed to retrieve derived variables: ' . $e->getMessage(),
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

function getDerivedPeriods(
    string $search = '',
    string $sort = 'domain_id ASC',
    int|string $page = 1,
    int|string $perPage = 10,
    array $filters = []
): array {
    try {
        $pdo = getPDO();

        // If a specific derived period is requested (domain_id, var_id, turth_id filters provided)
        if (
            array_key_exists('domain_id', $filters) &&
            array_key_exists('var_id', $filters) &&
            array_key_exists('turth_id', $filters)
        ) {
            $stmt = $pdo->prepare("
                SELECT 
                    p.domain_id,
                    d.domain_name,
                    p.var_id,
                    var.title AS var_title,
                    p.turth_id,
                    p.turth,
                    p.group_turth_id,
                    p.name_group_turth,
                    p.created_at,
                    p.updated_at
                FROM bps_derived_periods AS p
                LEFT JOIN bps_domains AS d ON d.domain_id = p.domain_id
                LEFT JOIN bps_variables AS var ON var.var_id = p.var_id
                    AND var.domain_id = p.domain_id
                WHERE p.domain_id = :domain_id
                    AND p.var_id = :var_id
                    AND p.turth_id = :turth_id
                LIMIT 1
            ");
            $stmt->execute([
                ':domain_id' => $filters['domain_id'],
                ':var_id' => $filters['var_id'],
                ':turth_id' => $filters['turth_id']
            ]);
            $period = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$period) {
                return buildResponse(
                    'error',
                    404,
                    "Derived period '{$filters['turth_id']}' not found in domain '{$filters['domain_id']}', var '{$filters['var_id']}'",
                    null,
                    [['field' => 'turth_id', 'message' => 'No such derived period']]
                );
            }

            // Return the single derived period (like in getDomains)
            return buildResponse(
                'success',
                200,
                'Derived period retrieved successfully',
                $period
            );
        }

        // Pagination handling for multiple derived periods
        $page = max($page, 1);
        $perPage = max($perPage, 0);

        // Allowable sort options
        $allowedSorts = [
            'turth ASC',
            'turth DESC',
            'turth_id ASC',
            'turth_id DESC',
            'domain_id ASC',
            'domain_id DESC',
            'group_turth_id ASC',
            'group_turth_id DESC'
        ];
        $sort = in_array($sort, $allowedSorts) ? $sort : 'domain_id ASC';

        // Prepare the search query
        $params = [];
        $where = 'WHERE 1';

        if (!empty($search)) {
            $where .= " AND bps_derived_periods.turth LIKE :search";
            $params[':search'] = "%$search%";
        }

        foreach ($filters as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }

            switch ($key) {
                case 'domain_id':
                case 'var_id':
                case 'turth_id':
                case 'group_turth_id':
                    $where .= " AND bps_derived_periods.$key = :$key";
                    $params[":$key"] = $value;
                    break;
            }
        }

        // Count query to calculate total rows for pagination
        $countQuery = "SELECT COUNT(*) FROM bps_derived_periods $where";
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = $perPage > 0 ? ceil($total / $perPage) : 1;

        // Main query to fetch derived periods
        $query = "
            SELECT 
                bps_derived_periods.domain_id,
                bps_domains.domain_name,
                bps_derived_periods.var_id,
                bps_variables.title AS var_title,
                bps_derived_periods.turth_id,
                bps_derived_periods.turth,
                bps_derived_periods.group_turth_id,
                bps_derived_periods.name_group_turth,
                bps_derived_periods.created_at,
                bps_derived_periods.updated_at
            FROM bps_derived_periods
            LEFT JOIN bps_domains ON bps_domains.domain_id = bps_derived_periods.domain_id
            LEFT JOIN bps_variables
                ON bps_variables.var_id = bps_derived_periods.var_id
                AND bps_variables.domain_id = bps_derived_periods.domain_id
            $where
            ORDER BY $sort
        ";

        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $pdo->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        if ($perPage > 0) {
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        $periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Return the paginated response
        return buildResponse(
            'success',
            200,
            'Derived periods retrieved successfully',
            [
                'pagination' => [
                    'page' => (int) $page,
                    'pages' => $totalPages,
                    'per_page' => $perPage === 'all' ? $total : (int) $perPage,
                    'count' => count($periods),
                    'total' => $total
                ],
                'results' => $periods
            ]
        );

    } catch (PDOException $e) {
        return buildResponse(
            'error',
            500,
            'Failed to retrieve derived periods: ' . $e->getMessage(),
            null,
            [['field' => null, 'message' => $e->getMessage()]]
        );
    }
}

function getItemKuesioner(
	string $search = '',
	string $sort = 'id_itemkuesioner ASC',
	int|string $page = 1,
	int|string $perPage = 10,
	array $filters = []
): array {
	try {
		$pdo = getPDO();

		// If id_itemkuesioner is provided, fetch the single item kuesioner
        if (array_key_exists('id_itemkuesioner', $filters)) {
            $stmt = $pdo->prepare("
                SELECT 
                    id_itemkuesioner,
                    id_pertanyaan,
                    pertanyaan
                FROM item_kuesioner
                WHERE id_itemkuesioner = :id_itemkuesioner
                LIMIT 1
            ");
            $stmt->execute([':id_itemkuesioner' => $filters['id_itemkuesioner']]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                return buildResponse(
                    'error',
                    404,
                    "Item kuesioner '{$filters['id_itemkuesioner']}' not found",
                    null,
                    [['field' => 'id_itemkuesioner', 'message' => 'No such item kuesioner']]
                );
            }

            // Return the single item response (like in getDomains)
            return buildResponse(
                'success',
                200,
                'Item retrieved successfully',
                $item
            );
        }

		$page = max($page, 1);
        $perPage = max($perPage, 0);

		$allowedSorts = ['id_itemkuesioner ASC', 'id_itemkuesioner DESC', 'id_pertanyaan ASC', 'id_pertanyaan DESC', 'pertanyaan ASC', 'pertanyaan DESC'];
		$sort = in_array($sort, $allowedSorts) ? $sort : 'id_itemkuesioner ASC';

		$params = [];
		$where = 'WHERE 1';

		if (!empty($search)) {
			$where .= " AND (
                id_itemkuesioner LIKE :search
                OR id_pertanyaan LIKE :search
                OR pertanyaan LIKE :search
            )";
			$params[':search'] = "%$search%";
		}

		foreach ($filters as $key => $value) {
			if ($value === '' || $value === null)
				continue;
			if (in_array($key, ['id_itemkuesioner', 'id_pertanyaan'])) {
				$where .= " AND $key = :$key";
				$params[":$key"] = $value;
			}
		}

		$countQuery = "SELECT COUNT(*) FROM item_kuesioner $where";
		$countStmt = $pdo->prepare($countQuery);
		$countStmt->execute($params);
		$total = (int) $countStmt->fetchColumn();

		$offset = 0;
		$limit = (int) $perPage;
		if ($perPage !== 'all') {
			$offset = ((int) $page - 1) * $limit;
		}

		$query = "
            SELECT 
                id_itemkuesioner,
                id_pertanyaan,
                pertanyaan
            FROM item_kuesioner
            $where
            ORDER BY $sort
        ";

		if ($perPage !== 'all') {
			$query .= " LIMIT :limit OFFSET :offset";
		}

		$stmt = $pdo->prepare($query);
		foreach ($params as $key => $value) {
			$stmt->bindValue($key, $value);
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
			'Items retrieved successfully',
			[
				'pagination' => [
					'page' => (int) $page,
					'pages' => $totalPages,
					'per_page' => $perPage === 'all' ? $total : (int) $perPage,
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
			'Failed to retrieve items: ' . $e->getMessage(),
			null,
			[['field' => null, 'message' => $e->getMessage()]]
		);
	}
}

/**
 * Upsert (REPLACE) multiple jawaban_kuesioner rows from request data.
 *
 * Each input row should contain:
 *  - id_itemkuesioner (int)
 *  - nama_wilayah (string, used to find id_wilayah via LIKE)
 *  - nilai (numeric/int)
 *  - id_bulandata (int)
 *  - tahun_data (int)
 *
 * @param array $rows Array of associative arrays from the "data" payload
 * @param array $defaults Optional: override defaults: id_user, id_sumberdata, sumberdata, valid, keterangan, user_valid
 * @return array [ 'success' => int, 'failed' => int, 'items' => [ per-row results ] ]
 */
function upsert_jawaban_kuesioner(
    array $rows,
    array $defaults = []
): array {
    $pdo = getPDO();

    $cfg = array_merge([
        'id_user'       => 'iga_dkn',
        'id_sumberdata' => 999,
        'sumberdata'    => 'TRANS-X',
        'valid'         => 1,
        'keterangan'    => '',
        'user_valid'    => 'iga_dkn',
    ], $defaults);

    // Lookup statements
    $stmtWilayahExactCS = $pdo->prepare(
        "SELECT id_wilayah FROM wilayah WHERE BINARY nama = :nama LIMIT 1"
    );
    $stmtWilayahExactCI = $pdo->prepare(
        "SELECT id_wilayah FROM wilayah WHERE LOWER(nama) = LOWER(:nama) LIMIT 1"
    );
    $stmtWilayahAliasLike = $pdo->prepare(
        "SELECT id_wilayah, transdata_alias
           FROM wilayah
          WHERE transdata_alias IS NOT NULL
            AND transdata_alias <> ''
            AND transdata_alias LIKE :kw"
    );

    // Upsert statement
    $stmtReplace = $pdo->prepare(
        "REPLACE INTO jawaban_kuesioner (
            id_itemkuesioner, id_wilayah, id_user, nilai, id_sumberdata, sumberdata,
            id_bulandata, tahun_data, valid, keterangan, tgl_simpan, user_valid, tgl_valid
        ) VALUES (
            :id_itemkuesioner, :id_wilayah, :id_user, :nilai, :id_sumberdata, :sumberdata,
            :id_bulandata, :tahun_data, :valid, :keterangan, NOW(), :user_valid, NOW()
        )"
    );

    $result = ['success' => 0, 'failed' => 0, 'items' => []];

    // ONLY strip "PROVINSI "
    $normalizeWilayah = static function (string $name): string {
        $name = trim($name);
        $name = preg_replace('/^PROVINSI\s+/i', '', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        return trim($name);
    };

    $findWilayahId = function (string $namaWilayah) use (
        $stmtWilayahExactCS,
        $stmtWilayahExactCI,
        $stmtWilayahAliasLike
    ) {
        // 1) exact case-sensitive
        $stmtWilayahExactCS->execute([':nama' => $namaWilayah]);
        $id = $stmtWilayahExactCS->fetchColumn();
        $stmtWilayahExactCS->closeCursor();
        if ($id) return (int)$id;

        // 2) exact case-insensitive
        $stmtWilayahExactCI->execute([':nama' => $namaWilayah]);
        $id = $stmtWilayahExactCI->fetchColumn();
        $stmtWilayahExactCI->closeCursor();
        if ($id) return (int)$id;

        // 3) alias list exact match (split by comma)
        $stmtWilayahAliasLike->execute([':kw' => '%' . $namaWilayah . '%']);
        $foundId = null;
        while ($row = $stmtWilayahAliasLike->fetch(PDO::FETCH_ASSOC)) {
            $aliases = array_map('trim', explode(',', (string)$row['transdata_alias']));
            foreach ($aliases as $alias) {
                if ($alias === $namaWilayah) {
                    $foundId = (int)$row['id_wilayah'];
                    break 2;
                }
            }
            foreach ($aliases as $alias) {
                if (mb_strtolower($alias) === mb_strtolower($namaWilayah)) {
                    $foundId = (int)$row['id_wilayah'];
                    break 2;
                }
            }
        }
        $stmtWilayahAliasLike->closeCursor();

        return $foundId;
    };

    foreach ($rows as $idx => $row) {
        // Validate required fields
        $missing = [];
        foreach (['id_itemkuesioner', 'nama_wilayah', 'nilai', 'tahun_data'] as $field) {
            if (!array_key_exists($field, $row)) $missing[] = $field;
        }
        if ($missing) {
            $msg = 'Missing fields: ' . implode(', ', $missing);
            $result['failed']++;
            $result['items'][] = [
                'index' => (int)$idx,
                'status' => 'error',
                'message' => $msg,
            ];
            log_transx($row, $msg);
            continue;
        }

        // Normalize wilayah name
        $namaWilayahRaw = (string)$row['nama_wilayah'];
        $namaWilayah    = $normalizeWilayah($namaWilayahRaw);
        if ($namaWilayah === '') {
            $msg = 'nama_wilayah is empty';
            $result['failed']++;
            $result['items'][] = [
                'index' => (int)$idx,
                'status' => 'error',
                'message' => $msg,
            ];
            log_transx($row, $msg);
            continue;
        }

        // Resolve wilayah
        if (mb_strtolower($namaWilayah) === 'indonesia') {
            $idWilayah = 34;
        } else {
            $idWilayah = $findWilayahId($namaWilayah);
            if ($idWilayah === null) {
                $msg = "id_wilayah not found for wilayah '{$namaWilayah}'";
                $result['failed']++;
                $result['items'][] = [
                    'index' => (int)$idx,
                    'status' => 'error',
                    'message' => $msg,
                ];
                log_transx($row, $msg);
                continue;
            }
        }

        $idBulandata = '';
        if (array_key_exists('id_bulandata', $row)) {
            $idBulandata = ($row['id_bulandata'] === null || $row['id_bulandata'] === '')
                ? ''
                : (string)$row['id_bulandata'];
        }
        $keterangan = '';
        if (array_key_exists('keterangan', $row)) {
            $keterangan = ($row['keterangan'] === null || $row['keterangan'] === '')
                ? ''
                : (string)$row['keterangan'];
        }

        // Upsert (per-row commit)
        try {
            $stmtReplace->bindValue(':id_itemkuesioner', (int)$row['id_itemkuesioner'], PDO::PARAM_INT);
            $stmtReplace->bindValue(':id_wilayah',      (int)$idWilayah,               PDO::PARAM_INT);
            $stmtReplace->bindValue(':id_user',         (string)$cfg['id_user'],       PDO::PARAM_STR);
            $stmtReplace->bindValue(':nilai',           $row['nilai']);
            $stmtReplace->bindValue(':id_sumberdata',   (int)$cfg['id_sumberdata'],    PDO::PARAM_INT);
            $stmtReplace->bindValue(':sumberdata',      (string)$cfg['sumberdata'],    PDO::PARAM_STR);
            $stmtReplace->bindValue(':id_bulandata',    $idBulandata,                  PDO::PARAM_STR);
            $stmtReplace->bindValue(':tahun_data',      (int)$row['tahun_data'],       PDO::PARAM_INT);
            $stmtReplace->bindValue(':valid',           (int)$cfg['valid'],            PDO::PARAM_INT);
            $stmtReplace->bindValue(':keterangan',      (string)$keterangan,           PDO::PARAM_STR);
            $stmtReplace->bindValue(':user_valid',      (string)$cfg['user_valid'],    PDO::PARAM_STR);

            $stmtReplace->execute();

            $result['success']++;
            $result['items'][] = [
                'index'            => (int)$idx,
                'status'           => 'success',
                'id_wilayah'       => (int)$idWilayah,
                'nama_wilayah'     => $namaWilayahRaw,
                'id_itemkuesioner' => (int)$row['id_itemkuesioner'],
                'nilai'            => $row['nilai'],
                'tahun_data'       => $row['tahun_data'],
                'id_bulandata'     => $idBulandata,
            ];
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if ($e instanceof PDOException && isset($e->errorInfo[0], $e->errorInfo[1])) {
                $msg .= " (SQLSTATE {$e->errorInfo[0]} / Code {$e->errorInfo[1]})";
            }

            $result['failed']++;
            $result['items'][] = [
                'index' => (int)$idx,
                'status' => 'error',
                'message' => $msg,
            ];
            log_transx($row, $msg);
        }
    }

    return $result;
}

/**
 * Error-only logger for TRANS-X upserts.
 * Writes compact JSON of input row (parameter) and error message (response).
 * Swallows its own errors so it never affects main flow.
 */
function log_transx($parameter, $response): void
{
    try {
        $pdo = getPDO();
        static $stmt = null;

        if ($stmt === null) {
            $stmt = $pdo->prepare(
                "INSERT INTO transx_log (parameter, response) VALUES (:parameter, :response)"
            );
        }

        $paramStr = is_string($parameter) ? $parameter : json_encode($parameter, JSON_UNESCAPED_UNICODE);
        $respStr  = is_string($response)  ? $response  : json_encode($response,  JSON_UNESCAPED_UNICODE);

        // fit VARCHAR(1000)
        if (function_exists('mb_substr')) {
            $paramStr = mb_substr($paramStr ?? '', 0, 1000);
            $respStr  = mb_substr($respStr  ?? '', 0, 1000);
        } else {
            $paramStr = substr($paramStr ?? '', 0, 1000);
            $respStr  = substr($respStr  ?? '', 0, 1000);
        }

        $stmt->execute([
            ':parameter' => $paramStr,
            ':response'  => $respStr,
        ]);
    } catch (Throwable $e) {
        
    }
}

