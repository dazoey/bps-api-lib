<?php
// Define project root constant
define('PROJECT_ROOT', dirname(__DIR__)); // Resolves to /var/www/html/lemhannas/bpsapi_new

// Set include path to app/ directory
set_include_path(get_include_path() . PATH_SEPARATOR . PROJECT_ROOT . '/app');

// Load Composer autoloader
require_once PROJECT_ROOT . '/vendor/autoload.php';

// Load core dependencies
require_once 'config.php';
require_once 'helper.php';
require_once 'api_functions.php';
require_once 'api_mapping_functions.php';
require_once 'db_functions.php';
require_once 'db_mappings.php';
require_once 'validation.php';