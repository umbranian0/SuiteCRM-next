-- Seed Zone Members for territory test users (idempotent)
SET @now = UTC_TIMESTAMP();
SET @admin_id = (SELECT id FROM users WHERE user_name='admin' AND deleted=0 LIMIT 1);
SET @actor_id = COALESCE(@admin_id, '1');

SET @u_fom = (SELECT id FROM users WHERE user_name='front_office_manager' AND deleted=0 LIMIT 1);
SET @u_bom = (SELECT id FROM users WHERE user_name='back_office_manager' AND deleted=0 LIMIT 1);
SET @u_fm = (SELECT id FROM users WHERE user_name='field_manager' AND deleted=0 LIMIT 1);
SET @u_foam = (SELECT id FROM users WHERE user_name='front_office_account_manager' AND deleted=0 LIMIT 1);
SET @u_es_rep = (SELECT id FROM users WHERE user_name='comercail2' AND deleted=0 LIMIT 1);
SET @u_pt_dir = (SELECT id FROM users WHERE user_name='comercial_director_pt' AND deleted=0 LIMIT 1);

SET @z_pt_lis = '5c10c7f7-8b30-4b7f-9f03-000000062011';
SET @z_pt_prt = '5c10c7f7-8b30-4b7f-9f03-000000062012';
SET @z_es_mad = '5c10c7f7-8b30-4b7f-9f03-000000062013';
SET @z_es_bcn = '5c10c7f7-8b30-4b7f-9f03-000000062014';
SET @z_fr_par = '5c10c7f7-8b30-4b7f-9f03-000000062015';
SET @z_fr_lyo = '5c10c7f7-8b30-4b7f-9f03-000000062016';
SET @z_de_ber = '5c10c7f7-8b30-4b7f-9f03-000000062017';

DROP TEMPORARY TABLE IF EXISTS tmp_ztr_zone_members_seed;
CREATE TEMPORARY TABLE tmp_ztr_zone_members_seed (
    id CHAR(36) NOT NULL,
    member_name VARCHAR(255) NOT NULL,
    zone_id CHAR(36) NOT NULL,
    user_id CHAR(36) NULL,
    role_in_zone VARCHAR(100) NOT NULL,
    is_primary TINYINT(1) NOT NULL,
    work_start VARCHAR(8) NULL,
    work_end VARCHAR(8) NULL
);

INSERT INTO tmp_ztr_zone_members_seed (id, member_name, zone_id, user_id, role_in_zone, is_primary, work_start, work_end) VALUES
('5c10c7f7-8b30-4b7f-9f03-000000083101', 'PT Lisbon - Front Office Manager', @z_pt_lis, @u_fom, 'manager', 0, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083102', 'PT Lisbon - Front Office Account Manager', @z_pt_lis, @u_foam, 'specialist', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083103', 'PT Lisbon - Back Office Manager', @z_pt_lis, @u_bom, 'dispatcher', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083104', 'PT Porto - Front Office Account Manager', @z_pt_prt, @u_foam, 'specialist', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083105', 'PT Porto - Back Office Manager', @z_pt_prt, @u_bom, 'manager', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083106', 'ES Madrid - Front Office Manager', @z_es_mad, @u_fom, 'manager', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083107', 'ES Madrid - Sales Rep', @z_es_mad, @u_es_rep, 'specialist', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083108', 'ES Barcelona - Front Office Manager', @z_es_bcn, @u_fom, 'manager', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083109', 'ES Barcelona - Sales Rep', @z_es_bcn, @u_es_rep, 'specialist', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083110', 'FR Paris - Country Director', @z_fr_par, @u_pt_dir, 'manager', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083111', 'FR Paris - Back Office Manager', @z_fr_par, @u_bom, 'dispatcher', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083112', 'FR Lyon - Country Director', @z_fr_lyo, @u_pt_dir, 'manager', 1, '09:00', '18:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083113', 'FR Lyon - Back Office Manager', @z_fr_lyo, @u_bom, 'dispatcher', 0, '09:00', '18:00'),

('5c10c7f7-8b30-4b7f-9f03-000000083114', 'DE Berlin - Field Manager', @z_de_ber, @u_fm, 'manager', 1, '08:00', '17:00'),
('5c10c7f7-8b30-4b7f-9f03-000000083115', 'DE Berlin - Back Office Manager', @z_de_ber, @u_bom, 'dispatcher', 0, '09:00', '18:00');

-- Reactivate/update existing rows for the same zone+user.
UPDATE ztr_zone_members zm
JOIN tmp_ztr_zone_members_seed s
  ON zm.zone_id = s.zone_id
 AND zm.user_id = s.user_id
SET
    zm.name = s.member_name,
    zm.date_modified = @now,
    zm.modified_user_id = @actor_id,
    zm.description = 'Seeded zone membership',
    zm.deleted = 0,
    zm.assigned_user_id = @actor_id,
    zm.role_in_zone = s.role_in_zone,
    zm.work_start_time = s.work_start,
    zm.work_end_time = s.work_end,
    zm.start_date = COALESCE(zm.start_date, CURDATE()),
    zm.end_date = NULL,
    zm.is_primary = s.is_primary,
    zm.active = 1
WHERE s.user_id IS NOT NULL;

-- Insert missing rows.
INSERT INTO ztr_zone_members (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id,
    zone_id, user_id, role_in_zone, work_start_time, work_end_time,
    start_date, end_date, is_primary, active
)
SELECT
    s.id,
    s.member_name,
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Seeded zone membership',
    0,
    @actor_id,
    s.zone_id,
    s.user_id,
    s.role_in_zone,
    s.work_start,
    s.work_end,
    CURDATE(),
    NULL,
    s.is_primary,
    1
FROM tmp_ztr_zone_members_seed s
WHERE s.user_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM ztr_zone_members zm
      WHERE zm.zone_id = s.zone_id
        AND zm.user_id = s.user_id
        AND zm.deleted = 0
  );

SELECT 'Zone members seeded' AS status,
       (SELECT COUNT(*) FROM ztr_zone_members zm JOIN tmp_ztr_zone_members_seed s ON s.zone_id=zm.zone_id AND s.user_id=zm.user_id WHERE zm.deleted=0) AS seeded_active_rows,
       (SELECT COUNT(*) FROM ztr_zone_members WHERE deleted=0) AS total_active_zone_members;
