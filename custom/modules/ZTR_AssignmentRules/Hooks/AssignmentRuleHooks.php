<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/database/DBManagerFactory.php';

class ZTR_AssignmentRuleHooks
{
    /**
     * @var DBManager
     */
    protected $db;

    public function __construct()
    {
        $this->db = DBManagerFactory::getInstance();
    }

    /**
     * Validate overlap before save. Conflicting active rules are downgraded to inactive.
     *
     * @param SugarBean $bean
     * @param string $event
     * @param array $arguments
     * @return void
     */
    public function beforeSave($bean, $event, $arguments)
    {
        $bean->country_code = $this->normalizeCountry(isset($bean->country_code) ? $bean->country_code : '');
        $bean->postal_code_exact = $this->normalizePostal(isset($bean->postal_code_exact) ? $bean->postal_code_exact : '');
        $bean->postal_code_from = $this->normalizePostal(isset($bean->postal_code_from) ? $bean->postal_code_from : '');
        $bean->postal_code_to = $this->normalizePostal(isset($bean->postal_code_to) ? $bean->postal_code_to : '');
        $bean->postal_code_prefix = $this->normalizePostal(isset($bean->postal_code_prefix) ? $bean->postal_code_prefix : '');

        $active = !empty($bean->is_active);
        if (!$active) {
            $bean->conflict_detected = 0;
            $bean->conflict_message = '';
            return;
        }

        $candidates = $this->loadCandidateRules($bean);
        $conflicts = array();
        foreach ($candidates as $candidate) {
            if (!$this->validityOverlaps($bean, $candidate)) {
                continue;
            }
            if ($this->rulesOverlap($bean, $candidate)) {
                $conflicts[] = !empty($candidate['name']) ? $candidate['name'] : $candidate['id'];
            }
        }

        if (empty($conflicts)) {
            $bean->conflict_detected = 0;
            $bean->conflict_message = '';
            return;
        }

        $bean->conflict_detected = 1;
        $bean->conflict_message = 'Overlap with active rules: ' . implode(', ', array_slice($conflicts, 0, 10));
        $bean->is_active = 0;

        if (class_exists('SugarApplication')) {
            SugarApplication::appendErrorMessage(
                'Rule overlap detected. Rule was saved as inactive to avoid ambiguous territory assignment.'
            );
        }
    }

    /**
     * @param SugarBean $bean
     * @return array<int, array<string, mixed>>
     */
    protected function loadCandidateRules($bean)
    {
        $target = $this->db->quoted(isset($bean->target_module) ? $bean->target_module : '');
        $country = $this->db->quoted($this->normalizeCountry(isset($bean->country_code) ? $bean->country_code : ''));
        $id = !empty($bean->id) ? $this->db->quoted($bean->id) : "''";

        $sql = "SELECT
                    id,
                    name,
                    country_code,
                    postal_rule_type,
                    postal_code_exact,
                    postal_code_from,
                    postal_code_to,
                    postal_code_prefix,
                    postal_code_pattern,
                    field_name,
                    operator,
                    match_value,
                    valid_from,
                    valid_to
                FROM ztr_assignment_rules
                WHERE deleted = 0
                  AND is_active = 1
                  AND target_module = {$target}
                  AND country_code = {$country}
                  AND id <> {$id}";

        $result = $this->db->query($sql);
        $rows = array();
        while ($row = $this->db->fetchByAssoc($result)) {
            $row['country_code'] = $this->normalizeCountry(isset($row['country_code']) ? $row['country_code'] : '');
            $row['postal_code_exact'] = $this->normalizePostal(isset($row['postal_code_exact']) ? $row['postal_code_exact'] : '');
            $row['postal_code_from'] = $this->normalizePostal(isset($row['postal_code_from']) ? $row['postal_code_from'] : '');
            $row['postal_code_to'] = $this->normalizePostal(isset($row['postal_code_to']) ? $row['postal_code_to'] : '');
            $row['postal_code_prefix'] = $this->normalizePostal(isset($row['postal_code_prefix']) ? $row['postal_code_prefix'] : '');
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $candidate
     * @return bool
     */
    protected function rulesOverlap($bean, array $candidate)
    {
        $beanHasStructured = $this->hasStructuredCriteria($bean);
        $candidateHasStructured = $this->hasStructuredCriteria($candidate);

        if ($beanHasStructured || $candidateHasStructured) {
            return $this->structuredOverlap($bean, $candidate);
        }

        return $this->legacyOverlap($bean, $candidate);
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $candidate
     * @return bool
     */
    protected function structuredOverlap($bean, array $candidate)
    {
        $typeA = strtolower(trim((string)(isset($bean->postal_rule_type) ? $bean->postal_rule_type : 'any')));
        $typeB = strtolower(trim((string)(isset($candidate['postal_rule_type']) ? $candidate['postal_rule_type'] : 'any')));
        if ($typeA === '') {
            $typeA = 'any';
        }
        if ($typeB === '') {
            $typeB = 'any';
        }

        if ($typeA === 'any' || $typeB === 'any') {
            return true;
        }

        $exactA = $this->normalizePostal(isset($bean->postal_code_exact) ? $bean->postal_code_exact : '');
        $exactB = $this->normalizePostal(isset($candidate['postal_code_exact']) ? $candidate['postal_code_exact'] : '');
        if ($typeA === 'exact' && $typeB === 'exact') {
            return $exactA !== '' && $exactA === $exactB;
        }

        if ($typeA === 'prefix' && $typeB === 'prefix') {
            $prefixA = $this->normalizePostal(isset($bean->postal_code_prefix) ? $bean->postal_code_prefix : '');
            $prefixB = $this->normalizePostal(isset($candidate['postal_code_prefix']) ? $candidate['postal_code_prefix'] : '');
            return $prefixA !== '' && $prefixB !== '' && (strpos($prefixA, $prefixB) === 0 || strpos($prefixB, $prefixA) === 0);
        }

        if ($typeA === 'range' && $typeB === 'range') {
            $fromA = $this->normalizePostal(isset($bean->postal_code_from) ? $bean->postal_code_from : '');
            $toA = $this->normalizePostal(isset($bean->postal_code_to) ? $bean->postal_code_to : '');
            $fromB = $this->normalizePostal(isset($candidate['postal_code_from']) ? $candidate['postal_code_from'] : '');
            $toB = $this->normalizePostal(isset($candidate['postal_code_to']) ? $candidate['postal_code_to'] : '');
            return $fromA !== '' && $toA !== '' && $fromB !== '' && $toB !== ''
                && strcmp($fromA, $toB) <= 0 && strcmp($fromB, $toA) <= 0;
        }

        if ($typeA === 'exact' && $typeB === 'prefix') {
            $prefix = $this->normalizePostal(isset($candidate['postal_code_prefix']) ? $candidate['postal_code_prefix'] : '');
            return $exactA !== '' && $prefix !== '' && strpos($exactA, $prefix) === 0;
        }
        if ($typeA === 'prefix' && $typeB === 'exact') {
            $prefix = $this->normalizePostal(isset($bean->postal_code_prefix) ? $bean->postal_code_prefix : '');
            return $exactB !== '' && $prefix !== '' && strpos($exactB, $prefix) === 0;
        }

        if ($typeA === 'exact' && $typeB === 'range') {
            return $this->exactInsideRange($exactA, $candidate);
        }
        if ($typeA === 'range' && $typeB === 'exact') {
            return $this->exactInsideRange($exactB, array(
                'postal_code_from' => isset($bean->postal_code_from) ? $bean->postal_code_from : '',
                'postal_code_to' => isset($bean->postal_code_to) ? $bean->postal_code_to : '',
            ));
        }

        if ($typeA === 'exact' && $typeB === 'pattern') {
            return $this->matchesPattern($exactA, isset($candidate['postal_code_pattern']) ? $candidate['postal_code_pattern'] : '');
        }
        if ($typeA === 'pattern' && $typeB === 'exact') {
            return $this->matchesPattern($exactB, isset($bean->postal_code_pattern) ? $bean->postal_code_pattern : '');
        }

        if ($typeA === 'pattern' && $typeB === 'pattern') {
            $p1 = strtoupper(trim((string)(isset($bean->postal_code_pattern) ? $bean->postal_code_pattern : '')));
            $p2 = strtoupper(trim((string)(isset($candidate['postal_code_pattern']) ? $candidate['postal_code_pattern'] : '')));
            return $p1 !== '' && $p1 === $p2;
        }

        return false;
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $candidate
     * @return bool
     */
    protected function legacyOverlap($bean, array $candidate)
    {
        $fieldA = trim((string)(isset($bean->field_name) ? $bean->field_name : ''));
        $fieldB = trim((string)(isset($candidate['field_name']) ? $candidate['field_name'] : ''));
        $operatorA = trim((string)(isset($bean->operator) ? $bean->operator : ''));
        $operatorB = trim((string)(isset($candidate['operator']) ? $candidate['operator'] : ''));
        $valueA = trim((string)(isset($bean->match_value) ? $bean->match_value : ''));
        $valueB = trim((string)(isset($candidate['match_value']) ? $candidate['match_value'] : ''));

        return $fieldA !== '' && $fieldA === $fieldB
            && $operatorA !== '' && $operatorA === $operatorB
            && $valueA !== '' && $valueA === $valueB;
    }

    /**
     * @param SugarBean $bean
     * @param array<string, mixed> $candidate
     * @return bool
     */
    protected function validityOverlaps($bean, array $candidate)
    {
        $fromA = isset($bean->valid_from) ? (string)$bean->valid_from : '';
        $toA = isset($bean->valid_to) ? (string)$bean->valid_to : '';
        $fromB = isset($candidate['valid_from']) ? (string)$candidate['valid_from'] : '';
        $toB = isset($candidate['valid_to']) ? (string)$candidate['valid_to'] : '';

        if ($fromA === '') {
            $fromA = '1900-01-01';
        }
        if ($toA === '') {
            $toA = '2999-12-31';
        }
        if ($fromB === '') {
            $fromB = '1900-01-01';
        }
        if ($toB === '') {
            $toB = '2999-12-31';
        }

        return $fromA <= $toB && $fromB <= $toA;
    }

    /**
     * @param mixed $rule
     * @return bool
     */
    protected function hasStructuredCriteria($rule)
    {
        return !empty($this->getFieldValue($rule, 'country_code'))
            || !empty($this->getFieldValue($rule, 'postal_rule_type'))
            || !empty($this->getFieldValue($rule, 'postal_code_exact'))
            || !empty($this->getFieldValue($rule, 'postal_code_from'))
            || !empty($this->getFieldValue($rule, 'postal_code_to'))
            || !empty($this->getFieldValue($rule, 'postal_code_prefix'))
            || !empty($this->getFieldValue($rule, 'postal_code_pattern'));
    }

    /**
     * @param mixed $source
     * @param string $field
     * @return mixed
     */
    protected function getFieldValue($source, $field)
    {
        if (is_array($source) && isset($source[$field])) {
            return $source[$field];
        }
        if (is_object($source) && isset($source->$field)) {
            return $source->$field;
        }

        return '';
    }

    /**
     * @param string $exact
     * @param array<string, mixed> $rangeRule
     * @return bool
     */
    protected function exactInsideRange($exact, array $rangeRule)
    {
        $from = $this->normalizePostal(isset($rangeRule['postal_code_from']) ? $rangeRule['postal_code_from'] : '');
        $to = $this->normalizePostal(isset($rangeRule['postal_code_to']) ? $rangeRule['postal_code_to'] : '');
        return $exact !== '' && $from !== '' && $to !== '' && strcmp($exact, $from) >= 0 && strcmp($exact, $to) <= 0;
    }

    /**
     * @param string $value
     * @param string $pattern
     * @return bool
     */
    protected function matchesPattern($value, $pattern)
    {
        $value = strtoupper(trim((string)$value));
        $value = str_replace(array('-', ' '), '', $value);
        $pattern = strtoupper(trim((string)$pattern));
        $pattern = str_replace(array('-', ' '), '', $pattern);
        if ($value === '' || $pattern === '') {
            return false;
        }

        if (strpos($pattern, '*') !== false || strpos($pattern, '?') !== false) {
            $regex = '/^' . str_replace(array('\*', '\?'), array('.*', '.'), preg_quote($pattern, '/')) . '$/';
            return (bool)preg_match($regex, $value);
        }

        return strpos($value, $pattern) !== false;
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
        return str_replace(array(' ', '-'), '', $value);
    }
}
