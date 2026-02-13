<?php
$hook_array['before_save'][] = array(
    95,
    'Apply zone attribution rule',
    'custom/modules/ZTR_AssignmentRules/Hooks/TargetModuleHooks.php',
    'ZTR_TargetModuleHooks',
    'beforeSave',
);

$hook_array['after_save'][] = array(
    96,
    'Propagate zone assignment to opportunities',
    'custom/modules/ZTR_AssignmentRules/Hooks/TargetModuleHooks.php',
    'ZTR_TargetModuleHooks',
    'afterSaveAccounts',
);

