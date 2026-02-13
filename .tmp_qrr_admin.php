<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'modules/Administration/QuickRepairAndRebuild.php';
require_once 'modules/Users/User.php';

global $current_user;
$current_user = new User();
$current_user->getSystemUser();
$current_user->is_admin = '1';

$repair = new RepairAndClear();
$repair->repairAndClearAll(array('clearAll'), array(), true, false);

echo "repair_ok\n";