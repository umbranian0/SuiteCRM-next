<?php
$module_name = 'ZTR_AssignmentRules';
$searchdefs[$module_name] = array(
    'layout' => array(
        'basic_search' => array(
            'name',
            'target_module',
            'zone_name',
            'country_code',
            'is_active',
        ),
        'advanced_search' => array(
            'name',
            'target_module',
            'zone_name',
            'country_code',
            'postal_rule_type',
            'postal_code_exact',
            'postal_code_prefix',
            'postal_code_from',
            'postal_code_to',
            'postal_code_pattern',
            'valid_from',
            'valid_to',
            'field_name',
            'operator',
            'priority',
            'is_active',
            'assign_owner_from_zone',
            'stop_processing',
            'conflict_detected',
            array(
                'name' => 'current_user_only',
                'label' => 'LBL_CURRENT_USER_FILTER',
                'type' => 'bool',
            ),
        ),
    ),
    'templateMeta' => array(
        'maxColumns' => '3',
        'widths' => array('label' => '10', 'field' => '30'),
    ),
);
