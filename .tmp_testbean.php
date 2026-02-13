<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'data/BeanFactory.php';
$module = $argv[1] ?? 'ZTR_Zones';
$bean = BeanFactory::newBean($module);
echo is_object($bean) ? get_class($bean) : 'false';
echo "\n";