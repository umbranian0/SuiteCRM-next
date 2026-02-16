<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../../data/SugarBean.php';
require_once __DIR__ . '/../../../../custom/modules/ZTR_AssignmentRules/RuleEngine.php';

class ZTR_RuleEngineTestDouble extends ZTR_RuleEngine
{
    public function __construct()
    {
    }

    public function matchesStructured(array $rule, $country, $postalCode)
    {
        return $this->matchesStructuredRule($rule, $country, $postalCode);
    }

    public function manualOverrideProtected($bean, $module, array $options = array())
    {
        return $this->isManualOverrideProtected($bean, $module, $options);
    }

    public function ruleValidity(array $rule, $today)
    {
        return $this->isRuleWithinValidity($rule, $today);
    }

    public function normalizePostalValue($value)
    {
        return $this->normalizePostal($value);
    }
}

class ZTR_MinimalSugarBean extends SugarBean
{
    public function __construct()
    {
    }
}

class RuleEngineTest extends TestCase
{
    /**
     * @var ZTR_RuleEngineTestDouble
     */
    private $engine;

    protected function setUp(): void
    {
        $this->engine = new ZTR_RuleEngineTestDouble();
    }

    public function testStructuredRuleExactPostalMatch(): void
    {
        $rule = array(
            'country_code' => 'PT',
            'postal_rule_type' => 'exact',
            'postal_code_exact' => '1000-001',
        );

        $this->assertTrue($this->engine->matchesStructured($rule, 'PT', '1000001'));
        $this->assertFalse($this->engine->matchesStructured($rule, 'ES', '1000001'));
        $this->assertFalse($this->engine->matchesStructured($rule, 'PT', '1000002'));
    }

    public function testStructuredRulePrefixPostalMatch(): void
    {
        $rule = array(
            'country_code' => 'FR',
            'postal_rule_type' => 'prefix',
            'postal_code_prefix' => '75',
        );

        $this->assertTrue($this->engine->matchesStructured($rule, 'FR', '75008'));
        $this->assertFalse($this->engine->matchesStructured($rule, 'FR', '69001'));
    }

    public function testStructuredRuleRangePostalMatch(): void
    {
        $rule = array(
            'country_code' => 'FR',
            'postal_rule_type' => 'range',
            'postal_code_from' => '75000',
            'postal_code_to' => '75999',
        );

        $this->assertTrue($this->engine->matchesStructured($rule, 'FR', '75000'));
        $this->assertTrue($this->engine->matchesStructured($rule, 'FR', '75999'));
        $this->assertFalse($this->engine->matchesStructured($rule, 'FR', '76000'));
    }

    public function testStructuredRulePatternPostalMatch(): void
    {
        $rule = array(
            'country_code' => 'DE',
            'postal_rule_type' => 'pattern',
            'postal_code_pattern' => '10*',
        );

        $this->assertTrue($this->engine->matchesStructured($rule, 'DE', '10115'));
        $this->assertFalse($this->engine->matchesStructured($rule, 'DE', '20095'));
    }

    public function testManualOverrideProtectionRespectsGeoChangePolicy(): void
    {
        global $sugar_config;

        $bean = new ZTR_MinimalSugarBean();
        $bean->ztr_assignment_method = 'MANUAL_OVERRIDE';
        $bean->ztr_manual_override_until = date('Y-m-d', strtotime('+2 days'));
        $bean->billing_address_country = 'PT';
        $bean->billing_address_postalcode = '1000-001';
        $bean->fetched_row = array(
            'ztr_assignment_method' => 'MANUAL_OVERRIDE',
            'ztr_manual_override_until' => date('Y-m-d', strtotime('+2 days')),
            'billing_address_country' => 'PT',
            'billing_address_postalcode' => '1000-001',
        );

        $sugar_config['ztr_recalc_manual_override_on_geo_change'] = false;
        $this->assertTrue($this->engine->manualOverrideProtected($bean, 'Accounts'));

        $sugar_config['ztr_recalc_manual_override_on_geo_change'] = true;
        $bean->billing_address_postalcode = '1000-002';
        $this->assertFalse($this->engine->manualOverrideProtected($bean, 'Accounts'));

        unset($sugar_config['ztr_recalc_manual_override_on_geo_change']);
    }

    public function testRuleValidityWindow(): void
    {
        $today = '2026-02-13';

        $validRule = array('valid_from' => '2026-01-01', 'valid_to' => '2026-12-31');
        $futureRule = array('valid_from' => '2026-03-01', 'valid_to' => '');
        $expiredRule = array('valid_from' => '', 'valid_to' => '2026-01-31');

        $this->assertTrue($this->engine->ruleValidity($validRule, $today));
        $this->assertFalse($this->engine->ruleValidity($futureRule, $today));
        $this->assertFalse($this->engine->ruleValidity($expiredRule, $today));
    }

    public function testPostalNormalizationRemovesSpacesAndDashes(): void
    {
        $this->assertSame('1000001', $this->engine->normalizePostalValue('1000-001'));
        $this->assertSame('SW1A1AA', $this->engine->normalizePostalValue('SW1A 1AA'));
    }
}
