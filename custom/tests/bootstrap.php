<?php
define('sugarEntry', true);

$rootPath = realpath(__DIR__ . '/../../');
if ($rootPath === false) {
    throw new RuntimeException('Unable to resolve project root path for tests.');
}

set_include_path($rootPath . PATH_SEPARATOR . get_include_path());
chdir($rootPath);

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

require_once $rootPath . '/data/SugarBean.php';
require_once $rootPath . '/include/SugarObjects/templates/basic/Basic.php';
