<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarObjects/templates/basic/Basic.php';

class ZTR_Zone extends Basic
{
    public $new_schema = true;
    public $module_dir = 'ZTR_Zones';
    public $object_name = 'ZTR_Zone';
    public $table_name = 'ztr_zones';
    public $importable = true;
}
