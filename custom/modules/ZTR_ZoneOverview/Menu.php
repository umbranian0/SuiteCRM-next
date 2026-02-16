<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

global $mod_strings, $current_user;
$module_menu = array();

if (ACLController::checkAccess('ZTR_ZoneOverview', 'list', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneOverview&action=dashboard',
        $mod_strings['LNK_DASHBOARD'],
        'List',
    );
}

if (ACLController::checkAccess('ZTR_ZoneOverview', 'list', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneOverview&action=index',
        $mod_strings['LNK_LIST'],
        'List',
    );
}

if (ACLController::checkAccess('ZTR_ZoneOverview', 'list', true) && is_admin($current_user)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneOverview&action=bulkreassign',
        $mod_strings['LNK_BULK_REASSIGN'],
        'MassUpdate',
    );
}
