<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

global $mod_strings;
$module_menu = array();

if (ACLController::checkAccess('ZTR_ZoneMembers', 'edit', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneMembers&action=EditView&return_module=ZTR_ZoneMembers&return_action=DetailView',
        $mod_strings['LNK_NEW_RECORD'],
        'Create',
    );
}

if (ACLController::checkAccess('ZTR_ZoneMembers', 'list', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneMembers&action=index&return_module=ZTR_ZoneMembers&return_action=DetailView',
        $mod_strings['LNK_LIST'],
        'List',
    );
}

if (ACLController::checkAccess('ZTR_ZoneOverview', 'list', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneOverview&action=dashboard',
        'Territory Dashboard',
        'List',
    );
}
