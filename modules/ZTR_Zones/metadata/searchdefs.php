<?php
$module_name = 'ZTR_Zones';
$searchdefs[$module_name] = array(
    'layout' => array(
        'basic_search' => array(
            'name',
            'code',
            'zone_type',
            array(
                'name' => 'current_user_only',
                'label' => 'LBL_CURRENT_USER_FILTER',
                'type' => 'bool',
            ),
        ),
        'advanced_search' => array(
            'name',
            'code',
            'zone_type',
            'region_code',
            'parent_zone_name',
            'timezone',
            'locale',
            'active',
            'assigned_user_name',
        ),
    ),
    'templateMeta' => array(
        'maxColumns' => '3',
        'widths' => array('label' => '10', 'field' => '30'),
    ),
);

