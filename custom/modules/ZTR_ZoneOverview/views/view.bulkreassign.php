<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/MVC/View/SugarView.php';
require_once 'include/database/DBManagerFactory.php';
require_once 'custom/modules/ZTR_AssignmentRules/Services/BulkReassignmentService.php';

class ZTR_ZoneOverviewViewBulkreassign extends SugarView
{
    /**
     * @var DBManager
     */
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = DBManagerFactory::getInstance();
    }

    public function display()
    {
        global $current_user;

        if (!is_admin($current_user)) {
            sugar_die('No access');
        }

        $zones = $this->loadZones();
        $result = array();
        $selectedZone = isset($_REQUEST['zone_id']) ? trim((string)$_REQUEST['zone_id']) : '';
        $includeManual = !empty($_REQUEST['include_manual_override']);
        $modules = $this->extractModules();

        if (!empty($_REQUEST['run_bulk_reassignment'])) {
            $service = new ZTR_BulkReassignmentService();
            $result = $service->run(array(
                'zone_id' => $selectedZone,
                'include_manual_override' => $includeManual,
                'modules' => $modules,
            ));
        }

        echo getClassicModuleTitle('Zone Attribution Overview', array('Bulk Reassignment'), true);
        echo '<style type="text/css">
            .ztr-bulk-wrap { max-width: 960px; }
            .ztr-bulk-card { border: 1px solid #e5e5e5; border-radius: 6px; background: #fff; padding: 12px; margin-bottom: 14px; }
            .ztr-bulk-actions { margin-top: 12px; }
            .ztr-bulk-summary td, .ztr-bulk-summary th { padding: 6px 8px; }
            .ztr-bulk-summary th { background: #f8f8f8; }
            .ztr-inline { margin-right: 12px; }
        </style>';

        echo '<div class="ztr-bulk-wrap">';
        echo '<div class="ztr-bulk-card">';
        echo '<p>Reprocess territory assignment for existing Leads/Accounts using the active rule catalog.</p>';
        echo '<form method="post" action="index.php?module=ZTR_ZoneOverview&action=bulkreassign">';
        echo '<input type="hidden" name="module" value="ZTR_ZoneOverview" />';
        echo '<input type="hidden" name="action" value="bulkreassign" />';
        echo '<input type="hidden" name="run_bulk_reassignment" value="1" />';

        echo '<div class="ztr-inline"><label><strong>Scope Zone</strong></label><br />';
        echo '<select name="zone_id" class="form-control">';
        echo '<option value="">All Zones</option>';
        foreach ($zones as $zone) {
            $selected = $selectedZone === $zone['id'] ? ' selected="selected"' : '';
            echo '<option value="' . $this->h($zone['id']) . '"' . $selected . '>'
                . $this->h($zone['name']) . ' (' . $this->h($zone['code']) . ')</option>';
        }
        echo '</select></div>';

        echo '<div class="ztr-inline"><label><strong>Modules</strong></label><br />';
        $this->renderModuleCheckbox('Leads', $modules);
        $this->renderModuleCheckbox('Accounts', $modules);
        echo '</div>';

        echo '<div class="ztr-inline"><label><strong>Options</strong></label><br />';
        $checked = $includeManual ? ' checked="checked"' : '';
        echo '<label><input type="checkbox" name="include_manual_override" value="1"' . $checked . '> Include manual overrides</label>';
        echo '</div>';

        echo '<div class="ztr-bulk-actions">';
        echo '<button type="submit" class="btn btn-primary">Run Bulk Reassignment</button> ';
        echo '<a class="btn btn-default" href="index.php?module=ZTR_ZoneOverview&action=dashboard">Back to Dashboard</a>';
        echo '</div>';

        echo '</form>';
        echo '</div>';

        if (!empty($result)) {
            echo '<div class="ztr-bulk-card">';
            echo '<h4 style="margin-top:0;">Execution Result</h4>';
            echo '<table class="ztr-bulk-summary table table-bordered">';
            echo '<tbody>';
            echo '<tr><th>Processed</th><td>' . (int)$result['processed'] . '</td></tr>';
            echo '<tr><th>Matched</th><td>' . (int)$result['matched'] . '</td></tr>';
            echo '<tr><th>Ambiguous</th><td>' . (int)$result['ambiguous'] . '</td></tr>';
            echo '<tr><th>No Match</th><td>' . (int)$result['no_match'] . '</td></tr>';
            echo '<tr><th>Manual Skipped</th><td>' . (int)$result['manual_skipped'] . '</td></tr>';
            echo '<tr><th>Errors</th><td>' . (int)$result['errors'] . '</td></tr>';
            echo '<tr><th>Started</th><td>' . $this->h($result['started_at']) . '</td></tr>';
            echo '<tr><th>Finished</th><td>' . $this->h($result['finished_at']) . '</td></tr>';
            echo '</tbody>';
            echo '</table>';

            if (!empty($result['modules']) && is_array($result['modules'])) {
                echo '<h5>Per Module</h5>';
                echo '<table class="table table-striped table-bordered">';
                echo '<thead><tr><th>Module</th><th>Processed</th><th>Matched</th><th>Ambiguous</th><th>No Match</th><th>Manual Skipped</th><th>Errors</th></tr></thead><tbody>';
                foreach ($result['modules'] as $module => $stats) {
                    echo '<tr>';
                    echo '<td>' . $this->h($module) . '</td>';
                    echo '<td>' . (int)$stats['processed'] . '</td>';
                    echo '<td>' . (int)$stats['matched'] . '</td>';
                    echo '<td>' . (int)$stats['ambiguous'] . '</td>';
                    echo '<td>' . (int)$stats['no_match'] . '</td>';
                    echo '<td>' . (int)$stats['manual_skipped'] . '</td>';
                    echo '<td>' . (int)$stats['errors'] . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table>';
            }

            echo '</div>';
        }

        echo '</div>';
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function loadZones()
    {
        if (!$this->tableExists('ztr_zones')) {
            return array();
        }

        $sql = "SELECT id, name, code
                FROM ztr_zones
                WHERE deleted = 0
                ORDER BY name ASC";
        $result = $this->db->query($sql);
        $rows = array();
        while ($row = $this->db->fetchByAssoc($result)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    protected function extractModules()
    {
        $modules = array();
        if (!empty($_REQUEST['bulk_module']) && is_array($_REQUEST['bulk_module'])) {
            foreach ($_REQUEST['bulk_module'] as $module) {
                $module = trim((string)$module);
                if (in_array($module, array('Leads', 'Accounts'), true)) {
                    $modules[] = $module;
                }
            }
        }

        if (empty($modules)) {
            $modules = array('Leads', 'Accounts');
        }

        return $modules;
    }

    /**
     * @param string $module
     * @param array<int, string> $selectedModules
     * @return void
     */
    protected function renderModuleCheckbox($module, array $selectedModules)
    {
        $checked = in_array($module, $selectedModules, true) ? ' checked="checked"' : '';
        echo '<label style="display:block;"><input type="checkbox" name="bulk_module[]" value="' . $this->h($module) . '"' . $checked . '> ' . $this->h($module) . '</label>';
    }

    /**
     * @param string $tableName
     * @return bool
     */
    protected function tableExists($tableName)
    {
        if (method_exists($this->db, 'tableExists')) {
            return (bool)$this->db->tableExists($tableName);
        }
        $result = $this->db->query('SHOW TABLES LIKE ' . $this->db->quoted($tableName));
        return (bool)$this->db->fetchByAssoc($result);
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected function h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

