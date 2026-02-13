<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'data/BeanFactory.php';

global $db;
$modules = array('ZTR_Zones', 'ZTR_AssignmentRules', 'ZTR_ZoneMembers');
foreach ($modules as $module) {
    $bean = BeanFactory::newBean($module);
    if (!$bean) {
        echo "bean_missing:$module\n";
        continue;
    }
    $db->repairTable($bean, true);
    echo "repaired:$module\n";
}