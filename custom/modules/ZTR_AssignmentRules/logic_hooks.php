<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$hook_version = 1;
$hook_array = array();

$hook_array['before_save'][] = array(
    5,
    'Validate overlap before activating assignment rule',
    'custom/modules/ZTR_AssignmentRules/Hooks/AssignmentRuleHooks.php',
    'ZTR_AssignmentRuleHooks',
    'beforeSave',
);

