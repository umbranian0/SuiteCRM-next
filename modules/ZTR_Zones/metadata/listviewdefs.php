<?php
$listViewDefs['ZTR_Zones'] = array(
    'NAME' => array(
        'width' => '20%',
        'label' => 'LBL_LIST_NAME',
        'link' => true,
        'default' => true,
    ),
    'CODE' => array(
        'type' => 'varchar',
        'label' => 'LBL_CODE',
        'width' => '10%',
        'default' => true,
    ),
    'ZONE_TYPE' => array(
        'type' => 'enum',
        'label' => 'LBL_ZONE_TYPE',
        'width' => '12%',
        'default' => true,
    ),
    'PARENT_ZONE_NAME' => array(
        'type' => 'relate',
        'label' => 'LBL_PARENT_ZONE',
        'id' => 'PARENT_ZONE_ID',
        'width' => '15%',
        'default' => true,
    ),
    'REGION_CODE' => array(
        'type' => 'varchar',
        'label' => 'LBL_REGION_CODE',
        'width' => '10%',
        'default' => true,
    ),
    'TIMEZONE' => array(
        'type' => 'varchar',
        'label' => 'LBL_TIMEZONE',
        'width' => '10%',
        'default' => true,
    ),
    'ACTIVE' => array(
        'type' => 'bool',
        'label' => 'LBL_ACTIVE',
        'width' => '8%',
        'default' => true,
    ),
    'ASSIGNED_USER_NAME' => array(
        'width' => '10%',
        'label' => 'LBL_LIST_ASSIGNED_USER',
        'module' => 'Employees',
        'id' => 'ASSIGNED_USER_ID',
        'default' => false,
    ),
    'DATE_MODIFIED' => array(
        'type' => 'datetime',
        'label' => 'LBL_DATE_MODIFIED',
        'width' => '10%',
        'default' => false,
    ),
);

