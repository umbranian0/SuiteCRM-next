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
        'width' => '12%',
        'default' => true,
    ),
    'COUNTRY_CODE' => array(
        'type' => 'varchar',
        'label' => 'LBL_COUNTRY_CODE',
        'width' => '8%',
        'default' => true,
    ),
    'POSTAL_RULE_TYPE' => array(
        'type' => 'enum',
        'label' => 'LBL_POSTAL_RULE_TYPE',
        'width' => '10%',
        'default' => true,
    ),
    'POSTAL_CODE_PREFIX' => array(
        'type' => 'varchar',
        'label' => 'LBL_POSTAL_CODE_PREFIX',
        'width' => '8%',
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
        'width' => '6%',
        'default' => false,
    ),
    'CONFLICT_DETECTED' => array(
        'type' => 'bool',
        'label' => 'LBL_CONFLICT_DETECTED',
        'width' => '6%',
        'default' => false,
    ),
    'DATE_MODIFIED' => array(
        'type' => 'datetime',
        'label' => 'LBL_DATE_MODIFIED',
        'width' => '10%',
        'default' => false,
    ),
);
