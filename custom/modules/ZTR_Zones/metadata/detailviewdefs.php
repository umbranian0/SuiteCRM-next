<?php
$module_name = 'ZTR_Zones';
$viewdefs[$module_name]['DetailView'] = array(
    'templateMeta' => array(
        'maxColumns' => '2',
        'widths' => array(
            array('label' => '10', 'field' => '30'),
            array('label' => '10', 'field' => '30'),
        ),
        'form' => array(
            'buttons' => array('EDIT', 'DUPLICATE', 'DELETE'),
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
            array('market_name', 'area_name'),
            array('country_code', 'region_code'),
            array('parent_zone_name', ''),
            array('timezone', 'locale'),
            array('valid_from', 'valid_to'),
            array('max_resources', 'assigned_user_name'),
            array('security_group_name'),
            array('description'),
        ),
    ),
);
