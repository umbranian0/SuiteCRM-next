<?php
$listViewDefs['ZTR_ZoneMembers'] = array(
    'NAME' => array(
        'width' => '20%',
        'label' => 'LBL_LIST_NAME',
        'link' => true,
        'default' => true,
    ),
    'ZONE_NAME' => array(
        'type' => 'relate',
        'label' => 'LBL_ZONE',
        'id' => 'ZONE_ID',
        'width' => '20%',
        'default' => true,
    ),
    'USER_NAME' => array(
        'type' => 'relate',
        'label' => 'LBL_USER',
        'id' => 'USER_ID',
        'width' => '15%',
        'default' => true,
    ),
    'ROLE_IN_ZONE' => array(
        'type' => 'enum',
        'label' => 'LBL_ROLE_IN_ZONE',
        'width' => '12%',
        'default' => true,
    ),
    'WORK_START_TIME' => array(
        'type' => 'varchar',
        'label' => 'LBL_WORK_START_TIME',
        'width' => '8%',
        'default' => true,
    ),
    'WORK_END_TIME' => array(
        'type' => 'varchar',
        'label' => 'LBL_WORK_END_TIME',
        'width' => '8%',
        'default' => true,
    ),
    'ACTIVE' => array(
        'type' => 'bool',
        'label' => 'LBL_ACTIVE',
        'width' => '8%',
        'default' => true,
    ),
    'START_DATE' => array(
        'type' => 'date',
        'label' => 'LBL_VALID_FROM',
        'width' => '8%',
        'default' => false,
    ),
    'END_DATE' => array(
        'type' => 'date',
        'label' => 'LBL_VALID_TO',
        'width' => '8%',
        'default' => false,
    ),
);
