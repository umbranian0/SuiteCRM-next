<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../../custom/modules/ZTR_AssignmentRules/Hooks/AssignmentRuleHooks.php';

class ZTR_AssignmentRuleHooksTestDouble extends ZTR_AssignmentRuleHooks
{
    public function __construct()
    {
    }

    public function overlapsStructured($bean, array $candidate)
    {
        return $this->structuredOverlap($bean, $candidate);
    }

    public function overlapsValidity($bean, array $candidate)
    {
        return $this->validityOverlaps($bean, $candidate);
    }

    public function structuredCriteria($rule)
    {
        return $this->hasStructuredCriteria($rule);
    }
}

class AssignmentRuleHooksTest extends TestCase
{
    /**
     * @var ZTR_AssignmentRuleHooksTestDouble
     */
    private $hooks;

    protected function setUp(): void
    {
        $this->hooks = new ZTR_AssignmentRuleHooksTestDouble();
    }

    public function testExactVsPrefixOverlap(): void
    {
        $bean = (object) array(
            'postal_rule_type' => 'exact',
            'postal_code_exact' => '75008',
        );
        $candidate = array(
            'postal_rule_type' => 'prefix',
            'postal_code_prefix' => '75',
        );

        $this->assertTrue($this->hooks->overlapsStructured($bean, $candidate));
    }

    public function testRangeOverlapAndNoOverlap(): void
    {
        $bean = (object) array(
            'postal_rule_type' => 'range',
            'postal_code_from' => '75000',
            'postal_code_to' => '75999',
        );

        $candidateOverlap = array(
            'postal_rule_type' => 'range',
            'postal_code_from' => '75800',
            'postal_code_to' => '76000',
        );
        $candidateNoOverlap = array(
            'postal_rule_type' => 'range',
            'postal_code_from' => '80000',
            'postal_code_to' => '81000',
        );

        $this->assertTrue($this->hooks->overlapsStructured($bean, $candidateOverlap));
        $this->assertFalse($this->hooks->overlapsStructured($bean, $candidateNoOverlap));
    }

    public function testPatternOverlap(): void
    {
        $bean = (object) array(
            'postal_rule_type' => 'pattern',
            'postal_code_pattern' => '10*',
        );
        $candidate = array(
            'postal_rule_type' => 'pattern',
            'postal_code_pattern' => '10*',
        );

        $this->assertTrue($this->hooks->overlapsStructured($bean, $candidate));
    }

    public function testValidityOverlapAtBoundary(): void
    {
        $bean = (object) array(
            'valid_from' => '2026-01-01',
            'valid_to' => '2026-06-30',
        );
        $candidate = array(
            'valid_from' => '2026-06-30',
            'valid_to' => '2026-12-31',
        );
        $this->assertTrue($this->hooks->overlapsValidity($bean, $candidate));
    }

    public function testStructuredCriteriaDetectionForObjectAndArray(): void
    {
        $objectRule = (object) array(
            'country_code' => 'PT',
            'postal_rule_type' => 'prefix',
        );
        $arrayRule = array(
            'country_code' => 'PT',
            'postal_rule_type' => 'prefix',
        );
        $emptyRule = array(
            'country_code' => '',
            'postal_rule_type' => '',
            'postal_code_exact' => '',
            'postal_code_from' => '',
            'postal_code_to' => '',
            'postal_code_prefix' => '',
            'postal_code_pattern' => '',
        );

        $this->assertTrue($this->hooks->structuredCriteria($objectRule));
        $this->assertTrue($this->hooks->structuredCriteria($arrayRule));
        $this->assertFalse($this->hooks->structuredCriteria($emptyRule));
    }
}

