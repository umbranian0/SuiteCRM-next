<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarObjects/templates/basic/Basic.php';

class ZTR_ZoneMember extends Basic
{
    public $new_schema = true;
    public $module_dir = 'ZTR_ZoneMembers';
    public $object_name = 'ZTR_ZoneMember';
    public $table_name = 'ztr_zone_members';
    public $importable = true;
}
