<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

global $mod_strings;
$module_menu = array();

if (ACLController::checkAccess('ZTR_ZoneOverview', 'list', true)) {
    $module_menu[] = array(
        'index.php?module=ZTR_ZoneOverview&action=index',
        $mod_strings['LNK_LIST'],
        'List',
    );
}

