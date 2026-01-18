<?php

function validateFilters(array $filters, string $context): array
{
    $errors = [];

	if (!empty($filters['domain_id']) && !preg_match('/^\d{4}$/', $filters['domain_id'])) {
        $errors[] = ['field' => 'domain_id', 'message' => 'domain_id must be a 4-digit number'];
    }

    switch ($context) {
        case 'domains':
            if (!empty($filters['domain_url']) && !filter_var($filters['domain_url'], FILTER_VALIDATE_URL)) {
                $errors[] = ['field' => 'domain_url', 'message' => 'domain_url must be a valid URL'];
            }
            break;

        case 'subject_categories':
            if (!empty($filters['subcat_id']) && !is_numeric($filters['subcat_id'])) {
                $errors[] = ['field' => 'subcat_id', 'message' => 'subcat_id must be numeric'];
            }
            break;

        case 'subjects':
            if (!empty($filters['subcat_id']) && !is_numeric($filters['subcat_id'])) {
                $errors[] = ['field' => 'subcat_id', 'message' => 'subcat_id must be numeric'];
            }
            if (!empty($filters['sub_id']) && !is_numeric($filters['sub_id'])) {
                $errors[] = ['field' => 'sub_id', 'message' => 'sub_id must be numeric'];
            }
            break;

        case 'periods':
            if (!empty($filters['th_id']) && !is_numeric($filters['th_id'])) {
                $errors[] = ['field' => 'th_id', 'message' => 'th_id must be numeric'];
            }
			if (!empty($filters['var_id']) && !is_numeric($filters['var_id'])) {
                $errors[] = ['field' => 'var_id', 'message' => 'var_id must be numeric'];
            }
            break;

        case 'units':
            if (!empty($filters['unit_id']) && !is_numeric($filters['unit_id'])) {
                $errors[] = ['field' => 'unit_id', 'message' => 'unit_id must be numeric'];
            }
            break;

        case 'variables':
			if (!empty($filters['var_id']) && !is_numeric($filters['var_id'])) {
				$errors[] = ['field' => 'var_id', 'message' => 'var_id must be numeric'];
			}
			if (!empty($filters['sub_id']) && !is_numeric($filters['sub_id'])) {
				$errors[] = ['field' => 'sub_id', 'message' => 'sub_id must be numeric'];
			}
			if (!empty($filters['vertical']) && !is_numeric($filters['vertical'])) {
				$errors[] = ['field' => 'vertical', 'message' => 'vertical must be numeric'];
			}
			break;

        case 'vertical_variables':
			if (!empty($filters['vervar_id']) && !is_numeric($filters['vervar_id'])) {
				$errors[] = ['field' => 'vervar_id', 'message' => 'vervar_id must be numeric'];
			}
			if (!empty($filters['var_id']) && !is_numeric($filters['var_id'])) {
				$errors[] = ['field' => 'var_id', 'message' => 'var_id must be numeric'];
			}
			if (!empty($filters['group_ver_id']) && !is_numeric($filters['group_ver_id'])) {
				$errors[] = ['field' => 'group_ver_id', 'message' => 'group_ver_id must be numeric'];
			}
			break;

        case 'derived_periods':
			if (!empty($filters['turth_id']) && !is_numeric($filters['turth_id'])) {
				$errors[] = ['field' => 'turth_id', 'message' => 'turth_id must be numeric'];
			}
			if (!empty($filters['group_turth_id']) && !is_numeric($filters['group_turth_id'])) {
				$errors[] = ['field' => 'group_turth_id', 'message' => 'group_turth_id must be numeric'];
			}
			break;


        case 'derived_variables':
			if (!empty($filters['turvar_id']) && !is_numeric($filters['turvar_id'])) {
				$errors[] = ['field' => 'turvar_id', 'message' => 'turvar_id must be numeric'];
			}
			if (!empty($filters['group_turvar_id']) && !is_numeric($filters['group_turvar_id'])) {
				$errors[] = ['field' => 'group_turvar_id', 'message' => 'group_turvar_id must be numeric'];
			}
			break;


		default:
			break;
    }

    return $errors;
}

function validatePagination($page, $perPage): array
{
    $errors = [];

    if (!is_numeric($page) || (int)$page < 1) {
        $errors[] = ['field' => 'page', 'message' => 'page must be a positive integer'];
    }

    if ($perPage !== 'all' && (!is_numeric($perPage) || (int)$perPage < 0)) {
        $errors[] = ['field' => 'per_page', 'message' => 'per_page must be a non-negative integer or "all"'];
    }

    return $errors;
}
