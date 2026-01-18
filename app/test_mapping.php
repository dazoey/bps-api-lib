<?php

require_once 'bootstrap.php';

$result = sync(501); // mappingId=501, page=1, perPage=25
echo json_encode($result);