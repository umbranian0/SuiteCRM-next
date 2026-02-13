<?php
$module_name = 'ZTR_ZoneMembers';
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
            array('name', 'active'),
            array('zone_name', 'user_name'),
            array('role_in_zone', 'is_primary'),
            array('work_start_time', 'work_end_time'),
            array('start_date', 'end_date'),
            array('assigned_user_name'),
            array('description'),
        ),
    ),
);

