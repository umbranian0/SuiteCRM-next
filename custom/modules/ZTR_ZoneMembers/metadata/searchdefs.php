<?php
$module_name = 'ZTR_ZoneMembers';
$searchdefs[$module_name] = array(
    'layout' => array(
        'basic_search' => array(
            'name',
            'zone_name',
            'user_name',
            'active',
        ),
        'advanced_search' => array(
            'name',
            'zone_name',
            'user_name',
            'role_in_zone',
            'is_primary',
            'start_date',
            'end_date',
            'active',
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

