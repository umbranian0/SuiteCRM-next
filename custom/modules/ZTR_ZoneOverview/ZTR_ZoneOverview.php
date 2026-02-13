<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarObjects/templates/basic/Basic.php';

class ZTR_ZoneOverview extends Basic
{
    public $new_schema = true;
    public $module_dir = 'ZTR_ZoneOverview';
    public $object_name = 'ZTR_ZoneOverview';
    public $table_name = 'ztr_zones';
    public $importable = false;
}

