<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'custom/modules/ZTR_AssignmentRules/RuleEngine.php';

header('Content-Type: application/json; charset=utf-8');

$module = isset($_REQUEST['module_name']) ? trim((string)$_REQUEST['module_name']) : 'Accounts';
$country = isset($_REQUEST['country']) ? trim((string)$_REQUEST['country']) : '';
$postalCode = isset($_REQUEST['postal_code']) ? trim((string)$_REQUEST['postal_code']) : '';

$rawBody = file_get_contents('php://input');
if (is_string($rawBody) && $rawBody !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        if (!empty($decoded['module'])) {
            $module = trim((string)$decoded['module']);
        }
        if (!empty($decoded['country'])) {
            $country = trim((string)$decoded['country']);
        }
        if (!empty($decoded['postal_code'])) {
            $postalCode = trim((string)$decoded['postal_code']);
        }
    }
}

$engine = ZTR_RuleEngine::getInstance();
$result = $engine->resolveByAddress($module, $country, $postalCode);
$result['module'] = $module;
$result['country'] = $country;
$result['postal_code'] = $postalCode;

echo json_encode($result);

