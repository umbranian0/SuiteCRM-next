<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$dictionary['ZTR_ZoneMember'] = array(
    'table' => 'ztr_zone_members',
    'audited' => true,
    'inline_edit' => true,
    'duplicate_merge' => true,
    'fields' => array(
        'zone_id' => array(
            'required' => true,
            'name' => 'zone_id',
            'vname' => 'LBL_ZONE_ID',
            'type' => 'id',
            'reportable' => false,
        ),
        'zone_name' => array(
            'required' => false,
            'source' => 'non-db',
            'name' => 'zone_name',
            'vname' => 'LBL_ZONE',
            'type' => 'relate',
            'module' => 'ZTR_Zones',
            'table' => 'ztr_zones',
            'id_name' => 'zone_id',
            'rname' => 'name',
            'save' => true,
        ),
        'user_id' => array(
            'required' => true,
            'name' => 'user_id',
            'vname' => 'LBL_USER_ID',
            'type' => 'id',
            'reportable' => false,
        ),
        'user_name' => array(
            'required' => false,
            'source' => 'non-db',
            'name' => 'user_name',
            'vname' => 'LBL_USER',
            'type' => 'relate',
            'module' => 'Users',
            'table' => 'users',
            'id_name' => 'user_id',
            'rname' => 'user_name',
            'save' => true,
        ),
        'role_in_zone' => array(
            'required' => false,
            'name' => 'role_in_zone',
            'vname' => 'LBL_ROLE_IN_ZONE',
            'type' => 'enum',
            'options' => 'ztr_zone_member_role_dom',
            'len' => 100,
            'default' => 'viewer',
        ),
        'work_start_time' => array(
            'required' => false,
            'name' => 'work_start_time',
            'vname' => 'LBL_WORK_START_TIME',
            'type' => 'varchar',
            'len' => 8,
            'comment' => 'Daily shift start time in HH:MM',
        ),
        'work_end_time' => array(
            'required' => false,
            'name' => 'work_end_time',
            'vname' => 'LBL_WORK_END_TIME',
            'type' => 'varchar',
            'len' => 8,
            'comment' => 'Daily shift end time in HH:MM',
        ),
        'start_date' => array(
            'required' => false,
            'name' => 'start_date',
            'vname' => 'LBL_VALID_FROM',
            'type' => 'date',
            'comment' => 'Membership validity start date',
        ),
        'end_date' => array(
            'required' => false,
            'name' => 'end_date',
            'vname' => 'LBL_VALID_TO',
            'type' => 'date',
            'comment' => 'Membership validity end date',
        ),
        'is_primary' => array(
            'required' => false,
            'name' => 'is_primary',
            'vname' => 'LBL_IS_PRIMARY',
            'type' => 'bool',
            'default' => false,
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
            'name' => 'idx_ztr_zone_members_zone_user',
            'type' => 'index',
            'fields' => array('zone_id', 'user_id'),
        ),
        array(
            'name' => 'idx_ztr_zone_members_active',
            'type' => 'index',
            'fields' => array('active'),
        ),
        array(
            'name' => 'idx_ztr_zone_members_validity',
            'type' => 'index',
            'fields' => array('start_date', 'end_date'),
        ),
    ),
);

if (!class_exists('VardefManager')) {
    require_once 'include/SugarObjects/VardefManager.php';
}
VardefManager::createVardef('ZTR_ZoneMembers', 'ZTR_ZoneMember', array('basic', 'assignable', 'security_groups'));
