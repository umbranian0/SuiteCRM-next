-- Enforce territory-based visibility by zone-specific security groups.
-- Idempotent and safe to rerun.

SET @now = UTC_TIMESTAMP();
SET @admin_id = (SELECT id FROM users WHERE user_name='admin' AND deleted=0 LIMIT 1);
SET @actor_id = COALESCE(@admin_id, '1');

-- 1) Ensure one security group per active zone (leaf level).
INSERT INTO securitygroups (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, noninheritable
)
SELECT
    UUID(),
    CONCAT('Zone :: ', COALESCE(NULLIF(z.code, ''), z.id), ' - ', z.name),
    @now,
    @now,
    @actor_id,
    @actor_id,
    CONCAT('Auto group for territory zone ', z.name),
    0,
    @actor_id,
    0
FROM ztr_zones z
WHERE z.deleted = 0
  AND z.active = 1
  AND z.zone_type = 'zone'
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups sg
      WHERE sg.deleted = 0
        AND sg.name = CONCAT('Zone :: ', COALESCE(NULLIF(z.code, ''), z.id), ' - ', z.name)
  );

DROP TEMPORARY TABLE IF EXISTS tmp_zone_group_map;
CREATE TEMPORARY TABLE tmp_zone_group_map AS
SELECT
    z.id AS zone_id,
    z.name AS zone_name,
    COALESCE(NULLIF(z.code, ''), z.id) AS zone_code,
    z.assigned_user_id AS zone_owner_id,
    sg.id AS group_id,
    sg.name AS group_name
FROM ztr_zones z
JOIN securitygroups sg
  ON sg.deleted = 0
 AND sg.name = CONCAT('Zone :: ', COALESCE(NULLIF(z.code, ''), z.id), ' - ', z.name)
WHERE z.deleted = 0
  AND z.active = 1
  AND z.zone_type = 'zone';

-- 2) Synchronize group membership from zone owner + active zone members.
UPDATE securitygroups_users su
JOIN tmp_zone_group_map m ON m.group_id = su.securitygroup_id
SET su.deleted = 1,
    su.date_modified = @now
WHERE su.deleted = 0;

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT
    UUID(),
    @now,
    0,
    m.group_id,
    m.zone_owner_id,
    1,
    0
FROM tmp_zone_group_map m
WHERE m.zone_owner_id IS NOT NULL
  AND m.zone_owner_id <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = m.group_id
        AND su.user_id = m.zone_owner_id
        AND su.deleted = 0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT
    UUID(),
    @now,
    0,
    m.group_id,
    zm.user_id,
    CASE WHEN zm.is_primary = 1 THEN 1 ELSE 0 END,
    0
FROM tmp_zone_group_map m
JOIN ztr_zone_members zm
  ON zm.zone_id = m.zone_id
 AND zm.deleted = 0
 AND zm.active = 1
WHERE zm.user_id IS NOT NULL
  AND zm.user_id <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = m.group_id
        AND su.user_id = zm.user_id
        AND su.deleted = 0
  );

-- 3) Reassign Accounts to zone groups.
UPDATE securitygroups_records sgr
JOIN accounts a
  ON a.id = sgr.record_id
 AND a.deleted = 0
 AND a.ztr_zone_id IS NOT NULL
 AND a.ztr_zone_id <> ''
LEFT JOIN securitygroups sg ON sg.id = sgr.securitygroup_id
SET sgr.deleted = 1,
    sgr.date_modified = @now,
    sgr.modified_user_id = @actor_id
WHERE sgr.deleted = 0
  AND sgr.module = 'Accounts'
  AND (
      sgr.securitygroup_id IN (SELECT group_id FROM tmp_zone_group_map)
      OR sg.name = 'Territory Europe Operators'
      OR sg.name = 'Front Office PT'
      OR sg.name = 'Back Office PT'
      OR sg.name = 'Field Operations PT'
      OR sg.name LIKE 'Zone :: %'
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT
    UUID(),
    m.group_id,
    a.id,
    'Accounts',
    @now,
    @actor_id,
    @actor_id,
    0
FROM accounts a
JOIN tmp_zone_group_map m ON m.zone_id = a.ztr_zone_id
WHERE a.deleted = 0
  AND a.ztr_zone_id IS NOT NULL
  AND a.ztr_zone_id <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_records sgr
      WHERE sgr.deleted = 0
        AND sgr.module = 'Accounts'
        AND sgr.record_id = a.id
        AND sgr.securitygroup_id = m.group_id
  );

-- 4) Reassign Leads to zone groups.
UPDATE securitygroups_records sgr
JOIN leads l
  ON l.id = sgr.record_id
 AND l.deleted = 0
 AND l.ztr_zone_id IS NOT NULL
 AND l.ztr_zone_id <> ''
LEFT JOIN securitygroups sg ON sg.id = sgr.securitygroup_id
SET sgr.deleted = 1,
    sgr.date_modified = @now,
    sgr.modified_user_id = @actor_id
WHERE sgr.deleted = 0
  AND sgr.module = 'Leads'
  AND (
      sgr.securitygroup_id IN (SELECT group_id FROM tmp_zone_group_map)
      OR sg.name = 'Territory Europe Operators'
      OR sg.name = 'Front Office PT'
      OR sg.name = 'Back Office PT'
      OR sg.name = 'Field Operations PT'
      OR sg.name LIKE 'Zone :: %'
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT
    UUID(),
    m.group_id,
    l.id,
    'Leads',
    @now,
    @actor_id,
    @actor_id,
    0
FROM leads l
JOIN tmp_zone_group_map m ON m.zone_id = l.ztr_zone_id
WHERE l.deleted = 0
  AND l.ztr_zone_id IS NOT NULL
  AND l.ztr_zone_id <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_records sgr
      WHERE sgr.deleted = 0
        AND sgr.module = 'Leads'
        AND sgr.record_id = l.id
        AND sgr.securitygroup_id = m.group_id
  );

-- 5) Reassign Opportunities to zone groups.
UPDATE securitygroups_records sgr
JOIN opportunities o
  ON o.id = sgr.record_id
 AND o.deleted = 0
 AND o.ztr_zone_id IS NOT NULL
 AND o.ztr_zone_id <> ''
LEFT JOIN securitygroups sg ON sg.id = sgr.securitygroup_id
SET sgr.deleted = 1,
    sgr.date_modified = @now,
    sgr.modified_user_id = @actor_id
WHERE sgr.deleted = 0
  AND sgr.module = 'Opportunities'
  AND (
      sgr.securitygroup_id IN (SELECT group_id FROM tmp_zone_group_map)
      OR sg.name = 'Territory Europe Operators'
      OR sg.name = 'Front Office PT'
      OR sg.name = 'Back Office PT'
      OR sg.name = 'Field Operations PT'
      OR sg.name LIKE 'Zone :: %'
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT
    UUID(),
    m.group_id,
    o.id,
    'Opportunities',
    @now,
    @actor_id,
    @actor_id,
    0
FROM opportunities o
JOIN tmp_zone_group_map m ON m.zone_id = o.ztr_zone_id
WHERE o.deleted = 0
  AND o.ztr_zone_id IS NOT NULL
  AND o.ztr_zone_id <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_records sgr
      WHERE sgr.deleted = 0
        AND sgr.module = 'Opportunities'
        AND sgr.record_id = o.id
        AND sgr.securitygroup_id = m.group_id
  );

-- 6) Reassign Contacts by related Account zone (with postal-rule fallback).
DROP TEMPORARY TABLE IF EXISTS tmp_contact_zone_map;
CREATE TEMPORARY TABLE tmp_contact_zone_map AS
SELECT
    c.id AS contact_id,
    MIN(a.ztr_zone_id) AS zone_id
FROM contacts c
JOIN accounts_contacts ac
  ON ac.contact_id = c.id
 AND ac.deleted = 0
JOIN accounts a
  ON a.id = ac.account_id
 AND a.deleted = 0
 AND a.ztr_zone_id IS NOT NULL
 AND a.ztr_zone_id <> ''
WHERE c.deleted = 0
GROUP BY c.id;

INSERT INTO tmp_contact_zone_map (contact_id, zone_id)
SELECT
    c.id AS contact_id,
    (
        SELECT r.zone_id
        FROM ztr_assignment_rules r
        WHERE r.deleted = 0
          AND r.is_active = 1
          AND r.target_module = 'Leads'
          AND r.field_name = 'primary_address_postalcode'
          AND r.operator = 'equals'
          AND REPLACE(UPPER(TRIM(r.match_value)), '-', '') = REPLACE(UPPER(TRIM(c.primary_address_postalcode)), '-', '')
        ORDER BY r.priority ASC, r.date_entered ASC
        LIMIT 1
    ) AS zone_id
FROM contacts c
JOIN securitygroups_records sgr
  ON sgr.record_id = c.id
 AND sgr.module = 'Contacts'
 AND sgr.deleted = 0
JOIN securitygroups sg
  ON sg.id = sgr.securitygroup_id
 AND sg.deleted = 0
 AND sg.name = 'Territory Europe Operators'
WHERE c.deleted = 0
  AND NOT EXISTS (
      SELECT 1
      FROM tmp_contact_zone_map x
      WHERE x.contact_id = c.id
  )
  AND EXISTS (
      SELECT 1
      FROM ztr_assignment_rules r2
      WHERE r2.deleted = 0
        AND r2.is_active = 1
        AND r2.target_module = 'Leads'
        AND r2.field_name = 'primary_address_postalcode'
        AND r2.operator = 'equals'
        AND REPLACE(UPPER(TRIM(r2.match_value)), '-', '') = REPLACE(UPPER(TRIM(c.primary_address_postalcode)), '-', '')
  )
  AND c.primary_address_postalcode IS NOT NULL
  AND c.primary_address_postalcode <> '';

UPDATE securitygroups_records sgr
JOIN tmp_contact_zone_map cz ON cz.contact_id = sgr.record_id
LEFT JOIN securitygroups sg ON sg.id = sgr.securitygroup_id
SET sgr.deleted = 1,
    sgr.date_modified = @now,
    sgr.modified_user_id = @actor_id
WHERE sgr.deleted = 0
  AND sgr.module = 'Contacts'
  AND (
      sgr.securitygroup_id IN (SELECT group_id FROM tmp_zone_group_map)
      OR sg.name = 'Territory Europe Operators'
      OR sg.name = 'Front Office PT'
      OR sg.name = 'Back Office PT'
      OR sg.name = 'Field Operations PT'
      OR sg.name LIKE 'Zone :: %'
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT
    UUID(),
    m.group_id,
    cz.contact_id,
    'Contacts',
    @now,
    @actor_id,
    @actor_id,
    0
FROM tmp_contact_zone_map cz
JOIN tmp_zone_group_map m ON m.zone_id = cz.zone_id
WHERE NOT EXISTS (
    SELECT 1
    FROM securitygroups_records sgr
    WHERE sgr.deleted = 0
      AND sgr.module = 'Contacts'
      AND sgr.record_id = cz.contact_id
      AND sgr.securitygroup_id = m.group_id
);

-- 7) Zone Members visible by their own zone group.
UPDATE securitygroups_records sgr
JOIN ztr_zone_members zm
  ON zm.id = sgr.record_id
 AND zm.deleted = 0
LEFT JOIN securitygroups sg ON sg.id = sgr.securitygroup_id
SET sgr.deleted = 1,
    sgr.date_modified = @now,
    sgr.modified_user_id = @actor_id
WHERE sgr.deleted = 0
  AND sgr.module = 'ZTR_ZoneMembers'
  AND (
      sgr.securitygroup_id IN (SELECT group_id FROM tmp_zone_group_map)
      OR sg.name = 'Territory Europe Operators'
      OR sg.name LIKE 'Zone :: %'
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT
    UUID(),
    m.group_id,
    zm.id,
    'ZTR_ZoneMembers',
    @now,
    @actor_id,
    @actor_id,
    0
FROM ztr_zone_members zm
JOIN tmp_zone_group_map m ON m.zone_id = zm.zone_id
WHERE zm.deleted = 0
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_records sgr
      WHERE sgr.deleted = 0
        AND sgr.module = 'ZTR_ZoneMembers'
        AND sgr.record_id = zm.id
        AND sgr.securitygroup_id = m.group_id
  );

SELECT
    'Territory visibility sync complete' AS status,
    (SELECT COUNT(*) FROM tmp_zone_group_map) AS zone_groups,
    (SELECT COUNT(*) FROM securitygroups_users su JOIN tmp_zone_group_map m ON m.group_id=su.securitygroup_id WHERE su.deleted=0) AS zone_group_users,
    (SELECT COUNT(*) FROM securitygroups_records sgr JOIN tmp_zone_group_map m ON m.group_id=sgr.securitygroup_id WHERE sgr.deleted=0 AND sgr.module='Leads') AS zone_leads,
    (SELECT COUNT(*) FROM securitygroups_records sgr JOIN tmp_zone_group_map m ON m.group_id=sgr.securitygroup_id WHERE sgr.deleted=0 AND sgr.module='Accounts') AS zone_accounts,
    (SELECT COUNT(*) FROM securitygroups_records sgr JOIN tmp_zone_group_map m ON m.group_id=sgr.securitygroup_id WHERE sgr.deleted=0 AND sgr.module='Contacts') AS zone_contacts,
    (SELECT COUNT(*) FROM securitygroups_records sgr JOIN tmp_zone_group_map m ON m.group_id=sgr.securitygroup_id WHERE sgr.deleted=0 AND sgr.module='Opportunities') AS zone_opportunities;
