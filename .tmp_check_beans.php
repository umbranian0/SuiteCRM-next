<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';

global $beanFiles, $beanList;
echo isset($beanFiles['ZTR_Zone']) ? $beanFiles['ZTR_Zone'] : 'beanfile_missing';
echo "\n";
echo isset($beanList['ZTR_Zones']) ? $beanList['ZTR_Zones'] : 'beanlist_missing';
echo "\n";