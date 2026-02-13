<?php
define('sugarEntry', true);
chdir('/var/www/html');
require_once 'include/entryPoint.php';
require_once 'data/BeanFactory.php';

$bean = BeanFactory::newBean('ZTR_Zones');
if (!$bean) { echo "bean false\n"; exit; }
echo "table=" . $bean->table_name . "\n";
echo "fields=" . (is_array($bean->field_defs) ? count($bean->field_defs) : -1) . "\n";
echo implode(',', array_slice(array_keys($bean->field_defs), 0, 20)) . "\n";