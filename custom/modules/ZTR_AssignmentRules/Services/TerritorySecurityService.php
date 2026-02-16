<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'data/BeanFactory.php';
require_once 'include/database/DBManagerFactory.php';
require_once 'modules/SecurityGroups/SecurityGroup.php';

class ZTR_TerritorySecurityService
{
    /**
     * @var ZTR_TerritorySecurityService
     */
    protected static $instance;

    /**
     * @var DBManager
     */
    protected $db;

    /**
     * @var array<string, bool>
     */
    protected $tableExistsCache = array();

    /**
     * @var array<string, bool>
     */
    protected $groupExistsCache = array();

    /**
     * @return ZTR_TerritorySecurityService
     */
    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    protected function __construct()
    {
        $this->db = DBManagerFactory::getInstance();
    }

    /**
     * @param string $zoneId
     * @param bool $createIfMissing
     * @return string
     */
    public function getZoneSecurityGroupId($zoneId, $createIfMissing = true)
    {
        $zoneId = trim((string)$zoneId);
        if ($zoneId === '' || !$this->canUseSecurityGroups()) {
            return '';
        }

        $zone = $this->fetchZone($zoneId);
        if (empty($zone)) {
            return '';
        }

        $securityGroupId = !empty($zone['security_group_id']) ? (string)$zone['security_group_id'] : '';
        if ($securityGroupId !== '' && $this->securityGroupExists($securityGroupId)) {
            return $securityGroupId;
        }

        if (!$createIfMissing) {
            return '';
        }

        $zoneName = isset($zone['name']) ? (string)$zone['name'] : '';
        $securityGroupId = $this->createSecurityGroupForZone($zoneName, $zoneId);
        if ($securityGroupId === '') {
            return '';
        }

        $zoneIdQuoted = $this->db->quoted($zoneId);
        $groupIdQuoted = $this->db->quoted($securityGroupId);
        $sql = "UPDATE ztr_zones
                SET security_group_id = {$groupIdQuoted}
                WHERE deleted = 0
                  AND id = {$zoneIdQuoted}";
        $this->db->query($sql);

        return $securityGroupId;
    }

    /**
     * @param string $module
     * @param string $recordId
     * @param string $securityGroupId
     * @return void
     */
    public function addGroupToRecord($module, $recordId, $securityGroupId)
    {
        $module = trim((string)$module);
        $recordId = trim((string)$recordId);
        $securityGroupId = trim((string)$securityGroupId);

        if ($module === '' || $recordId === '' || $securityGroupId === '' || !$this->canUseSecurityGroups()) {
            return;
        }

        if ($this->recordHasGroup($module, $recordId, $securityGroupId)) {
            return;
        }

        $group = BeanFactory::newBean('SecurityGroups');
        if ($group && method_exists($group, 'addGroupToRecord')) {
            $group->addGroupToRecord($module, $recordId, $securityGroupId);
        }
    }

    /**
     * @param string $module
     * @param string $recordId
     * @param string $securityGroupId
     * @return void
     */
    public function removeGroupFromRecord($module, $recordId, $securityGroupId)
    {
        $module = trim((string)$module);
        $recordId = trim((string)$recordId);
        $securityGroupId = trim((string)$securityGroupId);

        if ($module === '' || $recordId === '' || $securityGroupId === '' || !$this->canUseSecurityGroups()) {
            return;
        }

        SecurityGroup::removeGroupFromRecord($module, $recordId, $securityGroupId);
    }

    /**
     * @param string $module
     * @param string $recordId
     * @param string $excludeSecurityGroupId
     * @return void
     */
    public function clearZoneGroupsFromRecord($module, $recordId, $excludeSecurityGroupId = '')
    {
        if (!$this->canUseSecurityGroups() || !$this->tableExists('ztr_zones')) {
            return;
        }

        $module = trim((string)$module);
        $recordId = trim((string)$recordId);
        if ($module === '' || $recordId === '') {
            return;
        }

        $recordIdQuoted = $this->db->quoted($recordId);
        $moduleQuoted = $this->db->quoted($module);
        $sql = "SELECT security_group_id
                FROM ztr_zones
                WHERE deleted = 0
                  AND security_group_id IS NOT NULL
                  AND security_group_id <> ''";
        if ($excludeSecurityGroupId !== '') {
            $excludeQuoted = $this->db->quoted($excludeSecurityGroupId);
            $sql .= " AND security_group_id <> {$excludeQuoted}";
        }

        $result = $this->db->query($sql);
        $groupIds = array();
        while ($row = $this->db->fetchByAssoc($result)) {
            if (!empty($row['security_group_id'])) {
                $groupIds[] = (string)$row['security_group_id'];
            }
        }

        if (empty($groupIds)) {
            return;
        }

        $quotedIds = array();
        foreach ($groupIds as $groupId) {
            $quotedIds[] = $this->db->quoted($groupId);
        }

        $inList = implode(', ', $quotedIds);
        $updateSql = "UPDATE securitygroups_records
                      SET deleted = 1,
                          date_modified = " . $this->db->convert('', 'today') . "
                      WHERE deleted = 0
                        AND module = {$moduleQuoted}
                        AND record_id = {$recordIdQuoted}
                        AND securitygroup_id IN ({$inList})";
        $this->db->query($updateSql);
    }

    /**
     * @param string $securityGroupId
     * @param string $userId
     * @param bool $active
     * @return void
     */
    public function syncUserMembership($securityGroupId, $userId, $active)
    {
        if (!$this->canUseSecurityGroups()) {
            return;
        }

        $securityGroupId = trim((string)$securityGroupId);
        $userId = trim((string)$userId);
        if ($securityGroupId === '' || $userId === '') {
            return;
        }

        $securityGroupQuoted = $this->db->quoted($securityGroupId);
        $userQuoted = $this->db->quoted($userId);
        $selectSql = "SELECT id, deleted
                      FROM securitygroups_users
                      WHERE securitygroup_id = {$securityGroupQuoted}
                        AND user_id = {$userQuoted}
                      ORDER BY date_modified DESC";
        $result = $this->db->query($selectSql);
        $row = $this->db->fetchByAssoc($result);

        if ($active) {
            if (!empty($row['id']) && (int)$row['deleted'] === 0) {
                return;
            }

            if (!empty($row['id']) && (int)$row['deleted'] === 1) {
                $idQuoted = $this->db->quoted($row['id']);
                $sql = "UPDATE securitygroups_users
                        SET deleted = 0,
                            date_modified = " . $this->db->convert('', 'today') . "
                        WHERE id = {$idQuoted}";
                $this->db->query($sql);
                return;
            }

            $sql = "INSERT INTO securitygroups_users
                        (id, securitygroup_id, user_id, primary_group, noninheritable, date_modified, deleted)
                    VALUES
                        (" . $this->db->quoted(create_guid()) . ", {$securityGroupQuoted}, {$userQuoted}, 0, 0, " . $this->db->convert('', 'today') . ", 0)";
            $this->db->query($sql);
            return;
        }

        if (!empty($row['id']) && (int)$row['deleted'] === 0) {
            $idQuoted = $this->db->quoted($row['id']);
            $sql = "UPDATE securitygroups_users
                    SET deleted = 1,
                        date_modified = " . $this->db->convert('', 'today') . "
                    WHERE id = {$idQuoted}";
            $this->db->query($sql);
        }
    }

    /**
     * @param string $startDate
     * @param string $endDate
     * @return bool
     */
    public function isWithinValidity($startDate, $endDate)
    {
        $today = gmdate('Y-m-d');
        $startDate = trim((string)$startDate);
        $endDate = trim((string)$endDate);

        if ($startDate !== '' && $startDate > $today) {
            return false;
        }
        if ($endDate !== '' && $endDate < $today) {
            return false;
        }

        return true;
    }

    /**
     * @param string $zoneId
     * @return array<string, mixed>
     */
    protected function fetchZone($zoneId)
    {
        if (!$this->tableExists('ztr_zones')) {
            return array();
        }

        $zoneIdQuoted = $this->db->quoted($zoneId);
        $sql = "SELECT id, name, security_group_id
                FROM ztr_zones
                WHERE deleted = 0
                  AND id = {$zoneIdQuoted}";
        $result = $this->db->query($sql);
        $row = $this->db->fetchByAssoc($result);

        return is_array($row) ? $row : array();
    }

    /**
     * @param string $zoneName
     * @param string $zoneId
     * @return string
     */
    protected function createSecurityGroupForZone($zoneName, $zoneId)
    {
        if (!$this->canUseSecurityGroups()) {
            return '';
        }

        $name = trim((string)$zoneName);
        if ($name === '') {
            $name = 'Zone ' . substr((string)$zoneId, 0, 8);
        }
        $name = 'Zone Access - ' . $name;
        if (strlen($name) > 150) {
            $name = substr($name, 0, 150);
        }

        $group = BeanFactory::newBean('SecurityGroups');
        if (!$group) {
            return '';
        }
        $group->name = $name;
        $group->save();

        return !empty($group->id) ? (string)$group->id : '';
    }

    /**
     * @param string $module
     * @param string $recordId
     * @param string $securityGroupId
     * @return bool
     */
    protected function recordHasGroup($module, $recordId, $securityGroupId)
    {
        if (!$this->tableExists('securitygroups_records')) {
            return false;
        }

        $moduleQuoted = $this->db->quoted($module);
        $recordQuoted = $this->db->quoted($recordId);
        $groupQuoted = $this->db->quoted($securityGroupId);
        $sql = "SELECT id
                FROM securitygroups_records
                WHERE deleted = 0
                  AND module = {$moduleQuoted}
                  AND record_id = {$recordQuoted}
                  AND securitygroup_id = {$groupQuoted}";
        $result = $this->db->query($sql);
        $row = $this->db->fetchByAssoc($result);

        return !empty($row['id']);
    }

    /**
     * @param string $securityGroupId
     * @return bool
     */
    protected function securityGroupExists($securityGroupId)
    {
        if (isset($this->groupExistsCache[$securityGroupId])) {
            return $this->groupExistsCache[$securityGroupId];
        }

        if (!$this->tableExists('securitygroups')) {
            $this->groupExistsCache[$securityGroupId] = false;
            return false;
        }

        $groupIdQuoted = $this->db->quoted($securityGroupId);
        $sql = "SELECT id FROM securitygroups WHERE deleted = 0 AND id = {$groupIdQuoted}";
        $result = $this->db->query($sql);
        $row = $this->db->fetchByAssoc($result);

        $exists = !empty($row['id']);
        $this->groupExistsCache[$securityGroupId] = $exists;

        return $exists;
    }

    /**
     * @return bool
     */
    protected function canUseSecurityGroups()
    {
        return $this->tableExists('securitygroups')
            && $this->tableExists('securitygroups_users')
            && $this->tableExists('securitygroups_records');
    }

    /**
     * @param string $tableName
     * @return bool
     */
    protected function tableExists($tableName)
    {
        if (isset($this->tableExistsCache[$tableName])) {
            return $this->tableExistsCache[$tableName];
        }

        $exists = false;
        if (method_exists($this->db, 'tableExists')) {
            $exists = (bool)$this->db->tableExists($tableName);
        } else {
            $tableQuoted = $this->db->quoted($tableName);
            $result = $this->db->query("SHOW TABLES LIKE {$tableQuoted}");
            $exists = (bool)$this->db->fetchByAssoc($result);
        }

        $this->tableExistsCache[$tableName] = $exists;
        return $exists;
    }
}

