<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$dictionary['ZTR_ZoneOverview'] = array(
    'table' => 'ztr_zones',
    'audited' => false,
    'inline_edit' => false,
    'duplicate_merge' => false,
    'fields' => array(
        'code' => array(
            'name' => 'code',
            'vname' => 'LBL_CODE',
            'type' => 'varchar',
            'len' => 50,
        ),
        'zone_type' => array(
            'name' => 'zone_type',
            'vname' => 'LBL_ZONE_TYPE',
            'type' => 'enum',
            'options' => 'ztr_zone_type_dom',
            'len' => 100,
        ),
        'market_name' => array(
            'name' => 'market_name',
            'vname' => 'LBL_MARKET_NAME',
            'type' => 'varchar',
            'len' => 100,
        ),
        'area_name' => array(
            'name' => 'area_name',
            'vname' => 'LBL_AREA_NAME',
            'type' => 'varchar',
            'len' => 100,
        ),
        'country_code' => array(
            'name' => 'country_code',
            'vname' => 'LBL_COUNTRY_CODE',
            'type' => 'varchar',
            'len' => 10,
        ),
        'parent_zone_id' => array(
            'name' => 'parent_zone_id',
            'vname' => 'LBL_PARENT_ZONE_ID',
            'type' => 'id',
            'reportable' => false,
        ),
        'parent_zone_name' => array(
            'name' => 'parent_zone_name',
            'vname' => 'LBL_PARENT_ZONE',
            'source' => 'non-db',
            'type' => 'relate',
            'module' => 'ZTR_Zones',
            'table' => 'ztr_zones',
            'id_name' => 'parent_zone_id',
            'rname' => 'name',
            'save' => true,
        ),
        'region_code' => array(
            'name' => 'region_code',
            'vname' => 'LBL_REGION_CODE',
            'type' => 'varchar',
            'len' => 20,
        ),
        'timezone' => array(
            'name' => 'timezone',
            'vname' => 'LBL_TIMEZONE',
            'type' => 'varchar',
            'len' => 64,
        ),
        'locale' => array(
            'name' => 'locale',
            'vname' => 'LBL_LOCALE',
            'type' => 'varchar',
            'len' => 32,
        ),
        'active' => array(
            'name' => 'active',
            'vname' => 'LBL_ACTIVE',
            'type' => 'bool',
            'default' => true,
        ),
        'rules_count' => array(
            'name' => 'rules_count',
            'vname' => 'LBL_RULES_COUNT',
            'type' => 'int',
            'source' => 'non-db',
        ),
        'members_count' => array(
            'name' => 'members_count',
            'vname' => 'LBL_MEMBERS_COUNT',
            'type' => 'int',
            'source' => 'non-db',
        ),
        'leads_count' => array(
            'name' => 'leads_count',
            'vname' => 'LBL_LEADS_COUNT',
            'type' => 'int',
            'source' => 'non-db',
        ),
        'accounts_count' => array(
            'name' => 'accounts_count',
            'vname' => 'LBL_ACCOUNTS_COUNT',
            'type' => 'int',
            'source' => 'non-db',
        ),
        'opportunities_count' => array(
            'name' => 'opportunities_count',
            'vname' => 'LBL_OPPORTUNITIES_COUNT',
            'type' => 'int',
            'source' => 'non-db',
        ),
    ),
);

if (!class_exists('VardefManager')) {
    require_once 'include/SugarObjects/VardefManager.php';
}
VardefManager::createVardef('ZTR_ZoneOverview', 'ZTR_ZoneOverview', array('basic', 'assignable'));
