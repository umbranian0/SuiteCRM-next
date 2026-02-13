<?php
$module_name = 'ZTR_AssignmentRules';
$searchdefs[$module_name] = array(
    'layout' => array(
        'basic_search' => array(
            'name',
            'target_module',
            'zone_name',
            'is_active',
        ),
        'advanced_search' => array(
            'name',
            'target_module',
            'zone_name',
            'field_name',
            'operator',
            'priority',
            'is_active',
            'assign_owner_from_zone',
            'stop_processing',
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

