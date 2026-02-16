<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'data/BeanFactory.php';
require_once 'include/database/DBManagerFactory.php';
require_once 'custom/modules/ZTR_AssignmentRules/Services/TerritorySecurityService.php';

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
     * @var ZTR_TerritorySecurityService
     */
    protected $securityService;

    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    protected $rulesByModule = array();

    /**
     * @var array<string, array<string, mixed>>
     */
    protected $zoneCache = array();

    /**
     * @var array<string, bool>
     */
    protected $tableExistsCache = array();

    /**
     * @return ZTR_RuleEngine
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
        $this->securityService = ZTR_TerritorySecurityService::getInstance();
    }

    /**
     * @param SugarBean $bean
     * @param string $module
     * @param array<string, mixed> $options
     * @return bool
     */
    public function applyForBean(SugarBean $bean, $module, array $options = array())
    {
        if (!$this->isSupportedModule($module) || !$this->tableExists('ztr_assignment_rules')) {
            return false;
        }

        if ($this->isManualOverrideProtected($bean, $module, $options)) {
            $bean->ztr_assignment_status = 'MANUAL';
            $bean->ztr_assignment_source = 'MANUAL_OVERRIDE';
            return false;
        }

        $country = $this->normalizeCountry($this->getCountryValue($bean, $module));
        $postalCode = $this->normalizePostal($this->getPostalValue($bean, $module));

        if ($country === '' && $postalCode === '') {
            $existingZone = !empty($bean->ztr_zone_id)
                ? (string)$bean->ztr_zone_id
                : (isset($bean->fetched_row['ztr_zone_id']) ? (string)$bean->fetched_row['ztr_zone_id'] : '');
            if ($existingZone !== '') {
                if (empty($bean->ztr_assignment_status)) {
                    $bean->ztr_assignment_status = 'MATCHED';
                }
                if (empty($bean->ztr_assignment_method)) {
                    $bean->ztr_assignment_method = 'AUTO_RULE';
                }
                return false;
            }
        }

        $external = $this->resolveWithExternalService($module, $country, $postalCode, $bean);
        if (!empty($external['handled'])) {
            return $this->applyExternalResolution($bean, $module, $external);
        }

        $matches = array();
        $today = gmdate('Y-m-d');
        foreach ($this->getActiveRules($module) as $rule) {
            if (!$this->isRuleWithinValidity($rule, $today)) {
                continue;
            }
            if (!$this->matchesRule($bean, $rule, $country, $postalCode)) {
                continue;
            }
            if (empty($rule['zone_id'])) {
                continue;
            }
            $matches[] = $rule;
        }

        if (empty($matches)) {
            $this->applyNoMatch($bean, 'LOCAL_RULE_ENGINE');
            return true;
        }

        $zones = array();
        foreach ($matches as $match) {
            $zones[(string)$match['zone_id']] = true;
        }

        if (count($zones) > 1) {
            $this->applyAmbiguous($bean, $matches, 'LOCAL_RULE_ENGINE');
            return true;
        }

        $this->applyMatch($bean, $matches[0], $module, 'LOCAL_RULE_ENGINE');
        return true;
    }

    /**
     * @param SugarBean $bean
     * @return void
     */
    public function handleAfterSave(SugarBean $bean)
    {
        if (!$this->isSupportedModule($bean->module_dir) || empty($bean->id)) {
            return;
        }

        $module = (string)$bean->module_dir;
        $previousZone = isset($bean->fetched_row['ztr_zone_id']) ? (string)$bean->fetched_row['ztr_zone_id'] : '';
        $currentZone = !empty($bean->ztr_zone_id) ? (string)$bean->ztr_zone_id : '';

        if ($previousZone !== '' && $previousZone !== $currentZone) {
            $oldGroupId = $this->securityService->getZoneSecurityGroupId($previousZone, false);
            if ($oldGroupId !== '') {
                $this->securityService->removeGroupFromRecord($module, $bean->id, $oldGroupId);
            }
        }

        if ($currentZone !== '') {
            $groupId = $this->securityService->getZoneSecurityGroupId($currentZone, true);
            if ($groupId !== '') {
                $this->securityService->clearZoneGroupsFromRecord($module, $bean->id, $groupId);
                $this->securityService->addGroupToRecord($module, $bean->id, $groupId);
            }
        } else {
            $this->securityService->clearZoneGroupsFromRecord($module, $bean->id);
        }

        if ($module === 'Accounts') {
            $this->handleAccountAfterSave($bean);
        }
    }

    /**
     * @param SugarBean $bean
     * @return void
     */
    public function handleAccountAfterSave(SugarBean $bean)
    {
        if ($bean->module_dir !== 'Accounts' || empty($bean->id) || !$this->tableExists('opportunities')) {
            return;
        }

        $previousZone = isset($bean->fetched_row['ztr_zone_id']) ? (string)$bean->fetched_row['ztr_zone_id'] : '';
        $currentZone = !empty($bean->ztr_zone_id) ? (string)$bean->ztr_zone_id : '';
        $pending = !empty($bean->ztr_pending_oppty_propagation) && is_array($bean->ztr_pending_oppty_propagation)
            ? $bean->ztr_pending_oppty_propagation
            : array();

        $shouldPropagate = !empty($pending) || ($previousZone !== $currentZone && $currentZone !== '');
        if (!$shouldPropagate) {
            return;
        }

        $zoneId = !empty($pending['zone_id']) ? (string)$pending['zone_id'] : $currentZone;
        $assignOwner = !empty($pending['assign_owner_from_zone']);
        if ($zoneId === '') {
            return;
        }

        $zone = $this->getZone($zoneId);
        if (empty($zone)) {
            return;
        }

        $set = array(
            'ztr_zone_id = ' . $this->db->quoted($zoneId),
            "ztr_assignment_status = 'MATCHED'",
            "ztr_assignment_method = 'AUTO_RULE'",
            "ztr_assignment_source = 'ACCOUNT_PROPAGATION'",
            'ztr_assignment_timestamp = ' . $this->db->quoted($this->now()),
            'ztr_territory_market = ' . $this->db->quoted(!empty($zone['market_name']) ? $zone['market_name'] : ''),
            'ztr_territory_area = ' . $this->db->quoted(!empty($zone['area_name']) ? $zone['area_name'] : ''),
            "ztr_assignment_message = ''",
        );
        if ($assignOwner && !empty($zone['assigned_user_id'])) {
            $set[] = 'assigned_user_id = ' . $this->db->quoted($zone['assigned_user_id']);
        }

        $sql = 'UPDATE opportunities SET ' . implode(', ', $set)
            . ' WHERE deleted = 0 AND account_id = ' . $this->db->quoted($bean->id);
        $this->db->query($sql);
    }

    /**
     * @param string $module
     * @param string $country
     * @param string $postalCode
     * @return array<string, mixed>
     */
    public function resolveByAddress($module, $country, $postalCode)
    {
        $result = array(
            'status' => 'NO_MATCH',
            'zone_id' => '',
            'zone_name' => '',
            'market' => '',
            'area' => '',
            'source' => 'LOCAL_RULE_ENGINE',
            'message' => '',
        );

        if (!$this->isSupportedModule($module)) {
            $result['message'] = 'Unsupported module';
            return $result;
        }

        $country = $this->normalizeCountry($country);
        $postalCode = $this->normalizePostal($postalCode);
        $today = gmdate('Y-m-d');
        $matches = array();

        foreach ($this->getActiveRules($module) as $rule) {
            if (!$this->isRuleWithinValidity($rule, $today)) {
                continue;
            }
            if ($this->matchesStructuredRule($rule, $country, $postalCode)) {
                $matches[] = $rule;
            }
        }

        if (empty($matches)) {
            return $result;
        }

        $zones = array();
        foreach ($matches as $match) {
            $zones[(string)$match['zone_id']] = true;
        }
        if (count($zones) > 1) {
            $result['status'] = 'AMBIGUOUS';
            $result['message'] = 'Multiple active rules matched';
            return $result;
        }

        $zoneId = (string)$matches[0]['zone_id'];
        $zone = $this->getZone($zoneId);
        $result['status'] = 'MATCHED';
        $result['zone_id'] = $zoneId;
        $result['zone_name'] = !empty($zone['name']) ? $zone['name'] : '';
        $result['market'] = !empty($zone['market_name']) ? $zone['market_name'] : '';
        $result['area'] = !empty($zone['area_name']) ? $zone['area_name'] : '';

        return $result;
    }

    /**
     * @param string $module
     * @return array<int, array<string, mixed>>
     */
    protected function getActiveRules($module)
    {
        if (isset($this->rulesByModule[$module])) {
            return $this->rulesByModule[$module];
        }

        $sql = 'SELECT id, zone_id, target_module, country_code, postal_rule_type, postal_code_exact, postal_code_from, '
            . 'postal_code_to, postal_code_prefix, postal_code_pattern, valid_from, valid_to, '
            . 'field_name, operator, match_value, priority, is_active, stop_processing, '
            . 'assign_owner_from_zone, apply_to_related_opportunities '
            . 'FROM ztr_assignment_rules '
            . 'WHERE deleted = 0 AND is_active = 1 AND target_module = ' . $this->db->quoted($module)
            . ' ORDER BY priority ASC, date_entered ASC';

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
     * @param array<string, mixed> $rule
     * @param string $country
     * @param string $postalCode
     * @return bool
     */
    protected function matchesRule(SugarBean $bean, array $rule, $country, $postalCode)
    {
        if ($this->hasStructuredCriteria($rule)) {
            return $this->matchesStructuredRule($rule, $country, $postalCode);
        }

        return $this->matchesLegacyRule($bean, $rule);
    }

    /**
     * @param array<string, mixed> $rule
     * @param string $country
     * @param string $postalCode
     * @return bool
     */
    protected function matchesStructuredRule(array $rule, $country, $postalCode)
    {
        $ruleCountry = !empty($rule['country_code']) ? $this->normalizeCountry($rule['country_code']) : '';
        if ($ruleCountry !== '' && $ruleCountry !== $country) {
            return false;
        }

        $type = !empty($rule['postal_rule_type']) ? strtolower((string)$rule['postal_rule_type']) : 'any';
        if ($type === '' || $type === 'any') {
            return true;
        }
        if ($postalCode === '') {
            return false;
        }

        if ($type === 'exact') {
            return $postalCode === $this->normalizePostal($rule['postal_code_exact']);
        }
        if ($type === 'prefix') {
            $prefix = $this->normalizePostal($rule['postal_code_prefix']);
            return $prefix !== '' && strpos($postalCode, $prefix) === 0;
        }
        if ($type === 'range') {
            $from = $this->normalizePostal($rule['postal_code_from']);
            $to = $this->normalizePostal($rule['postal_code_to']);
            return $from !== '' && $to !== '' && strcmp($postalCode, $from) >= 0 && strcmp($postalCode, $to) <= 0;
        }
        if ($type === 'pattern') {
            $pattern = strtoupper(trim((string)$rule['postal_code_pattern']));
            $pattern = str_replace(array('-', ' '), '', $pattern);
            if ($pattern === '') {
                return false;
            }
            if (strpos($pattern, '*') !== false || strpos($pattern, '?') !== false) {
                $regex = '/^' . str_replace(array('\*', '\?'), array('.*', '.'), preg_quote($pattern, '/')) . '$/';
                return (bool)preg_match($regex, $postalCode);
            }
            return strpos($postalCode, $pattern) !== false;
        }

        return false;
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $rule
     * @return bool
     */
    protected function matchesLegacyRule(SugarBean $bean, array $rule)
    {
        $fieldName = !empty($rule['field_name']) ? trim((string)$rule['field_name']) : '';
        if ($fieldName === '' || !isset($bean->$fieldName)) {
            return false;
        }

        $value = $this->normalizeValue($bean->$fieldName);
        $matchValue = $this->normalizeValue(isset($rule['match_value']) ? $rule['match_value'] : '');
        $operator = !empty($rule['operator']) ? (string)$rule['operator'] : 'equals';

        if ($operator === 'equals') {
            return $value === $matchValue;
        }
        if ($operator === 'not_equals') {
            return $value !== $matchValue;
        }
        if ($operator === 'contains') {
            return $matchValue !== '' && strpos($value, $matchValue) !== false;
        }
        if ($operator === 'starts_with') {
            return $matchValue !== '' && strpos($value, $matchValue) === 0;
        }
        if ($operator === 'is_empty') {
            return $value === '';
        }
        if ($operator === 'is_not_empty') {
            return $value !== '';
        }
        if ($operator === 'in') {
            $allowed = array_filter(array_map(array($this, 'normalizeValue'), explode(',', (string)$rule['match_value'])), 'strlen');
            return in_array($value, $allowed, true);
        }

        return false;
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $rule
     * @param string $module
     * @param string $source
     * @return void
     */
    protected function applyMatch(SugarBean $bean, array $rule, $module, $source)
    {
        $zoneId = (string)$rule['zone_id'];
        $zone = $this->getZone($zoneId);
        if (empty($zone)) {
            $this->applyNoMatch($bean, $source);
            return;
        }

        $bean->ztr_zone_id = $zoneId;
        $bean->ztr_territory_market = !empty($zone['market_name']) ? $zone['market_name'] : '';
        $bean->ztr_territory_area = !empty($zone['area_name']) ? $zone['area_name'] : '';
        $bean->ztr_assignment_status = 'MATCHED';
        $bean->ztr_assignment_method = 'AUTO_RULE';
        $bean->ztr_assignment_timestamp = $this->now();
        $bean->ztr_assignment_source = $source;
        $bean->ztr_assignment_message = '';

        if (!empty($rule['assign_owner_from_zone']) && !empty($zone['assigned_user_id'])) {
            $bean->assigned_user_id = $zone['assigned_user_id'];
        }

        if ($module === 'Accounts' && !empty($rule['apply_to_related_opportunities'])) {
            $bean->ztr_pending_oppty_propagation = array(
                'zone_id' => $zoneId,
                'assign_owner_from_zone' => !empty($rule['assign_owner_from_zone']),
            );
        }
    }

    /**
     * @param SugarBean $bean
     * @param array<int, array<string, mixed>> $matches
     * @param string $source
     * @return void
     */
    protected function applyAmbiguous(SugarBean $bean, array $matches, $source)
    {
        $ids = array();
        foreach ($matches as $match) {
            if (!empty($match['id'])) {
                $ids[] = (string)$match['id'];
            }
            if (count($ids) >= 5) {
                break;
            }
        }

        $bean->ztr_zone_id = '';
        $bean->ztr_territory_market = '';
        $bean->ztr_territory_area = '';
        $bean->ztr_assignment_status = 'AMBIGUOUS';
        $bean->ztr_assignment_method = 'AUTO_RULE';
        $bean->ztr_assignment_timestamp = $this->now();
        $bean->ztr_assignment_source = $source;
        $bean->ztr_assignment_message = 'Multiple rules matched: ' . implode(', ', $ids);
    }

    /**
     * @param SugarBean $bean
     * @param string $source
     * @return void
     */
    protected function applyNoMatch(SugarBean $bean, $source)
    {
        global $sugar_config;

        $bean->ztr_zone_id = '';
        $bean->ztr_territory_market = '';
        $bean->ztr_territory_area = '';
        $bean->ztr_assignment_status = 'NO_MATCH';
        $bean->ztr_assignment_method = 'AUTO_RULE';
        $bean->ztr_assignment_timestamp = $this->now();
        $bean->ztr_assignment_source = $source;
        $bean->ztr_assignment_message = 'No active territory rule matched';

        if (!empty($sugar_config['ztr_unassigned_queue_user_id'])) {
            $bean->assigned_user_id = $sugar_config['ztr_unassigned_queue_user_id'];
        }
    }

    /**
     * @param string $zoneId
     * @return array<string, mixed>
     */
    protected function getZone($zoneId)
    {
        $zoneId = trim((string)$zoneId);
        if ($zoneId === '' || !$this->tableExists('ztr_zones')) {
            return array();
        }
        if (isset($this->zoneCache[$zoneId])) {
            return $this->zoneCache[$zoneId];
        }

        $sql = 'SELECT id, name, market_name, area_name, assigned_user_id, security_group_id '
            . 'FROM ztr_zones WHERE deleted = 0 AND id = ' . $this->db->quoted($zoneId);
        $result = $this->db->query($sql);
        $row = $this->db->fetchByAssoc($result);

        $this->zoneCache[$zoneId] = is_array($row) ? $row : array();
        return $this->zoneCache[$zoneId];
    }

    /**
     * @param SugarBean $bean
     * @param string $module
     * @param array<string, mixed> $options
     * @return bool
     */
    protected function isManualOverrideProtected(SugarBean $bean, $module, array $options)
    {
        global $sugar_config;

        if (!empty($options['force_recalculate']) || !empty($bean->ztr_force_recalculate)) {
            return false;
        }

        $method = !empty($bean->ztr_assignment_method) ? (string)$bean->ztr_assignment_method : '';
        if ($method === '' && isset($bean->fetched_row['ztr_assignment_method'])) {
            $method = (string)$bean->fetched_row['ztr_assignment_method'];
        }
        if ($method !== 'MANUAL_OVERRIDE') {
            return false;
        }

        $overrideUntil = !empty($bean->ztr_manual_override_until) ? (string)$bean->ztr_manual_override_until : '';
        if ($overrideUntil === '' && isset($bean->fetched_row['ztr_manual_override_until'])) {
            $overrideUntil = (string)$bean->fetched_row['ztr_manual_override_until'];
        }
        if ($overrideUntil !== '' && $overrideUntil < gmdate('Y-m-d')) {
            return false;
        }

        if (!empty($sugar_config['ztr_recalc_manual_override_on_geo_change']) && $this->geoChanged($bean, $module)) {
            return false;
        }

        return true;
    }

    /**
     * @param SugarBean $bean
     * @param string $module
     * @return bool
     */
    protected function geoChanged(SugarBean $bean, $module)
    {
        if (empty($bean->fetched_row)) {
            return false;
        }
        $countryField = $module === 'Accounts' ? 'billing_address_country' : ($module === 'Leads' ? 'primary_address_country' : '');
        $postalField = $module === 'Accounts' ? 'billing_address_postalcode' : ($module === 'Leads' ? 'primary_address_postalcode' : '');
        if ($countryField === '' && $postalField === '') {
            return false;
        }

        $currentCountry = $countryField !== '' ? $this->normalizeCountry(isset($bean->$countryField) ? $bean->$countryField : '') : '';
        $oldCountry = $countryField !== '' && isset($bean->fetched_row[$countryField]) ? $this->normalizeCountry($bean->fetched_row[$countryField]) : '';
        $currentPostal = $postalField !== '' ? $this->normalizePostal(isset($bean->$postalField) ? $bean->$postalField : '') : '';
        $oldPostal = $postalField !== '' && isset($bean->fetched_row[$postalField]) ? $this->normalizePostal($bean->fetched_row[$postalField]) : '';

        return $currentCountry !== $oldCountry || $currentPostal !== $oldPostal;
    }

    /**
     * @param array<string, mixed> $rule
     * @return bool
     */
    protected function hasStructuredCriteria(array $rule)
    {
        return !empty($rule['country_code'])
            || !empty($rule['postal_rule_type'])
            || !empty($rule['postal_code_exact'])
            || !empty($rule['postal_code_from'])
            || !empty($rule['postal_code_to'])
            || !empty($rule['postal_code_prefix'])
            || !empty($rule['postal_code_pattern']);
    }

    /**
     * @param array<string, mixed> $rule
     * @param string $today
     * @return bool
     */
    protected function isRuleWithinValidity(array $rule, $today)
    {
        $validFrom = !empty($rule['valid_from']) ? (string)$rule['valid_from'] : '';
        $validTo = !empty($rule['valid_to']) ? (string)$rule['valid_to'] : '';
        if ($validFrom !== '' && $validFrom > $today) {
            return false;
        }
        if ($validTo !== '' && $validTo < $today) {
            return false;
        }

        return true;
    }

    /**
     * @param string $module
     * @param string $country
     * @param string $postalCode
     * @param SugarBean $bean
     * @return array<string, mixed>
     */
    protected function resolveWithExternalService($module, $country, $postalCode, SugarBean $bean)
    {
        global $sugar_config;

        if (empty($sugar_config['ztr_territory_resolver_url']) || !empty($bean->ztr_skip_external_resolver)) {
            return array('handled' => false);
        }

        $url = trim((string)$sugar_config['ztr_territory_resolver_url']);
        if ($url === '') {
            return array('handled' => false);
        }

        $payload = json_encode(array(
            'module' => $module,
            'country' => $country,
            'postal_code' => $postalCode,
            'record_id' => !empty($bean->id) ? $bean->id : '',
        ));
        if (!is_string($payload) || $payload === '') {
            return array('handled' => false);
        }

        $rawBody = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            $rawBody = curl_exec($ch);
            curl_close($ch);
        }

        if (!is_string($rawBody) || $rawBody === '') {
            return array('handled' => false);
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded) || empty($decoded['status'])) {
            return array('handled' => false);
        }

        return array(
            'handled' => true,
            'status' => strtoupper((string)$decoded['status']),
            'zone_id' => !empty($decoded['zone_id']) ? (string)$decoded['zone_id'] : '',
            'market' => !empty($decoded['market']) ? (string)$decoded['market'] : '',
            'area' => !empty($decoded['area']) ? (string)$decoded['area'] : '',
            'message' => !empty($decoded['message']) ? (string)$decoded['message'] : '',
            'source' => !empty($decoded['source']) ? (string)$decoded['source'] : 'EXTERNAL_RESOLVER',
        );
    }

    /**
     * @param SugarBean $bean
     * @param string $module
     * @param array<string, mixed> $external
     * @return bool
     */
    protected function applyExternalResolution(SugarBean $bean, $module, array $external)
    {
        $status = !empty($external['status']) ? (string)$external['status'] : '';
        $source = !empty($external['source']) ? (string)$external['source'] : 'EXTERNAL_RESOLVER';

        if ($status === 'MATCHED' && !empty($external['zone_id'])) {
            $rule = array(
                'zone_id' => (string)$external['zone_id'],
                'assign_owner_from_zone' => false,
                'apply_to_related_opportunities' => false,
            );
            $this->applyMatch($bean, $rule, $module, $source);
            if (!empty($external['market'])) {
                $bean->ztr_territory_market = $external['market'];
            }
            if (!empty($external['area'])) {
                $bean->ztr_territory_area = $external['area'];
            }
            if (!empty($external['message'])) {
                $bean->ztr_assignment_message = $external['message'];
            }
            return true;
        }

        if ($status === 'AMBIGUOUS') {
            $this->applyAmbiguous($bean, array(), $source);
            if (!empty($external['message'])) {
                $bean->ztr_assignment_message = $external['message'];
            }
            return true;
        }

        if ($status === 'NO_MATCH') {
            $this->applyNoMatch($bean, $source);
            if (!empty($external['message'])) {
                $bean->ztr_assignment_message = $external['message'];
            }
            return true;
        }

        return false;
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
     * @param SugarBean $bean
     * @param string $module
     * @return string
     */
    protected function getCountryValue(SugarBean $bean, $module)
    {
        if ($module === 'Accounts') {
            return isset($bean->billing_address_country) ? (string)$bean->billing_address_country : '';
        }
        if ($module === 'Leads') {
            return isset($bean->primary_address_country) ? (string)$bean->primary_address_country : '';
        }
        return '';
    }

    /**
     * @param SugarBean $bean
     * @param string $module
     * @return string
     */
    protected function getPostalValue(SugarBean $bean, $module)
    {
        if ($module === 'Accounts') {
            return isset($bean->billing_address_postalcode) ? (string)$bean->billing_address_postalcode : '';
        }
        if ($module === 'Leads') {
            return isset($bean->primary_address_postalcode) ? (string)$bean->primary_address_postalcode : '';
        }
        return '';
    }

    /**
     * @param string $value
     * @return string
     */
    protected function normalizeCountry($value)
    {
        return strtoupper(trim((string)$value));
    }

    /**
     * @param string $value
     * @return string
     */
    protected function normalizePostal($value)
    {
        $value = strtoupper(trim((string)$value));
        $value = str_replace(array(' ', '-'), '', $value);
        return $value;
    }

    /**
     * @param string $value
     * @return string
     */
    protected function normalizeValue($value)
    {
        $value = trim((string)$value);
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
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

        if (method_exists($this->db, 'tableExists')) {
            $this->tableExistsCache[$tableName] = (bool)$this->db->tableExists($tableName);
            return $this->tableExistsCache[$tableName];
        }

        $result = $this->db->query('SHOW TABLES LIKE ' . $this->db->quoted($tableName));
        $this->tableExistsCache[$tableName] = (bool)$this->db->fetchByAssoc($result);
        return $this->tableExistsCache[$tableName];
    }

    /**
     * @return string
     */
    protected function now()
    {
        return gmdate('Y-m-d H:i:s');
    }
}
