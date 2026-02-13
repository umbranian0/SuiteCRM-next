<?php
$listViewDefs['ZTR_AssignmentRules'] = array(
    'NAME' => array(
        'width' => '20%',
        'label' => 'LBL_LIST_NAME',
        'link' => true,
        'default' => true,
    ),
    'TARGET_MODULE' => array(
        'type' => 'enum',
        'label' => 'LBL_TARGET_MODULE',
        'width' => '10%',
        'default' => true,
    ),
    'ZONE_NAME' => array(
        'type' => 'relate',
        'label' => 'LBL_ZONE',
        'id' => 'ZONE_ID',
        'width' => '15%',
        'default' => true,
    ),
    'FIELD_NAME' => array(
        'type' => 'varchar',
        'label' => 'LBL_FIELD_NAME',
        'width' => '12%',
        'default' => true,
    ),
    'OPERATOR' => array(
        'type' => 'enum',
        'label' => 'LBL_OPERATOR',
        'width' => '10%',
        'default' => true,
    ),
    'PRIORITY' => array(
        'type' => 'int',
        'label' => 'LBL_PRIORITY',
        'width' => '8%',
        'default' => true,
    ),
    'IS_ACTIVE' => array(
        'type' => 'bool',
        'label' => 'LBL_IS_ACTIVE',
        'width' => '8%',
        'default' => true,
    ),
    'STOP_PROCESSING' => array(
        'type' => 'bool',
        'label' => 'LBL_STOP_PROCESSING',
        'width' => '8%',
        'default' => false,
    ),
    'DATE_MODIFIED' => array(
        'type' => 'datetime',
        'label' => 'LBL_DATE_MODIFIED',
        'width' => '10%',
        'default' => false,
    ),
);

