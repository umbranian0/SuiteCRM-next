<?php
$module_name = 'ZTR_Zones';
$viewdefs[$module_name]['EditView'] = array(
    'templateMeta' => array(
        'maxColumns' => '2',
        'widths' => array(
            array('label' => '10', 'field' => '30'),
            array('label' => '10', 'field' => '30'),
        ),
        'useTabs' => false,
        'tabDefs' => array(
            'DEFAULT' => array(
                'newTab' => false,
                'panelDefault' => 'expanded',
            ),
        ),
    ),
    'panels' => array(
        'default' => array(
            array('name', 'code'),
            array('zone_type', 'active'),
            array('parent_zone_name', 'region_code'),
            array('timezone', 'locale'),
            array('max_resources', 'assigned_user_name'),
            array('description'),
        ),
    ),
);

