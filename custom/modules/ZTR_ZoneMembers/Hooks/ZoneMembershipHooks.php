<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'custom/modules/ZTR_AssignmentRules/Services/TerritorySecurityService.php';

class ZTR_ZoneMembershipHooks
{
    /**
     * @var ZTR_TerritorySecurityService
     */
    protected $securityService;

    public function __construct()
    {
        $this->securityService = ZTR_TerritorySecurityService::getInstance();
    }

    /**
     * Keep zone visibility memberships synchronized through SecurityGroups.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function afterSave($bean, $event, $arguments)
    {
        $oldZoneId = isset($bean->fetched_row['zone_id']) ? (string)$bean->fetched_row['zone_id'] : '';
        $oldUserId = isset($bean->fetched_row['user_id']) ? (string)$bean->fetched_row['user_id'] : '';
        $newZoneId = !empty($bean->zone_id) ? (string)$bean->zone_id : '';
        $newUserId = !empty($bean->user_id) ? (string)$bean->user_id : '';

        if (($oldZoneId !== '' && $oldUserId !== '') && ($oldZoneId !== $newZoneId || $oldUserId !== $newUserId)) {
            $oldGroupId = $this->securityService->getZoneSecurityGroupId($oldZoneId, false);
            if ($oldGroupId !== '') {
                $this->securityService->syncUserMembership($oldGroupId, $oldUserId, false);
            }
        }

        if (empty($bean->zone_id) || empty($bean->user_id)) {
            return;
        }

        $groupId = $this->securityService->getZoneSecurityGroupId($bean->zone_id, true);
        if ($groupId === '') {
            return;
        }

        $active = !empty($bean->active)
            && $this->securityService->isWithinValidity(
                isset($bean->start_date) ? $bean->start_date : '',
                isset($bean->end_date) ? $bean->end_date : ''
            );

        $this->securityService->syncUserMembership($groupId, $bean->user_id, $active);
    }

    /**
     * Remove user membership from zone security group when relation is deleted.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function afterDelete($bean, $event, $arguments)
    {
        if (empty($bean->zone_id) || empty($bean->user_id)) {
            return;
        }

        $groupId = $this->securityService->getZoneSecurityGroupId($bean->zone_id, false);
        if ($groupId === '') {
            return;
        }

        $this->securityService->syncUserMembership($groupId, $bean->user_id, false);
    }
}
