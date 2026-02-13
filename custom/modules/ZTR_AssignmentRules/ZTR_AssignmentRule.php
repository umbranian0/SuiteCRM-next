<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/SugarObjects/templates/basic/Basic.php';

class ZTR_AssignmentRule extends Basic
{
    public $new_schema = true;
    public $module_dir = 'ZTR_AssignmentRules';
    public $object_name = 'ZTR_AssignmentRule';
    public $table_name = 'ztr_assignment_rules';
    public $importable = true;
}
