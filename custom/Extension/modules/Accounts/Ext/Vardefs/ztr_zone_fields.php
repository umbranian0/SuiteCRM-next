<?php
$dictionary['Account']['fields']['ztr_zone_id'] = array(
    'name' => 'ztr_zone_id',
    'vname' => 'LBL_ZTR_ZONE_ID',
    'type' => 'id',
    'reportable' => false,
    'comment' => 'Assigned zone from attribution rules',
);

$dictionary['Account']['fields']['ztr_zone_name'] = array(
    'name' => 'ztr_zone_name',
    'vname' => 'LBL_ZTR_ZONE',
    'type' => 'relate',
    'source' => 'non-db',
    'id_name' => 'ztr_zone_id',
    'module' => 'ZTR_Zones',
    'table' => 'ztr_zones',
    'rname' => 'name',
    'save' => true,
);

$dictionary['Account']['fields']['ztr_territory_market'] = array(
    'name' => 'ztr_territory_market',
    'vname' => 'LBL_ZTR_TERRITORY_MARKET',
    'type' => 'varchar',
    'len' => 100,
    'comment' => 'Resolved territory market',
);

$dictionary['Account']['fields']['ztr_territory_area'] = array(
    'name' => 'ztr_territory_area',
    'vname' => 'LBL_ZTR_TERRITORY_AREA',
    'type' => 'varchar',
    'len' => 100,
    'comment' => 'Resolved territory area',
);

$dictionary['Account']['fields']['ztr_assignment_method'] = array(
    'name' => 'ztr_assignment_method',
    'vname' => 'LBL_ZTR_ASSIGNMENT_METHOD',
    'type' => 'enum',
    'options' => 'ztr_assignment_method_dom',
    'len' => 50,
    'default' => 'AUTO_RULE',
);

$dictionary['Account']['fields']['ztr_assignment_status'] = array(
    'name' => 'ztr_assignment_status',
    'vname' => 'LBL_ZTR_ASSIGNMENT_STATUS',
    'type' => 'enum',
    'options' => 'ztr_assignment_status_dom',
    'len' => 50,
    'default' => 'NO_MATCH',
);

$dictionary['Account']['fields']['ztr_assignment_timestamp'] = array(
    'name' => 'ztr_assignment_timestamp',
    'vname' => 'LBL_ZTR_ASSIGNMENT_TIMESTAMP',
    'type' => 'datetime',
);

$dictionary['Account']['fields']['ztr_assignment_source'] = array(
    'name' => 'ztr_assignment_source',
    'vname' => 'LBL_ZTR_ASSIGNMENT_SOURCE',
    'type' => 'varchar',
    'len' => 120,
);

$dictionary['Account']['fields']['ztr_assignment_message'] = array(
    'name' => 'ztr_assignment_message',
    'vname' => 'LBL_ZTR_ASSIGNMENT_MESSAGE',
    'type' => 'varchar',
    'len' => 255,
);

$dictionary['Account']['fields']['ztr_manual_override_until'] = array(
    'name' => 'ztr_manual_override_until',
    'vname' => 'LBL_ZTR_MANUAL_OVERRIDE_UNTIL',
    'type' => 'date',
);

$dictionary['Account']['indices'][] = array(
    'name' => 'idx_accounts_ztr_zone_id',
    'type' => 'index',
    'fields' => array('ztr_zone_id'),
);

$dictionary['Account']['indices'][] = array(
    'name' => 'idx_accounts_ztr_assignment_status',
    'type' => 'index',
    'fields' => array('ztr_assignment_status'),
);
