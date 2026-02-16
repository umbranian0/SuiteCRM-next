<?php
$module_name = 'ZTR_AssignmentRules';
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
            array('name', 'is_active'),
            array('target_module', 'zone_name'),
            array('country_code', 'postal_rule_type'),
            array('postal_code_exact', 'postal_code_prefix'),
            array('postal_code_from', 'postal_code_to'),
            array('postal_code_pattern', ''),
            array('valid_from', 'valid_to'),
            array('priority', 'stop_processing'),
            array('assign_owner_from_zone', 'apply_to_related_opportunities'),
            array('field_name', 'operator'),
            array('match_value'),
            array('conflict_detected'),
            array('conflict_message'),
            array('description'),
        ),
    ),
);
