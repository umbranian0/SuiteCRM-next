<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'modules/Administration/QuickRepairAndRebuild.php';

$repair = new RepairAndClear();
$repair->repairAndClearAll(array('clearAll'), array(), true, false);

echo "repair_ok\n";

