-- Create role users and memberships (idempotent)
SET @now = UTC_TIMESTAMP();
SET @admin_id = (SELECT id FROM users WHERE user_name='admin' AND deleted=0 LIMIT 1);
SET @actor_id = COALESCE(@admin_id, '1');
SET @pwd_hash = '$2y$10$.Oy0JyLl8.RoTAW9OXi99OV939JHO4qZLheSoRdev200JDXzv97e6'; -- ChangeMe123!

SET @sg_front = (SELECT id FROM securitygroups WHERE name='Front Office PT' AND deleted=0 LIMIT 1);
SET @sg_back = (SELECT id FROM securitygroups WHERE name='Back Office PT' AND deleted=0 LIMIT 1);
SET @sg_territory = (SELECT id FROM securitygroups WHERE name='Territory Europe Operators' AND deleted=0 LIMIT 1);
SET @sg_field_ops = COALESCE((SELECT id FROM securitygroups WHERE name='Field Operations PT' AND deleted=0 LIMIT 1), '5c10c7f7-8b30-4b7f-9f03-000000082001');

INSERT INTO securitygroups (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, noninheritable
)
SELECT
    @sg_field_ops,
    'Field Operations PT',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Field team managers access group',
    0,
    @actor_id,
    0
WHERE NOT EXISTS (
    SELECT 1 FROM securitygroups sg WHERE sg.id = @sg_field_ops AND sg.deleted = 0
);

SET @u_fo_manager = COALESCE((SELECT id FROM users WHERE user_name='front_office_manager' AND deleted=0 LIMIT 1), '5c10c7f7-8b30-4b7f-9f03-000000081001');
SET @u_bo_manager = COALESCE((SELECT id FROM users WHERE user_name='back_office_manager' AND deleted=0 LIMIT 1), '5c10c7f7-8b30-4b7f-9f03-000000081002');
SET @u_field_manager = COALESCE((SELECT id FROM users WHERE user_name='field_manager' AND deleted=0 LIMIT 1), '5c10c7f7-8b30-4b7f-9f03-000000081003');
SET @u_fo_account_manager = COALESCE((SELECT id FROM users WHERE user_name='front_office_account_manager' AND deleted=0 LIMIT 1), '5c10c7f7-8b30-4b7f-9f03-000000081004');

INSERT INTO users (
    id, user_name, user_hash, system_generated_password, pwd_last_changed,
    sugar_login, first_name, last_name, is_admin, external_auth_only,
    receive_notifications, description, date_entered, date_modified, modified_user_id,
    created_by, title, department, status, address_country, deleted,
    portal_only, show_on_employees, employee_status
) VALUES
(
    @u_fo_manager,
    'front_office_manager',
    @pwd_hash,
    0,
    @now,
    1,
    'Front Office',
    'Manager',
    0,
    0,
    1,
    'Auto-created role user',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Front Office Manager',
    'Front Office',
    'Active',
    'Portugal',
    0,
    0,
    1,
    'Active'
),
(
    @u_bo_manager,
    'back_office_manager',
    @pwd_hash,
    0,
    @now,
    1,
    'Back Office',
    'Manager',
    0,
    0,
    1,
    'Auto-created role user',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Back Office Manager',
    'Back Office',
    'Active',
    'Portugal',
    0,
    0,
    1,
    'Active'
),
(
    @u_field_manager,
    'field_manager',
    @pwd_hash,
    0,
    @now,
    1,
    'Field',
    'Manager',
    0,
    0,
    1,
    'Auto-created role user',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Field Manager',
    'Field Operations',
    'Active',
    'Portugal',
    0,
    0,
    1,
    'Active'
),
(
    @u_fo_account_manager,
    'front_office_account_manager',
    @pwd_hash,
    0,
    @now,
    1,
    'Front Office',
    'Account Manager',
    0,
    0,
    1,
    'Auto-created role user',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Front Office Account Manager',
    'Front Office',
    'Active',
    'Portugal',
    0,
    0,
    1,
    'Active'
)
ON DUPLICATE KEY UPDATE
    user_hash = VALUES(user_hash),
    system_generated_password = VALUES(system_generated_password),
    pwd_last_changed = VALUES(pwd_last_changed),
    sugar_login = VALUES(sugar_login),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    is_admin = VALUES(is_admin),
    external_auth_only = VALUES(external_auth_only),
    receive_notifications = VALUES(receive_notifications),
    description = VALUES(description),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    created_by = VALUES(created_by),
    title = VALUES(title),
    department = VALUES(department),
    status = VALUES(status),
    address_country = VALUES(address_country),
    deleted = VALUES(deleted),
    portal_only = VALUES(portal_only),
    show_on_employees = VALUES(show_on_employees),
    employee_status = VALUES(employee_status);

-- Security group memberships
INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_front, @u_fo_manager, 1, 0
WHERE @sg_front IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_front AND su.user_id=@u_fo_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_back, @u_bo_manager, 1, 0
WHERE @sg_back IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_back AND su.user_id=@u_bo_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_field_ops, @u_field_manager, 1, 0
WHERE @sg_field_ops IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_field_ops AND su.user_id=@u_field_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_front, @u_fo_account_manager, 1, 0
WHERE @sg_front IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_front AND su.user_id=@u_fo_account_manager AND su.deleted=0
  );

-- Also add all new users to the territory operators group
INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_fo_manager, 0, 0
WHERE @sg_territory IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_territory AND su.user_id=@u_fo_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_bo_manager, 0, 0
WHERE @sg_territory IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_territory AND su.user_id=@u_bo_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_field_manager, 0, 0
WHERE @sg_territory IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_territory AND su.user_id=@u_field_manager AND su.deleted=0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_fo_account_manager, 0, 0
WHERE @sg_territory IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM securitygroups_users su
    WHERE su.securitygroup_id=@sg_territory AND su.user_id=@u_fo_account_manager AND su.deleted=0
  );

-- ACL role assignments
SET @role_customer_manager = (SELECT id FROM acl_roles WHERE name='Customer Manager' AND deleted=0 LIMIT 1);
SET @role_back_office = (SELECT id FROM acl_roles WHERE name='Customer Back Office Comercial' AND deleted=0 LIMIT 1);
SET @role_front_office = (SELECT id FROM acl_roles WHERE name='Customer Front Office Comercial' AND deleted=0 LIMIT 1);

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_customer_manager, @u_fo_manager, @now, 0
WHERE @role_customer_manager IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_customer_manager AND aru.user_id=@u_fo_manager AND aru.deleted=0
  );

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_customer_manager, @u_bo_manager, @now, 0
WHERE @role_customer_manager IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_customer_manager AND aru.user_id=@u_bo_manager AND aru.deleted=0
  );

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_customer_manager, @u_field_manager, @now, 0
WHERE @role_customer_manager IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_customer_manager AND aru.user_id=@u_field_manager AND aru.deleted=0
  );

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_front_office, @u_fo_account_manager, @now, 0
WHERE @role_front_office IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_front_office AND aru.user_id=@u_fo_account_manager AND aru.deleted=0
  );

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_back_office, @u_bo_manager, @now, 0
WHERE @role_back_office IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_back_office AND aru.user_id=@u_bo_manager AND aru.deleted=0
  );

INSERT INTO acl_roles_users (id, role_id, user_id, date_modified, deleted)
SELECT UUID(), @role_front_office, @u_fo_manager, @now, 0
WHERE @role_front_office IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM acl_roles_users aru
    WHERE aru.role_id=@role_front_office AND aru.user_id=@u_fo_manager AND aru.deleted=0
  );

SELECT 'Users seeded' AS status,
       @u_fo_manager AS front_office_manager_id,
       @u_bo_manager AS back_office_manager_id,
       @u_field_manager AS field_manager_id,
       @u_fo_account_manager AS front_office_account_manager_id,
       @sg_field_ops AS field_ops_group_id;
