<?php

require 'app/api_functions.php';
var_dump(fetchDomains(API_KEY, 'all')); // {status: 'success', data: [{domain_id, domain_name}, ...], pages: X}
// var_dump(fetchDomains(API_KEY, 'kabbyprov', '1100')); // Cities in province 1100
// var_dump(fetchAllDomains(API_KEY, 'prov')); // All provinces

// var_dump(fetchSubcat(API_KEY, '1100', 'ind')); // Subcategories for domain 1100
// var_dump(fetchAllSubcat(API_KEY, '1100', 'eng')); // All subcategories for domain 1100