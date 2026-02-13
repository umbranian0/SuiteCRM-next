<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$dictionary['ZTR_Zone'] = array(
    'table' => 'ztr_zones',
    'audited' => true,
    'inline_edit' => true,
    'duplicate_merge' => true,
    'fields' => array(
        'code' => array(
            'required' => true,
            'name' => 'code',
            'vname' => 'LBL_CODE',
            'type' => 'varchar',
            'len' => 50,
            'comment' => 'Business key for zone mapping and integrations',
            'merge_filter' => 'selected',
            'unified_search' => true,
        ),
        'zone_type' => array(
            'required' => true,
            'name' => 'zone_type',
            'vname' => 'LBL_ZONE_TYPE',
            'type' => 'enum',
            'options' => 'ztr_zone_type_dom',
            'len' => 100,
            'default' => 'sales',
            'comment' => 'Sales/service territory classification',
        ),
        'parent_zone_id' => array(
            'required' => false,
            'name' => 'parent_zone_id',
            'vname' => 'LBL_PARENT_ZONE_ID',
            'type' => 'id',
            'reportable' => false,
            'comment' => 'Parent zone for hierarchy modeling',
        ),
        'parent_zone_name' => array(
            'required' => false,
            'source' => 'non-db',
            'name' => 'parent_zone_name',
            'vname' => 'LBL_PARENT_ZONE',
            'type' => 'relate',
            'module' => 'ZTR_Zones',
            'table' => 'ztr_zones',
            'id_name' => 'parent_zone_id',
            'rname' => 'name',
            'save' => true,
        ),
        'region_code' => array(
            'required' => false,
            'name' => 'region_code',
            'vname' => 'LBL_REGION_CODE',
            'type' => 'varchar',
            'len' => 20,
            'comment' => 'Normalized regional code (ex: US-EAST-NY)',
        ),
        'timezone' => array(
            'required' => false,
            'name' => 'timezone',
            'vname' => 'LBL_TIMEZONE',
            'type' => 'varchar',
            'len' => 64,
            'comment' => 'IANA timezone used for local dispatch and reporting context',
        ),
        'locale' => array(
            'required' => false,
            'name' => 'locale',
            'vname' => 'LBL_LOCALE',
            'type' => 'varchar',
            'len' => 32,
            'comment' => 'Locale used for regional formatting preferences',
        ),
        'max_resources' => array(
            'required' => false,
            'name' => 'max_resources',
            'vname' => 'LBL_MAX_RESOURCES',
            'type' => 'int',
            'len' => 11,
            'default' => 50,
            'comment' => 'Recommended resource cap for service territories',
        ),
        'active' => array(
            'required' => false,
            'name' => 'active',
            'vname' => 'LBL_ACTIVE',
            'type' => 'bool',
            'default' => true,
        ),
    ),
    'indices' => array(
        array(
            'name' => 'idx_ztr_zones_code',
            'type' => 'index',
            'fields' => array('code'),
        ),
        array(
            'name' => 'idx_ztr_zones_parent',
            'type' => 'index',
            'fields' => array('parent_zone_id'),
        ),
        array(
            'name' => 'idx_ztr_zones_active',
            'type' => 'index',
            'fields' => array('active'),
        ),
    ),
);

if (!class_exists('VardefManager')) {
    require_once 'include/SugarObjects/VardefManager.php';
}
VardefManager::createVardef('ZTR_Zones', 'ZTR_Zone', array('basic', 'assignable', 'security_groups'));
