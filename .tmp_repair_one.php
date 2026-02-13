<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'data/BeanFactory.php';

global $db;
$bean = BeanFactory::newBean('ZTR_Zones');
$sql = $db->repairTable($bean, false);
echo $sql;