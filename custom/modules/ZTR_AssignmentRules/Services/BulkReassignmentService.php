<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'data/BeanFactory.php';
require_once 'include/database/DBManagerFactory.php';
require_once 'custom/modules/ZTR_AssignmentRules/RuleEngine.php';

class ZTR_BulkReassignmentService
{
    /**
     * @var DBManager
     */
    protected $db;

    /**
     * @var ZTR_RuleEngine
     */
    protected $engine;

    public function __construct()
    {
        $this->db = DBManagerFactory::getInstance();
        $this->engine = ZTR_RuleEngine::getInstance();
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function run(array $options = array())
    {
        $zoneId = !empty($options['zone_id']) ? (string)$options['zone_id'] : '';
        $includeManual = !empty($options['include_manual_override']);
        $modules = !empty($options['modules']) && is_array($options['modules'])
            ? $options['modules']
            : array('Leads', 'Accounts');

        $summary = array(
            'zone_id' => $zoneId,
            'processed' => 0,
            'matched' => 0,
            'ambiguous' => 0,
            'no_match' => 0,
            'manual_skipped' => 0,
            'errors' => 0,
            'modules' => array(),
            'started_at' => gmdate('Y-m-d H:i:s'),
            'finished_at' => '',
        );

        foreach ($modules as $module) {
            $moduleResult = $this->runForModule($module, $zoneId, $includeManual);
            $summary['processed'] += $moduleResult['processed'];
            $summary['matched'] += $moduleResult['matched'];
            $summary['ambiguous'] += $moduleResult['ambiguous'];
            $summary['no_match'] += $moduleResult['no_match'];
            $summary['manual_skipped'] += $moduleResult['manual_skipped'];
            $summary['errors'] += $moduleResult['errors'];
            $summary['modules'][$module] = $moduleResult;
        }

        $summary['finished_at'] = gmdate('Y-m-d H:i:s');
        return $summary;
    }

    /**
     * @param string $module
     * @param string $zoneId
     * @param bool $includeManual
     * @return array<string, int>
     */
    protected function runForModule($module, $zoneId, $includeManual)
    {
        $map = $this->getModuleMap($module);
        if (empty($map)) {
            return array(
                'processed' => 0,
                'matched' => 0,
                'ambiguous' => 0,
                'no_match' => 0,
                'manual_skipped' => 0,
                'errors' => 0,
            );
        }

        $table = $map['table'];
        $query = "SELECT id
                  FROM {$table}
                  WHERE deleted = 0";
        if ($zoneId !== '') {
            $query .= ' AND ztr_zone_id = ' . $this->db->quoted($zoneId);
        }
        $query .= ' ORDER BY date_modified DESC';

        $result = $this->db->query($query);
        $stats = array(
            'processed' => 0,
            'matched' => 0,
            'ambiguous' => 0,
            'no_match' => 0,
            'manual_skipped' => 0,
            'errors' => 0,
        );

        while ($row = $this->db->fetchByAssoc($result)) {
            if (empty($row['id'])) {
                continue;
            }

            $bean = BeanFactory::retrieveBean($module, $row['id'], array('disable_row_level_security' => true));
            if (!$bean) {
                $stats['errors']++;
                continue;
            }

            if (!$includeManual && !empty($bean->ztr_assignment_method) && $bean->ztr_assignment_method === 'MANUAL_OVERRIDE') {
                $stats['manual_skipped']++;
                continue;
            }

            try {
                $bean->ztr_force_recalculate = true;
                $this->engine->applyForBean($bean, $module, array('force_recalculate' => true));
                $bean->save(false);

                $stats['processed']++;
                $status = !empty($bean->ztr_assignment_status) ? (string)$bean->ztr_assignment_status : '';
                if ($status === 'MATCHED') {
                    $stats['matched']++;
                } elseif ($status === 'AMBIGUOUS') {
                    $stats['ambiguous']++;
                } else {
                    $stats['no_match']++;
                }
            } catch (Exception $e) {
                $stats['errors']++;
            }
        }

        return $stats;
    }

    /**
     * @param string $module
     * @return array<string, string>
     */
    protected function getModuleMap($module)
    {
        if ($module === 'Leads') {
            return array('table' => 'leads');
        }
        if ($module === 'Accounts') {
            return array('table' => 'accounts');
        }
        if ($module === 'Opportunities') {
            return array('table' => 'opportunities');
        }

        return array();
    }
}

