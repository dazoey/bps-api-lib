<?php
require_once 'db_functions.php';

$result = getDomains('', 'domain_id DESC', 1, 50);
echo json_encode($result, JSON_PRETTY_PRINT);