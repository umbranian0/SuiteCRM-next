-- Force territory scope at ACL layer (group-level visibility).
-- Targets existing commercial roles.

SET @now = UTC_TIMESTAMP();

DROP TEMPORARY TABLE IF EXISTS tmp_target_roles;
CREATE TEMPORARY TABLE tmp_target_roles AS
SELECT id AS role_id, name AS role_name
FROM acl_roles
WHERE deleted = 0
  AND name IN ('Customer Manager','Customer Front Office Comercial','Customer Back Office Comercial');

DROP TEMPORARY TABLE IF EXISTS tmp_acl_targets;
CREATE TEMPORARY TABLE tmp_acl_targets (
    module_name VARCHAR(100) NOT NULL,
    action_name VARCHAR(100) NOT NULL,
    acl_value INT NOT NULL
);

INSERT INTO tmp_acl_targets (module_name, action_name, acl_value) VALUES
('Leads', 'access', 89),
('Leads', 'list', 80),
('Leads', 'view', 80),
('Leads', 'edit', 80),
('Leads', 'delete', 80),
('Leads', 'export', 80),
('Accounts', 'access', 89),
('Accounts', 'list', 80),
('Accounts', 'view', 80),
('Accounts', 'edit', 80),
('Accounts', 'delete', 80),
('Accounts', 'export', 80),
('Contacts', 'access', 89),
('Contacts', 'list', 80),
('Contacts', 'view', 80),
('Contacts', 'edit', 80),
('Contacts', 'delete', 80),
('Contacts', 'export', 80),
('Opportunities', 'access', 89),
('Opportunities', 'list', 80),
('Opportunities', 'view', 80),
('Opportunities', 'edit', 80),
('Opportunities', 'delete', 80),
('Opportunities', 'export', 80);

-- Update existing ACL role action rows.
UPDATE acl_roles_actions ara
JOIN tmp_target_roles tr ON tr.role_id = ara.role_id
JOIN acl_actions aa
  ON aa.id = ara.action_id
 AND aa.deleted = 0
JOIN tmp_acl_targets t
  ON t.module_name = aa.category
 AND t.action_name = aa.name
SET ara.access_override = t.acl_value,
    ara.deleted = 0,
    ara.date_modified = @now
WHERE ara.deleted = 0;

-- Insert missing ACL rows if any.
INSERT INTO acl_roles_actions (id, role_id, action_id, access_override, date_modified, deleted)
SELECT
    UUID(),
    tr.role_id,
    aa.id,
    t.acl_value,
    @now,
    0
FROM tmp_target_roles tr
JOIN tmp_acl_targets t
JOIN acl_actions aa
  ON aa.deleted = 0
 AND aa.category = t.module_name
 AND aa.name = t.action_name
LEFT JOIN acl_roles_actions ara
  ON ara.role_id = tr.role_id
 AND ara.action_id = aa.id
 AND ara.deleted = 0
WHERE ara.id IS NULL;

SELECT 'ACL scope updated' AS status,
       (SELECT COUNT(*) FROM tmp_target_roles) AS roles_affected,
       (SELECT COUNT(*)
        FROM acl_roles_actions ara
        JOIN tmp_target_roles tr ON tr.role_id = ara.role_id
        JOIN acl_actions aa ON aa.id = ara.action_id AND aa.deleted = 0
        JOIN tmp_acl_targets t ON t.module_name = aa.category AND t.action_name = aa.name
        WHERE ara.deleted = 0 AND ara.access_override = t.acl_value) AS acl_rows_matched;
