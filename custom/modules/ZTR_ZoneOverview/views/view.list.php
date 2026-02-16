<?php
if (!defined('sugarEntry') || !sugarEntry) {
    die('Not A Valid Entry Point');
}

require_once 'include/MVC/View/views/view.list.php';
require_once 'include/database/DBManagerFactory.php';

class ZTR_ZoneOverviewViewList extends ViewList
{
    /**
     * @var array<string, bool>
     */
    protected $tableExists = array();

    public function display()
    {
        global $mod_strings;

        $stats = $this->fetchGlobalStats();
        $zones = $this->fetchZones();
        $zonesByType = $this->fetchZonesByType();
        $rulesByTarget = $this->fetchRulesByTarget();
        $membersByRole = $this->fetchMembersByRole();
        $latestRules = $this->fetchLatestRules(8);
        $latestMembers = $this->fetchLatestMembers(8);

        echo getClassicModuleTitle(
            $mod_strings['LBL_MODULE_NAME'],
            array($mod_strings['LBL_MODULE_NAME']),
            true
        );

        $this->renderStyles();
        $this->renderScripts();
        $this->renderActions();
        $this->renderStatCards($stats);
        $this->renderAggregations($zonesByType, $rulesByTarget, $membersByRole);
        $this->renderLatestTables($latestRules, $latestMembers);
        $this->renderOverviewTable($zones);
    }

    /**
     * @return DBManager
     */
    protected function db()
    {
        return DBManagerFactory::getInstance();
    }

    protected function renderStyles()
    {
        echo '<style type="text/css">
            .ztr-overview-actions { margin: 12px 0 12px; }
            .ztr-overview-actions .btn { margin-right: 6px; }
            .ztr-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; margin-bottom: 14px; }
            .ztr-stat-card { background: #ffffff; border: 1px solid #e5e5e5; border-radius: 6px; padding: 10px 12px; }
            .ztr-stat-card h4 { margin: 0 0 8px; font-size: 12px; letter-spacing: .2px; color: #575757; text-transform: uppercase; }
            .ztr-stat-main { font-size: 28px; line-height: 1; font-weight: 700; color: #2d2d2d; margin-bottom: 8px; }
            .ztr-stat-meta { display: flex; flex-wrap: wrap; gap: 10px; font-size: 12px; color: #666; }
            .ztr-summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 10px; margin: 0 0 14px; }
            .ztr-summary-panel { background: #fff; border: 1px solid #e5e5e5; border-radius: 6px; }
            .ztr-summary-panel h4 { margin: 0; padding: 8px 10px; font-size: 13px; border-bottom: 1px solid #e5e5e5; background: #f8f8f8; }
            .ztr-summary-panel .ztr-summary-body { padding: 8px 10px; }
            .ztr-summary-panel table { width: 100%; margin: 0; }
            .ztr-summary-panel table th { font-size: 11px; }
            .ztr-summary-panel table td { font-size: 12px; }
            .ztr-latest-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 10px; margin-bottom: 14px; }
            .ztr-latest-panel { background: #fff; border: 1px solid #e5e5e5; border-radius: 6px; }
            .ztr-latest-panel h4 { margin: 0; padding: 8px 10px; font-size: 13px; border-bottom: 1px solid #e5e5e5; background: #f8f8f8; }
            .ztr-latest-panel .ztr-latest-body { padding: 8px 10px; }
            .ztr-overview-section { margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #333; }
            .ztr-overview-table { width: 100%; }
            .ztr-overview-table td, .ztr-overview-table th { vertical-align: middle; }
            .ztr-zone-details-row { background: #fafafa; }
            .ztr-zone-panels { display: flex; flex-wrap: wrap; gap: 12px; padding: 12px; }
            .ztr-zone-panel { flex: 1 1 360px; background: #fff; border: 1px solid #e5e5e5; border-radius: 4px; }
            .ztr-zone-panel h4 { margin: 0; padding: 8px 10px; border-bottom: 1px solid #e5e5e5; font-size: 13px; font-weight: 600; }
            .ztr-zone-panel .ztr-zone-panel-body { padding: 8px 10px; max-height: 260px; overflow: auto; }
            .ztr-zone-panel table { width: 100%; margin: 0; }
            .ztr-zone-panel table th { font-size: 11px; }
            .ztr-zone-panel table td { font-size: 12px; }
            .ztr-pill { display: inline-block; border-radius: 10px; padding: 1px 8px; font-size: 11px; line-height: 18px; }
            .ztr-pill-ok { background: #dff0d8; color: #3c763d; }
            .ztr-pill-off { background: #f2dede; color: #a94442; }
            .ztr-mono { font-family: Consolas, Monaco, monospace; }
            .ztr-muted { color: #7b7b7b; }
        </style>';
    }

    protected function renderScripts()
    {
        echo '<script type="text/javascript">
            function ztrToggleZoneDetails(zoneId, btn) {
                var row = document.getElementById("ztr-zone-details-" + zoneId);
                if (!row) return;
                var hidden = row.style.display === "none" || row.style.display === "";
                row.style.display = hidden ? "table-row" : "none";
                if (btn) {
                    var expandText = btn.getAttribute("data-expand-text") || "Expand";
                    var collapseText = btn.getAttribute("data-collapse-text") || "Collapse";
                    btn.textContent = hidden ? collapseText : expandText;
                }
            }
        </script>';
    }

    protected function renderActions()
    {
        global $current_user;

        echo '<div class="ztr-overview-actions">';
        echo '<a class="btn btn-primary btn-sm" href="index.php?module=ZTR_ZoneOverview&action=dashboard">Dashboard</a>';
        echo '<a class="btn btn-default btn-sm" href="index.php?module=ZTR_Zones&action=index">Zones</a>';
        echo '<a class="btn btn-default btn-sm" href="index.php?module=ZTR_AssignmentRules&action=index">Rules</a>';
        echo '<a class="btn btn-default btn-sm" href="index.php?module=ZTR_ZoneMembers&action=index">Members</a>';
        if (is_admin($current_user)) {
            echo '<a class="btn btn-default btn-sm" href="index.php?module=ZTR_ZoneOverview&action=bulkreassign">Bulk Reassignment</a>';
        }
        echo '</div>';
    }

    /**
     * @param array<string, int> $stats
     */
    protected function renderStatCards(array $stats)
    {
        echo '<div class="ztr-stat-grid">';

        $this->renderStatCard(
            'Zones',
            (int)$stats['zones_total'],
            array(
                'Active' => (int)$stats['zones_active'],
                'Inactive' => (int)$stats['zones_inactive'],
            )
        );

        $this->renderStatCard(
            'Assignment Rules',
            (int)$stats['rules_total'],
            array(
                'Active' => (int)$stats['rules_active'],
                'Inactive' => (int)$stats['rules_inactive'],
            )
        );

        $this->renderStatCard(
            'Zone Members',
            (int)$stats['members_total'],
            array(
                'Active' => (int)$stats['members_active'],
                'Primary' => (int)$stats['members_primary'],
            )
        );

        $this->renderStatCard(
            'Coverage',
            (int)$stats['zones_configured'],
            array(
                'Need Rules' => (int)$stats['zones_without_rules'],
                'Need Members' => (int)$stats['zones_without_members'],
            )
        );

        echo '</div>';
    }

    /**
     * @param string $title
     * @param int $mainValue
     * @param array<string, int> $meta
     */
    protected function renderStatCard($title, $mainValue, array $meta)
    {
        echo '<div class="ztr-stat-card">';
        echo '<h4>' . $this->h($title) . '</h4>';
        echo '<div class="ztr-stat-main">' . (int)$mainValue . '</div>';
        echo '<div class="ztr-stat-meta">';
        foreach ($meta as $label => $value) {
            echo '<span><strong>' . (int)$value . '</strong> ' . $this->h($label) . '</span>';
        }
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<int, array<string, mixed>> $zonesByType
     * @param array<int, array<string, mixed>> $rulesByTarget
     * @param array<int, array<string, mixed>> $membersByRole
     */
    protected function renderAggregations(array $zonesByType, array $rulesByTarget, array $membersByRole)
    {
        echo '<div class="ztr-summary-grid">';

        echo '<div class="ztr-summary-panel">';
        echo '<h4>Zones by Type</h4>';
        echo '<div class="ztr-summary-body">';
        if (empty($zonesByType)) {
            echo '<div class="ztr-muted">No zone data available.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>Type</th><th>Total</th><th>Active</th></tr></thead><tbody>';
            foreach ($zonesByType as $row) {
                $type = $this->getDropdownLabel('ztr_zone_type_dom', (string)$row['zone_type']);
                echo '<tr>';
                echo '<td>' . $this->h($type) . '</td>';
                echo '<td>' . (int)$row['total_count'] . '</td>';
                echo '<td>' . (int)$row['active_count'] . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="ztr-summary-panel">';
        echo '<h4>Rules by Target Module</h4>';
        echo '<div class="ztr-summary-body">';
        if (empty($rulesByTarget)) {
            echo '<div class="ztr-muted">No rule data available.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>Target</th><th>Total</th><th>Active</th></tr></thead><tbody>';
            foreach ($rulesByTarget as $row) {
                $target = $this->getDropdownLabel('ztr_rule_target_module_dom', (string)$row['target_module']);
                echo '<tr>';
                echo '<td>' . $this->h($target) . '</td>';
                echo '<td>' . (int)$row['total_count'] . '</td>';
                echo '<td>' . (int)$row['active_count'] . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="ztr-summary-panel">';
        echo '<h4>Members by Role</h4>';
        echo '<div class="ztr-summary-body">';
        if (empty($membersByRole)) {
            echo '<div class="ztr-muted">No member data available.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>Role</th><th>Total</th><th>Active</th></tr></thead><tbody>';
            foreach ($membersByRole as $row) {
                $role = $this->getDropdownLabel('ztr_zone_member_role_dom', (string)$row['role_in_zone']);
                echo '<tr>';
                echo '<td>' . $this->h($role) . '</td>';
                echo '<td>' . (int)$row['total_count'] . '</td>';
                echo '<td>' . (int)$row['active_count'] . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '</div>';
    }

    /**
     * @param array<int, array<string, mixed>> $latestRules
     * @param array<int, array<string, mixed>> $latestMembers
     */
    protected function renderLatestTables(array $latestRules, array $latestMembers)
    {
        echo '<div class="ztr-latest-grid">';

        echo '<div class="ztr-latest-panel">';
        echo '<h4>Recently Updated Rules</h4>';
        echo '<div class="ztr-latest-body">';
        if (empty($latestRules)) {
            echo '<div class="ztr-muted">No assignment rules found.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>Name</th><th>Zone</th><th>Target</th><th>Country</th><th>Postal Mode</th><th>Priority</th><th>Active</th><th>Modified</th></tr></thead><tbody>';
            foreach ($latestRules as $row) {
                $target = $this->getDropdownLabel('ztr_rule_target_module_dom', (string)$row['target_module']);
                $postalMode = $this->getDropdownLabel('ztr_postal_rule_type_dom', (string)$row['postal_rule_type']);
                echo '<tr>';
                echo '<td><a href="index.php?module=ZTR_AssignmentRules&action=DetailView&record=' . $this->h($row['id']) . '">' . $this->h($row['name']) . '</a></td>';
                echo '<td>' . $this->h($row['zone_name']) . '</td>';
                echo '<td>' . $this->h($target) . '</td>';
                echo '<td>' . $this->h($row['country_code']) . '</td>';
                echo '<td>' . $this->h($postalMode) . '</td>';
                echo '<td>' . (int)$row['priority'] . '</td>';
                echo '<td>' . (!empty($row['is_active']) ? 'Yes' : 'No') . '</td>';
                echo '<td>' . $this->h($row['date_modified']) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="ztr-latest-panel">';
        echo '<h4>Recently Updated Zone Members</h4>';
        echo '<div class="ztr-latest-body">';
        if (empty($latestMembers)) {
            echo '<div class="ztr-muted">No zone members found.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>User</th><th>Zone</th><th>Role</th><th>Primary</th><th>Active</th><th>Modified</th></tr></thead><tbody>';
            foreach ($latestMembers as $row) {
                $role = $this->getDropdownLabel('ztr_zone_member_role_dom', (string)$row['role_in_zone']);
                echo '<tr>';
                echo '<td><a href="index.php?module=ZTR_ZoneMembers&action=DetailView&record=' . $this->h($row['id']) . '">' . $this->h($row['user_name']) . '</a></td>';
                echo '<td>' . $this->h($row['zone_name']) . '</td>';
                echo '<td>' . $this->h($role) . '</td>';
                echo '<td>' . (!empty($row['is_primary']) ? 'Yes' : 'No') . '</td>';
                echo '<td>' . (!empty($row['active']) ? 'Yes' : 'No') . '</td>';
                echo '<td>' . $this->h($row['date_modified']) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '</div>';
    }

    /**
     * @param array<int, array<string, mixed>> $zones
     */
    protected function renderOverviewTable(array $zones)
    {
        global $mod_strings;

        echo '<div class="ztr-overview-section">Zone Drilldown</div>';

        if (empty($zones)) {
            echo '<div class="alert alert-info">No zones found. Create zones first in the Zones module.</div>';
            return;
        }

        echo '<table class="list view table table-striped table-hover ztr-overview-table">';
        echo '<thead><tr>';
        echo '<th>Zone</th>';
        echo '<th>Code</th>';
        echo '<th>Market</th>';
        echo '<th>Area</th>';
        echo '<th>Type</th>';
        echo '<th>Country</th>';
        echo '<th>Region</th>';
        echo '<th>Time Zone</th>';
        echo '<th>Rules</th>';
        echo '<th>Members</th>';
        echo '<th>Leads</th>';
        echo '<th>Accounts</th>';
        echo '<th>Opportunities</th>';
        echo '<th>Status</th>';
        echo '<th>Actions</th>';
        echo '</tr></thead><tbody>';

        foreach ($zones as $zone) {
            $zoneId = (string)$zone['id'];
            $type = $this->getDropdownLabel('ztr_zone_type_dom', (string)$zone['zone_type']);
            $statusClass = !empty($zone['active']) ? 'ztr-pill ztr-pill-ok' : 'ztr-pill ztr-pill-off';
            $statusText = !empty($zone['active']) ? 'Active' : 'Inactive';
            $expandText = isset($mod_strings['LBL_EXPAND']) ? $mod_strings['LBL_EXPAND'] : 'Expand';
            $collapseText = isset($mod_strings['LBL_COLLAPSE']) ? $mod_strings['LBL_COLLAPSE'] : 'Collapse';

            echo '<tr>';
            echo '<td><a href="index.php?module=ZTR_Zones&action=DetailView&record=' . $this->h($zoneId) . '">' . $this->h($zone['name']) . '</a></td>';
            echo '<td class="ztr-mono">' . $this->h($zone['code']) . '</td>';
            echo '<td>' . $this->h($zone['market_name']) . '</td>';
            echo '<td>' . $this->h($zone['area_name']) . '</td>';
            echo '<td>' . $this->h($type) . '</td>';
            echo '<td>' . $this->h($zone['country_code']) . '</td>';
            echo '<td>' . $this->h($zone['region_code']) . '</td>';
            echo '<td>' . $this->h($zone['timezone']) . '</td>';
            echo '<td>' . (int)$zone['rules_count'] . '</td>';
            echo '<td>' . (int)$zone['members_count'] . '</td>';
            echo '<td>' . (int)$zone['leads_count'] . '</td>';
            echo '<td>' . (int)$zone['accounts_count'] . '</td>';
            echo '<td>' . (int)$zone['opportunities_count'] . '</td>';
            echo '<td><span class="' . $statusClass . '">' . $statusText . '</span></td>';
            echo '<td><button type="button" class="btn btn-xs btn-default" data-expand-text="' . $this->h($expandText) . '" data-collapse-text="' . $this->h($collapseText) . '" onclick="ztrToggleZoneDetails(\'' . $this->h($zoneId) . '\', this)">' . $this->h($expandText) . '</button></td>';
            echo '</tr>';

            echo '<tr id="ztr-zone-details-' . $this->h($zoneId) . '" class="ztr-zone-details-row" style="display:none;">';
            echo '<td colspan="15">';
            $this->renderZonePanels($zoneId);
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    protected function renderZonePanels($zoneId)
    {
        $rules = $this->fetchRulesByZone($zoneId);
        $members = $this->fetchMembersByZone($zoneId);
        $leads = $this->fetchRecentLeads($zoneId);
        $accounts = $this->fetchRecentByName('Accounts', 'accounts', $zoneId);
        $opportunities = $this->fetchRecentByName('Opportunities', 'opportunities', $zoneId);

        echo '<div class="ztr-zone-panels">';

        echo '<div class="ztr-zone-panel">';
        echo '<h4>Assignment Rules</h4>';
        echo '<div class="ztr-zone-panel-body">';
        if (empty($rules)) {
            echo '<div class="text-muted">No assignment rules for this zone.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>Name</th><th>Target</th><th>Condition</th><th>Priority</th><th>Active</th></tr></thead><tbody>';
            foreach ($rules as $rule) {
                $condition = $this->buildRuleCondition($rule);
                echo '<tr>';
                echo '<td><a href="index.php?module=ZTR_AssignmentRules&action=DetailView&record=' . $this->h($rule['id']) . '">' . $this->h($rule['name']) . '</a></td>';
                echo '<td>' . $this->h($rule['target_module']) . '</td>';
                echo '<td class="ztr-mono">' . $this->h($condition) . '</td>';
                echo '<td>' . (int)$rule['priority'] . '</td>';
                echo '<td>' . (!empty($rule['is_active']) ? 'Yes' : 'No') . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="ztr-zone-panel">';
        echo '<h4>Zone Members</h4>';
        echo '<div class="ztr-zone-panel-body">';
        if (empty($members)) {
            echo '<div class="text-muted">No zone members for this zone.</div>';
        } else {
            echo '<table class="table table-condensed">';
            echo '<thead><tr><th>User</th><th>Role</th><th>Shift</th><th>Primary</th><th>Active</th></tr></thead><tbody>';
            foreach ($members as $member) {
                $shift = trim($member['work_start_time'] . ' - ' . $member['work_end_time']);
                $role = $this->getDropdownLabel('ztr_zone_member_role_dom', (string)$member['role_in_zone']);
                echo '<tr>';
                echo '<td><a href="index.php?module=ZTR_ZoneMembers&action=DetailView&record=' . $this->h($member['id']) . '">' . $this->h($member['user_name']) . '</a></td>';
                echo '<td>' . $this->h($role) . '</td>';
                echo '<td class="ztr-mono">' . $this->h($shift === '-' ? '' : $shift) . '</td>';
                echo '<td>' . (!empty($member['is_primary']) ? 'Yes' : 'No') . '</td>';
                echo '<td>' . (!empty($member['active']) ? 'Yes' : 'No') . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div></div>';

        echo '<div class="ztr-zone-panel">';
        echo '<h4>Attributed Records (Recent)</h4>';
        echo '<div class="ztr-zone-panel-body">';
        $this->renderRecordBlock('Leads', $leads, 'Leads');
        $this->renderRecordBlock('Accounts', $accounts, 'Accounts');
        $this->renderRecordBlock('Opportunities', $opportunities, 'Opportunities');
        echo '</div></div>';

        echo '</div>';
    }

    /**
     * @param string $title
     * @param array<int, array<string, mixed>> $rows
     * @param string $module
     */
    protected function renderRecordBlock($title, array $rows, $module)
    {
        echo '<div style="margin-bottom:12px;">';
        echo '<strong>' . $this->h($title) . '</strong>';
        if (empty($rows)) {
            echo '<div class="text-muted">No attributed records.</div>';
            echo '</div>';
            return;
        }

        echo '<table class="table table-condensed" style="margin-top:6px;">';
        echo '<thead><tr><th>Name</th><th>Modified</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td><a href="index.php?module=' . $this->h($module) . '&action=DetailView&record=' . $this->h($row['id']) . '">' . $this->h($row['name']) . '</a></td>';
            echo '<td>' . $this->h($row['date_modified']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchZones()
    {
        if (!$this->isTableAvailable('ztr_zones')) {
            return array();
        }

        $rulesExpr = $this->isTableAvailable('ztr_assignment_rules')
            ? '(SELECT COUNT(1) FROM ztr_assignment_rules r WHERE r.deleted = 0 AND r.zone_id = z.id)'
            : '0';
        $membersExpr = $this->isTableAvailable('ztr_zone_members')
            ? '(SELECT COUNT(1) FROM ztr_zone_members m WHERE m.deleted = 0 AND m.zone_id = z.id)'
            : '0';
        $leadsExpr = $this->isTableAvailable('leads')
            ? '(SELECT COUNT(1) FROM leads l WHERE l.deleted = 0 AND l.ztr_zone_id = z.id)'
            : '0';
        $accountsExpr = $this->isTableAvailable('accounts')
            ? '(SELECT COUNT(1) FROM accounts a WHERE a.deleted = 0 AND a.ztr_zone_id = z.id)'
            : '0';
        $oppsExpr = $this->isTableAvailable('opportunities')
            ? '(SELECT COUNT(1) FROM opportunities o WHERE o.deleted = 0 AND o.ztr_zone_id = z.id)'
            : '0';

                $sql = "SELECT
                    z.id,
                    z.name,
                    z.code,
                    z.zone_type,
                    z.market_name,
                    z.area_name,
                    z.country_code,
                    z.region_code,
                    z.timezone,
                    z.active,
                    COALESCE({$rulesExpr}, 0) AS rules_count,
                    COALESCE({$membersExpr}, 0) AS members_count,
                    COALESCE({$leadsExpr}, 0) AS leads_count,
                    COALESCE({$accountsExpr}, 0) AS accounts_count,
                    COALESCE({$oppsExpr}, 0) AS opportunities_count
                FROM ztr_zones z
                WHERE z.deleted = 0
                ORDER BY z.name ASC";

        return $this->queryRows($sql);
    }

    /**
     * @param string $zoneId
     * @return array<int, array<string, mixed>>
     */
    protected function fetchRulesByZone($zoneId)
    {
        if (!$this->isTableAvailable('ztr_assignment_rules')) {
            return array();
        }

        $db = $this->db();
        $zoneIdQuoted = $db->quoted($zoneId);
        $sql = "SELECT
                    id,
                    name,
                    target_module,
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
                    priority,
                    is_active
                FROM ztr_assignment_rules
                WHERE deleted = 0
                  AND zone_id = {$zoneIdQuoted}
                ORDER BY is_active DESC, priority ASC, date_modified DESC";

        return $this->queryRows($sql);
    }

    /**
     * @param array<string, mixed> $rule
     * @return string
     */
    protected function buildRuleCondition(array $rule)
    {
        $country = isset($rule['country_code']) ? trim((string)$rule['country_code']) : '';
        $postalType = isset($rule['postal_rule_type']) ? strtolower(trim((string)$rule['postal_rule_type'])) : '';

        if ($country !== '' || $postalType !== '') {
            $parts = array();
            if ($country !== '') {
                $parts[] = 'country=' . $country;
            }

            if ($postalType === 'exact' && !empty($rule['postal_code_exact'])) {
                $parts[] = 'postal=' . $rule['postal_code_exact'];
            } elseif ($postalType === 'range' && !empty($rule['postal_code_from']) && !empty($rule['postal_code_to'])) {
                $parts[] = 'postal=' . $rule['postal_code_from'] . '-' . $rule['postal_code_to'];
            } elseif ($postalType === 'prefix' && !empty($rule['postal_code_prefix'])) {
                $parts[] = 'postal^=' . $rule['postal_code_prefix'];
            } elseif ($postalType === 'pattern' && !empty($rule['postal_code_pattern'])) {
                $parts[] = 'postal~' . $rule['postal_code_pattern'];
            } elseif ($postalType === 'any' || $postalType === '') {
                $parts[] = 'postal=*';
            }

            return implode('; ', $parts);
        }

        $field = isset($rule['field_name']) ? trim((string)$rule['field_name']) : '';
        $operator = isset($rule['operator']) ? trim((string)$rule['operator']) : '';
        $match = isset($rule['match_value']) ? trim((string)$rule['match_value']) : '';
        return trim($field . ' ' . $operator . ' ' . $match);
    }

    /**
     * @param string $zoneId
     * @return array<int, array<string, mixed>>
     */
    protected function fetchMembersByZone($zoneId)
    {
        if (!$this->isTableAvailable('ztr_zone_members')) {
            return array();
        }

        $db = $this->db();
        $zoneIdQuoted = $db->quoted($zoneId);
        $sql = "SELECT
                    m.id,
                    m.user_id,
                    u.user_name,
                    m.role_in_zone,
                    m.work_start_time,
                    m.work_end_time,
                    m.is_primary,
                    m.active
                FROM ztr_zone_members m
                LEFT JOIN users u ON u.id = m.user_id AND u.deleted = 0
                WHERE m.deleted = 0
                  AND m.zone_id = {$zoneIdQuoted}
                ORDER BY m.is_primary DESC, m.active DESC, u.user_name ASC";

        return $this->queryRows($sql);
    }

    /**
     * @param string $zoneId
     * @return array<int, array<string, mixed>>
     */
    protected function fetchRecentLeads($zoneId)
    {
        if (!$this->isTableAvailable('leads')) {
            return array();
        }

        $db = $this->db();
        $zoneIdQuoted = $db->quoted($zoneId);
        $sql = "SELECT
                    id,
                    first_name,
                    last_name,
                    date_modified
                FROM leads
                WHERE deleted = 0
                  AND ztr_zone_id = {$zoneIdQuoted}
                ORDER BY date_modified DESC
                LIMIT 5";

        $result = $db->query($sql);
        $rows = array();
        while ($row = $db->fetchByAssoc($result)) {
            $name = trim(((string)$row['first_name']) . ' ' . ((string)$row['last_name']));
            if ($name === '') {
                $name = '(no name)';
            }
            $rows[] = array(
                'id' => $row['id'],
                'name' => $name,
                'date_modified' => $row['date_modified'],
            );
        }

        return $rows;
    }

    /**
     * @param string $module
     * @param string $table
     * @param string $zoneId
     * @return array<int, array<string, mixed>>
     */
    protected function fetchRecentByName($module, $table, $zoneId)
    {
        if (!$this->isTableAvailable($table)) {
            return array();
        }

        $db = $this->db();
        $zoneIdQuoted = $db->quoted($zoneId);
        $sql = "SELECT
                    id,
                    name,
                    date_modified
                FROM {$table}
                WHERE deleted = 0
                  AND ztr_zone_id = {$zoneIdQuoted}
                ORDER BY date_modified DESC
                LIMIT 5";

        $rows = $this->queryRows($sql);
        $normalized = array();
        foreach ($rows as $row) {
            $normalized[] = array(
                'id' => $row['id'],
                'name' => $row['name'] !== '' ? $row['name'] : '(no name)',
                'date_modified' => $row['date_modified'],
            );
        }

        return $normalized;
    }

    /**
     * @param string $table
     * @return bool
     */
    protected function isTableAvailable($table)
    {
        if (isset($this->tableExists[$table])) {
            return $this->tableExists[$table];
        }

        $db = $this->db();
        if (method_exists($db, 'tableExists')) {
            $this->tableExists[$table] = (bool)$db->tableExists($table);
            return $this->tableExists[$table];
        }

        $tableQuoted = $db->quoted($table);
        $result = $db->query("SHOW TABLES LIKE {$tableQuoted}");
        $this->tableExists[$table] = (bool)$db->fetchByAssoc($result);

        return $this->tableExists[$table];
    }

    /**
     * @return array<string, int>
     */
    protected function fetchGlobalStats()
    {
        $stats = array(
            'zones_total' => 0,
            'zones_active' => 0,
            'zones_inactive' => 0,
            'rules_total' => 0,
            'rules_active' => 0,
            'rules_inactive' => 0,
            'members_total' => 0,
            'members_active' => 0,
            'members_primary' => 0,
            'zones_without_rules' => 0,
            'zones_without_members' => 0,
            'zones_configured' => 0,
            'zones_needing_attention' => 0,
        );

        $db = $this->db();
        $zonesAvailable = $this->isTableAvailable('ztr_zones');
        $rulesAvailable = $this->isTableAvailable('ztr_assignment_rules');
        $membersAvailable = $this->isTableAvailable('ztr_zone_members');

        if ($zonesAvailable) {
            $stats['zones_total'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_zones WHERE deleted = 0");
            $stats['zones_active'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_zones WHERE deleted = 0 AND active = 1");
            $stats['zones_inactive'] = max(0, $stats['zones_total'] - $stats['zones_active']);

            if ($rulesAvailable) {
                $stats['zones_without_rules'] = (int)$db->getOne(
                    "SELECT COUNT(1)
                     FROM ztr_zones z
                     WHERE z.deleted = 0
                       AND NOT EXISTS (
                           SELECT 1
                           FROM ztr_assignment_rules r
                           WHERE r.deleted = 0
                             AND r.zone_id = z.id
                       )"
                );
            } else {
                $stats['zones_without_rules'] = $stats['zones_total'];
            }

            if ($membersAvailable) {
                $stats['zones_without_members'] = (int)$db->getOne(
                    "SELECT COUNT(1)
                     FROM ztr_zones z
                     WHERE z.deleted = 0
                       AND NOT EXISTS (
                           SELECT 1
                           FROM ztr_zone_members m
                           WHERE m.deleted = 0
                             AND m.zone_id = z.id
                       )"
                );
            } else {
                $stats['zones_without_members'] = $stats['zones_total'];
            }

            if ($rulesAvailable && $membersAvailable) {
                $stats['zones_configured'] = (int)$db->getOne(
                    "SELECT COUNT(1)
                     FROM ztr_zones z
                     WHERE z.deleted = 0
                       AND EXISTS (
                           SELECT 1
                           FROM ztr_assignment_rules r
                           WHERE r.deleted = 0
                             AND r.zone_id = z.id
                       )
                       AND EXISTS (
                           SELECT 1
                           FROM ztr_zone_members m
                           WHERE m.deleted = 0
                             AND m.zone_id = z.id
                       )"
                );
            }

            $stats['zones_needing_attention'] = max(0, $stats['zones_total'] - $stats['zones_configured']);
        }

        if ($rulesAvailable) {
            $stats['rules_total'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_assignment_rules WHERE deleted = 0");
            $stats['rules_active'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_assignment_rules WHERE deleted = 0 AND is_active = 1");
            $stats['rules_inactive'] = max(0, $stats['rules_total'] - $stats['rules_active']);
        }

        if ($membersAvailable) {
            $stats['members_total'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_zone_members WHERE deleted = 0");
            $stats['members_active'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_zone_members WHERE deleted = 0 AND active = 1");
            $stats['members_primary'] = (int)$db->getOne("SELECT COUNT(1) FROM ztr_zone_members WHERE deleted = 0 AND is_primary = 1");
        }

        return $stats;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchZonesByType()
    {
        if (!$this->isTableAvailable('ztr_zones')) {
            return array();
        }

        $sql = "SELECT
                    zone_type,
                    COUNT(1) AS total_count,
                    SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) AS active_count
                FROM ztr_zones
                WHERE deleted = 0
                GROUP BY zone_type
                ORDER BY zone_type ASC";

        return $this->queryRows($sql);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchRulesByTarget()
    {
        if (!$this->isTableAvailable('ztr_assignment_rules')) {
            return array();
        }

        $sql = "SELECT
                    target_module,
                    COUNT(1) AS total_count,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_count
                FROM ztr_assignment_rules
                WHERE deleted = 0
                GROUP BY target_module
                ORDER BY target_module ASC";

        return $this->queryRows($sql);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchMembersByRole()
    {
        if (!$this->isTableAvailable('ztr_zone_members')) {
            return array();
        }

        $sql = "SELECT
                    role_in_zone,
                    COUNT(1) AS total_count,
                    SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) AS active_count
                FROM ztr_zone_members
                WHERE deleted = 0
                GROUP BY role_in_zone
                ORDER BY role_in_zone ASC";

        return $this->queryRows($sql);
    }

    /**
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    protected function fetchLatestRules($limit)
    {
        if (!$this->isTableAvailable('ztr_assignment_rules')) {
            return array();
        }

        $limit = $this->normalizeLimit($limit, 8, 1, 50);
        $joinZones = $this->isTableAvailable('ztr_zones')
            ? 'LEFT JOIN ztr_zones z ON z.id = r.zone_id AND z.deleted = 0'
            : '';
        $zoneName = $this->isTableAvailable('ztr_zones')
            ? 'z.name AS zone_name'
            : "'' AS zone_name";

        $sql = "SELECT
                    r.id,
                    r.name,
                    r.target_module,
                    r.country_code,
                    r.postal_rule_type,
                    r.priority,
                    r.is_active,
                    r.date_modified,
                    {$zoneName}
                FROM ztr_assignment_rules r
                {$joinZones}
                WHERE r.deleted = 0
                ORDER BY r.date_modified DESC
                LIMIT {$limit}";

        return $this->queryRows($sql);
    }

    /**
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    protected function fetchLatestMembers($limit)
    {
        if (!$this->isTableAvailable('ztr_zone_members')) {
            return array();
        }

        $limit = $this->normalizeLimit($limit, 8, 1, 50);
        $joinZones = $this->isTableAvailable('ztr_zones')
            ? 'LEFT JOIN ztr_zones z ON z.id = m.zone_id AND z.deleted = 0'
            : '';
        $zoneName = $this->isTableAvailable('ztr_zones')
            ? 'z.name AS zone_name'
            : "'' AS zone_name";

        $sql = "SELECT
                    m.id,
                    m.role_in_zone,
                    m.is_primary,
                    m.active,
                    m.date_modified,
                    COALESCE(u.user_name, '') AS user_name,
                    {$zoneName}
                FROM ztr_zone_members m
                LEFT JOIN users u ON u.id = m.user_id AND u.deleted = 0
                {$joinZones}
                WHERE m.deleted = 0
                ORDER BY m.date_modified DESC
                LIMIT {$limit}";

        return $this->queryRows($sql);
    }

    /**
     * @param string $sql
     * @return array<int, array<string, mixed>>
     */
    protected function queryRows($sql)
    {
        $db = $this->db();
        $result = $db->query($sql);
        $rows = array();
        while ($row = $db->fetchByAssoc($result)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param mixed $value
     * @param int $default
     * @param int $min
     * @param int $max
     * @return int
     */
    protected function normalizeLimit($value, $default, $min, $max)
    {
        $limit = (int)$value;
        if ($limit < $min) {
            $limit = $default;
        }
        if ($limit > $max) {
            $limit = $max;
        }

        return $limit;
    }

    /**
     * @param string $dropdown
     * @param string $value
     * @return string
     */
    protected function getDropdownLabel($dropdown, $value)
    {
        global $app_list_strings;

        if (isset($app_list_strings[$dropdown][$value])) {
            return (string)$app_list_strings[$dropdown][$value];
        }

        return $value;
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
