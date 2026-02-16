<?php
$module_name = 'ZTR_Zones';
$searchdefs[$module_name] = array(
    'layout' => array(
        'basic_search' => array(
            'name',
            'code',
            'zone_type',
            'market_name',
            'area_name',
            'country_code',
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
            'market_name',
            'area_name',
            'country_code',
            'region_code',
            'parent_zone_name',
            'timezone',
            'locale',
            'active',
            'valid_from',
            'valid_to',
            'security_group_name',
            'assigned_user_name',
        ),
    ),
    'templateMeta' => array(
        'maxColumns' => '3',
        'widths' => array('label' => '10', 'field' => '30'),
    ),
);
