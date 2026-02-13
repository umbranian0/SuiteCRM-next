<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'data/BeanFactory.php';
require_once 'include/database/DBManagerFactory.php';

class ZTR_RuleEngine
{
    /**
     * @var ZTR_RuleEngine
     */
    protected static $instance;

    /**
     * @var DBManager
     */
    protected $db;

    /**
     * @var array<string, array>
     */
    protected $rulesByModule = array();

    /**
     * @var array<string, string>
     */
    protected $zoneOwners = array();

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
     * Apply matching active rules to a target bean.
     *
     * @param SugarBean $bean
     * @param string $module
     * @return bool
     */
    public function applyForBean(SugarBean $bean, $module)
    {
        if (!$this->isSupportedModule($module) || !$this->rulesTableExists()) {
            return false;
        }

        $applied = false;
        foreach ($this->getActiveRules($module) as $rule) {
            if (!$this->matchesRule($bean, $rule)) {
                continue;
            }

            if (empty($rule['zone_id'])) {
                continue;
            }

            $bean->ztr_zone_id = $rule['zone_id'];
            $applied = true;

            if (!empty($rule['assign_owner_from_zone'])) {
                $zoneOwnerId = $this->getZoneOwnerId($rule['zone_id']);
                if (!empty($zoneOwnerId)) {
                    $bean->assigned_user_id = $zoneOwnerId;
                }
            }

            if ($module === 'Accounts' && !empty($rule['apply_to_related_opportunities'])) {
                $bean->ztr_pending_oppty_propagation = array(
                    'zone_id' => $rule['zone_id'],
                    'assign_owner_from_zone' => !empty($rule['assign_owner_from_zone']),
                );
            }

            if (!empty($rule['stop_processing'])) {
                break;
            }
        }

        return $applied;
    }

    /**
     * Called in Accounts after_save hook.
     *
     * @param SugarBean $bean
     * @return void
     */
    public function handleAccountAfterSave(SugarBean $bean)
    {
        if ($bean->module_dir !== 'Accounts' || empty($bean->id) || !$this->opportunitiesTableExists()) {
            return;
        }

        $previousZoneId = isset($bean->fetched_row['ztr_zone_id']) ? (string)$bean->fetched_row['ztr_zone_id'] : '';
        $currentZoneId = isset($bean->ztr_zone_id) ? (string)$bean->ztr_zone_id : '';

        $pending = !empty($bean->ztr_pending_oppty_propagation) && is_array($bean->ztr_pending_oppty_propagation)
            ? $bean->ztr_pending_oppty_propagation
            : array();

        $shouldPropagate = !empty($pending) || ($previousZoneId !== $currentZoneId && !empty($currentZoneId));
        if (!$shouldPropagate) {
            return;
        }

        $zoneId = !empty($pending['zone_id']) ? $pending['zone_id'] : $currentZoneId;
        $assignOwner = !empty($pending['assign_owner_from_zone']);

        if (empty($zoneId)) {
            return;
        }

        $this->propagateZoneToOpportunities($bean->id, $zoneId, $assignOwner);
    }

    /**
     * @param string $module
     * @return bool
     */
    protected function isSupportedModule($module)
    {
        static $supported = array('Leads', 'Accounts', 'Opportunities');
        return in_array($module, $supported, true);
    }

    /**
     * @param string $module
     * @return array
     */
    protected function getActiveRules($module)
    {
        if (isset($this->rulesByModule[$module])) {
            return $this->rulesByModule[$module];
        }

        $moduleQuoted = $this->db->quoted($module);
        $sql = "SELECT id, zone_id, target_module, field_name, operator, match_value, priority, is_active, "
            . "stop_processing, assign_owner_from_zone, apply_to_related_opportunities "
            . "FROM ztr_assignment_rules "
            . "WHERE deleted = 0 AND is_active = 1 AND target_module = {$moduleQuoted} "
            . "ORDER BY priority ASC, date_entered ASC";

        $result = $this->db->query($sql);
        $rows = array();
        while ($row = $this->db->fetchByAssoc($result)) {
            $rows[] = $row;
        }

        $this->rulesByModule[$module] = $rows;

        return $rows;
    }

    /**
     * @param SugarBean $bean
     * @param array $rule
     * @return bool
     */
    protected function matchesRule(SugarBean $bean, array $rule)
    {
        $fieldName = !empty($rule['field_name']) ? trim($rule['field_name']) : '';
        if ($fieldName === '' || !isset($bean->$fieldName)) {
            return false;
        }

        $operator = !empty($rule['operator']) ? $rule['operator'] : 'equals';
        $fieldValue = $bean->$fieldName;
        $matchValue = isset($rule['match_value']) ? $rule['match_value'] : '';

        $fieldValueString = is_scalar($fieldValue) ? (string)$fieldValue : '';
        $normalizedFieldValue = $this->normalize($fieldValueString);
        $normalizedMatchValue = $this->normalize($matchValue);

        switch ($operator) {
            case 'equals':
                return $normalizedFieldValue === $normalizedMatchValue;
            case 'not_equals':
                return $normalizedFieldValue !== $normalizedMatchValue;
            case 'contains':
                return $normalizedMatchValue !== ''
                    && strpos($normalizedFieldValue, $normalizedMatchValue) !== false;
            case 'starts_with':
                return $normalizedMatchValue !== ''
                    && strpos($normalizedFieldValue, $normalizedMatchValue) === 0;
            case 'in':
                $allowed = array_filter(array_map(array($this, 'normalize'), explode(',', (string)$matchValue)), 'strlen');
                return in_array($normalizedFieldValue, $allowed, true);
            case 'is_empty':
                return $normalizedFieldValue === '';
            case 'is_not_empty':
                return $normalizedFieldValue !== '';
            default:
                return false;
        }
    }

    /**
     * @param string $accountId
     * @param string $zoneId
     * @param bool $assignOwnerFromZone
     * @return void
     */
    protected function propagateZoneToOpportunities($accountId, $zoneId, $assignOwnerFromZone)
    {
        $accountId = $this->db->quoted($accountId);
        $zoneId = $this->db->quoted($zoneId);

        $setParts = array("ztr_zone_id = {$zoneId}");
        if ($assignOwnerFromZone) {
            $zoneOwnerId = $this->getZoneOwnerId(trim($zoneId, "'"));
            if (!empty($zoneOwnerId)) {
                $setParts[] = 'assigned_user_id = ' . $this->db->quoted($zoneOwnerId);
            }
        }

        $sql = "UPDATE opportunities SET " . implode(', ', $setParts)
            . " WHERE deleted = 0 AND account_id = {$accountId}";
        $this->db->query($sql);
    }

    /**
     * @param string $zoneId
     * @return string
     */
    protected function getZoneOwnerId($zoneId)
    {
        if (isset($this->zoneOwners[$zoneId])) {
            return $this->zoneOwners[$zoneId];
        }

        if (!$this->zonesTableExists()) {
            $this->zoneOwners[$zoneId] = '';
            return '';
        }

        $zoneIdQuoted = $this->db->quoted($zoneId);
        $sql = "SELECT assigned_user_id FROM ztr_zones WHERE id = {$zoneIdQuoted} AND deleted = 0";
        $result = $this->db->query($sql);
        $row = $this->db->fetchByAssoc($result);

        $ownerId = !empty($row['assigned_user_id']) ? $row['assigned_user_id'] : '';
        $this->zoneOwners[$zoneId] = $ownerId;

        return $ownerId;
    }

    protected function normalize($value)
    {
        $value = trim((string)$value);
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    protected function rulesTableExists()
    {
        return $this->safeTableExists('ztr_assignment_rules');
    }

    protected function zonesTableExists()
    {
        return $this->safeTableExists('ztr_zones');
    }

    protected function opportunitiesTableExists()
    {
        return $this->safeTableExists('opportunities');
    }

    protected function safeTableExists($tableName)
    {
        if (method_exists($this->db, 'tableExists')) {
            return (bool)$this->db->tableExists($tableName);
        }

        $tableQuoted = $this->db->quoted($tableName);
        $sql = "SHOW TABLES LIKE {$tableQuoted}";
        $result = $this->db->query($sql);
        return (bool)$this->db->fetchByAssoc($result);
    }
}

