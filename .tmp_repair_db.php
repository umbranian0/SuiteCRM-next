<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'modules/Users/User.php';

global $current_user;
$current_user = new User();
$current_user->getSystemUser();
$current_user->is_admin = '1';

$_REQUEST['execute'] = true;
$_REQUEST['repair_silent'] = 1;

require 'modules/Administration/repairDatabase.php';

echo "repair_db_done\n";