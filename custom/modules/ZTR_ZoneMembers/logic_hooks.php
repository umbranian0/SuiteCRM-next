<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$hook_version = 1;
$hook_array = array();

$hook_array['after_save'][] = array(
    10,
    'Sync zone membership with security group visibility',
    'custom/modules/ZTR_ZoneMembers/Hooks/ZoneMembershipHooks.php',
    'ZTR_ZoneMembershipHooks',
    'afterSave',
);

$hook_array['after_delete'][] = array(
    11,
    'Remove user membership from zone security group',
    'custom/modules/ZTR_ZoneMembers/Hooks/ZoneMembershipHooks.php',
    'ZTR_ZoneMembershipHooks',
    'afterDelete',
);

