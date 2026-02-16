<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'custom/modules/ZTR_AssignmentRules/RuleEngine.php';

class ZTR_TargetModuleHooks
{
    /**
     * before_save hook for Leads, Accounts, Opportunities.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function beforeSave($bean, $event, $arguments)
    {
        ZTR_RuleEngine::getInstance()->applyForBean($bean, $bean->module_dir);
    }

    /**
     * after_save hook for Accounts.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function afterSaveAccounts($bean, $event, $arguments)
    {
        ZTR_RuleEngine::getInstance()->handleAccountAfterSave($bean);
    }

    /**
     * after_save hook for Leads, Accounts, Opportunities.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function afterSave($bean, $event, $arguments)
    {
        ZTR_RuleEngine::getInstance()->handleAfterSave($bean);
    }
}
