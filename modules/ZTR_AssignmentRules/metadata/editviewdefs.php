<?php
$module_name = 'ZTR_AssignmentRules';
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
            array('name', 'is_active'),
            array('target_module', 'zone_name'),
            array('field_name', 'operator'),
            array('priority', 'stop_processing'),
            array('assign_owner_from_zone', 'apply_to_related_opportunities'),
            array('match_value'),
            array('description'),
        ),
    ),
);

