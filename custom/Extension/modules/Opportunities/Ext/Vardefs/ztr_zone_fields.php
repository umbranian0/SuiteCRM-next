<?php
$dictionary['Opportunity']['fields']['ztr_zone_id'] = array(
    'name' => 'ztr_zone_id',
    'vname' => 'LBL_ZTR_ZONE_ID',
    'type' => 'id',
    'reportable' => false,
    'comment' => 'Assigned zone from attribution rules',
);

$dictionary['Opportunity']['fields']['ztr_zone_name'] = array(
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

$dictionary['Opportunity']['indices'][] = array(
    'name' => 'idx_opportunities_ztr_zone_id',
    'type' => 'index',
    'fields' => array('ztr_zone_id'),
);

