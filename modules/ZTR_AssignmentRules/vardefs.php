<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

$dictionary['ZTR_AssignmentRule'] = array(
    'table' => 'ztr_assignment_rules',
    'audited' => true,
    'inline_edit' => true,
    'duplicate_merge' => true,
    'fields' => array(
        'target_module' => array(
            'required' => true,
            'name' => 'target_module',
            'vname' => 'LBL_TARGET_MODULE',
            'type' => 'enum',
            'options' => 'ztr_rule_target_module_dom',
            'len' => 100,
            'default' => 'Leads',
            'comment' => 'Module this rule applies to',
        ),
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
        'field_name' => array(
            'required' => true,
            'name' => 'field_name',
            'vname' => 'LBL_FIELD_NAME',
            'type' => 'varchar',
            'len' => 100,
            'comment' => 'Bean field to evaluate',
        ),
        'operator' => array(
            'required' => true,
            'name' => 'operator',
            'vname' => 'LBL_OPERATOR',
            'type' => 'enum',
            'options' => 'ztr_rule_operator_dom',
            'len' => 100,
            'default' => 'equals',
        ),
        'match_value' => array(
            'required' => false,
            'name' => 'match_value',
            'vname' => 'LBL_MATCH_VALUE',
            'type' => 'text',
            'comment' => 'Comparison value used by the operator',
        ),
        'priority' => array(
            'required' => true,
            'name' => 'priority',
            'vname' => 'LBL_PRIORITY',
            'type' => 'int',
            'len' => 11,
            'default' => 100,
            'comment' => 'Lower number means higher priority',
        ),
        'is_active' => array(
            'required' => false,
            'name' => 'is_active',
            'vname' => 'LBL_IS_ACTIVE',
            'type' => 'bool',
            'default' => true,
        ),
        'stop_processing' => array(
            'required' => false,
            'name' => 'stop_processing',
            'vname' => 'LBL_STOP_PROCESSING',
            'type' => 'bool',
            'default' => true,
            'comment' => 'Stop evaluating additional rules after this rule matches',
        ),
        'assign_owner_from_zone' => array(
            'required' => false,
            'name' => 'assign_owner_from_zone',
            'vname' => 'LBL_ASSIGN_OWNER_FROM_ZONE',
            'type' => 'bool',
            'default' => false,
            'comment' => 'Copy zone owner to record assigned user when matched',
        ),
        'apply_to_related_opportunities' => array(
            'required' => false,
            'name' => 'apply_to_related_opportunities',
            'vname' => 'LBL_APPLY_TO_RELATED_OPPORTUNITIES',
            'type' => 'bool',
            'default' => false,
            'comment' => 'For account rules, propagate resulting zone assignment to related opportunities',
        ),
    ),
    'indices' => array(
        array(
            'name' => 'idx_ztr_assignment_rules_target_active',
            'type' => 'index',
            'fields' => array('target_module', 'is_active'),
        ),
        array(
            'name' => 'idx_ztr_assignment_rules_priority',
            'type' => 'index',
            'fields' => array('priority'),
        ),
    ),
);

if (!class_exists('VardefManager')) {
    require_once 'include/SugarObjects/VardefManager.php';
}
VardefManager::createVardef('ZTR_AssignmentRules', 'ZTR_AssignmentRule', array('basic', 'assignable', 'security_groups'));
