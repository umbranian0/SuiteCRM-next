-- Seed territory rules and security-group access for legacy Zone Assignment engine.
-- Safe to rerun: uses deterministic IDs and UPSERT patterns.

SET @now = UTC_TIMESTAMP();
SET @admin_id = (SELECT id FROM users WHERE user_name = 'admin' AND deleted = 0 LIMIT 1);
SET @u_pt_manager = (SELECT id FROM users WHERE user_name = 'comercial manager pt' AND deleted = 0 LIMIT 1);
SET @u_pt_sales = (SELECT id FROM users WHERE user_name = 'comercial_1' AND deleted = 0 LIMIT 1);
SET @u_pt_director = (SELECT id FROM users WHERE user_name = 'comercial_director_pt' AND deleted = 0 LIMIT 1);
SET @u_es_sales = (SELECT id FROM users WHERE user_name = 'comercail2' AND deleted = 0 LIMIT 1);
SET @fallback_owner = COALESCE(@u_pt_manager, @u_pt_sales, @u_pt_director, @u_es_sales, @admin_id);
SET @actor_id = COALESCE(@admin_id, @fallback_owner);

-- Security group that will own seeded Leads/Contacts access.
SET @sg_territory = '5c10c7f7-8b30-4b7f-9f03-000000061001';

INSERT INTO securitygroups (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, noninheritable
) VALUES (
    @sg_territory,
    'Territory Europe Operators',
    @now,
    @now,
    @actor_id,
    @actor_id,
    'Users allowed to manage seeded territory Leads/Contacts',
    0,
    @actor_id,
    0
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    assigned_user_id = VALUES(assigned_user_id),
    deleted = 0;

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_pt_manager, 1, 0
WHERE @u_pt_manager IS NOT NULL AND @u_pt_manager <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = @sg_territory
        AND su.user_id = @u_pt_manager
        AND su.deleted = 0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_pt_sales, 0, 0
WHERE @u_pt_sales IS NOT NULL AND @u_pt_sales <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = @sg_territory
        AND su.user_id = @u_pt_sales
        AND su.deleted = 0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_pt_director, 0, 0
WHERE @u_pt_director IS NOT NULL AND @u_pt_director <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = @sg_territory
        AND su.user_id = @u_pt_director
        AND su.deleted = 0
  );

INSERT INTO securitygroups_users (id, date_modified, deleted, securitygroup_id, user_id, primary_group, noninheritable)
SELECT UUID(), @now, 0, @sg_territory, @u_es_sales, 0, 0
WHERE @u_es_sales IS NOT NULL AND @u_es_sales <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_users su
      WHERE su.securitygroup_id = @sg_territory
        AND su.user_id = @u_es_sales
        AND su.deleted = 0
  );

INSERT INTO securitygroups_default (id, securitygroup_id, module, date_modified, deleted)
SELECT UUID(), @sg_territory, 'Leads', @now, 0
WHERE NOT EXISTS (
    SELECT 1
    FROM securitygroups_default sd
    WHERE sd.securitygroup_id = @sg_territory
      AND sd.module = 'Leads'
      AND sd.deleted = 0
);

INSERT INTO securitygroups_default (id, securitygroup_id, module, date_modified, deleted)
SELECT UUID(), @sg_territory, 'Contacts', @now, 0
WHERE NOT EXISTS (
    SELECT 1
    FROM securitygroups_default sd
    WHERE sd.securitygroup_id = @sg_territory
      AND sd.module = 'Contacts'
      AND sd.deleted = 0
);

SET @zone_market_eu = '5c10c7f7-8b30-4b7f-9f03-000000062001';
SET @zone_area_iberia = '5c10c7f7-8b30-4b7f-9f03-000000062002';
SET @zone_area_france = '5c10c7f7-8b30-4b7f-9f03-000000062003';
SET @zone_area_dach = '5c10c7f7-8b30-4b7f-9f03-000000062004';
SET @zone_pt_lisbon = '5c10c7f7-8b30-4b7f-9f03-000000062011';
SET @zone_pt_porto = '5c10c7f7-8b30-4b7f-9f03-000000062012';
SET @zone_es_madrid = '5c10c7f7-8b30-4b7f-9f03-000000062013';
SET @zone_es_barcelona = '5c10c7f7-8b30-4b7f-9f03-000000062014';
SET @zone_fr_paris = '5c10c7f7-8b30-4b7f-9f03-000000062015';
SET @zone_fr_lyon = '5c10c7f7-8b30-4b7f-9f03-000000062016';
SET @zone_de_berlin = '5c10c7f7-8b30-4b7f-9f03-000000062017';

INSERT INTO ztr_zones (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, code, zone_type, parent_zone_id,
    region_code, timezone, locale, max_resources, active
) VALUES
(
    @zone_market_eu, 'Europe Market', @now, @now, @actor_id, @actor_id,
    'Market level', 0, @actor_id, 'EU', 'market', NULL,
    'EU', 'Europe/Paris', 'en_US', 200, 1
),
(
    @zone_area_iberia, 'Iberia Area', @now, @now, @actor_id, @actor_id,
    'Area level', 0, @actor_id, 'IBERIA', 'area', @zone_market_eu,
    'IB', 'Europe/Madrid', 'en_US', 150, 1
),
(
    @zone_area_france, 'France Area', @now, @now, @actor_id, @actor_id,
    'Area level', 0, @actor_id, 'FRANCE', 'area', @zone_market_eu,
    'FR', 'Europe/Paris', 'en_US', 150, 1
),
(
    @zone_area_dach, 'DACH Area', @now, @now, @actor_id, @actor_id,
    'Area level', 0, @actor_id, 'DACH', 'area', @zone_market_eu,
    'DE', 'Europe/Berlin', 'en_US', 150, 1
),
(
    @zone_pt_lisbon, 'PT Lisbon', @now, @now, @actor_id, @actor_id,
    'Portugal Lisbon territory', 0, COALESCE(@u_pt_manager, @actor_id), 'PT-LIS', 'zone', @zone_area_iberia,
    'PT-LIS', 'Europe/Lisbon', 'pt_PT', 80, 1
),
(
    @zone_pt_porto, 'PT Porto', @now, @now, @actor_id, @actor_id,
    'Portugal Porto territory', 0, COALESCE(@u_pt_sales, @u_pt_manager, @actor_id), 'PT-PRT', 'zone', @zone_area_iberia,
    'PT-PRT', 'Europe/Lisbon', 'pt_PT', 80, 1
),
(
    @zone_es_madrid, 'ES Madrid', @now, @now, @actor_id, @actor_id,
    'Spain Madrid territory', 0, COALESCE(@u_es_sales, @actor_id), 'ES-MAD', 'zone', @zone_area_iberia,
    'ES-MAD', 'Europe/Madrid', 'es_ES', 80, 1
),
(
    @zone_es_barcelona, 'ES Barcelona', @now, @now, @actor_id, @actor_id,
    'Spain Barcelona territory', 0, COALESCE(@u_es_sales, @actor_id), 'ES-BCN', 'zone', @zone_area_iberia,
    'ES-BCN', 'Europe/Madrid', 'es_ES', 80, 1
),
(
    @zone_fr_paris, 'FR Paris', @now, @now, @actor_id, @actor_id,
    'France Paris territory', 0, COALESCE(@u_pt_director, @actor_id), 'FR-PAR', 'zone', @zone_area_france,
    'FR-PAR', 'Europe/Paris', 'fr_FR', 80, 1
),
(
    @zone_fr_lyon, 'FR Lyon', @now, @now, @actor_id, @actor_id,
    'France Lyon territory', 0, COALESCE(@u_pt_director, @actor_id), 'FR-LYO', 'zone', @zone_area_france,
    'FR-LYO', 'Europe/Paris', 'fr_FR', 80, 1
),
(
    @zone_de_berlin, 'DE Berlin', @now, @now, @actor_id, @actor_id,
    'Germany Berlin territory', 0, COALESCE(@u_pt_director, @actor_id), 'DE-BER', 'zone', @zone_area_dach,
    'DE-BER', 'Europe/Berlin', 'de_DE', 80, 1
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    assigned_user_id = VALUES(assigned_user_id),
    code = VALUES(code),
    zone_type = VALUES(zone_type),
    parent_zone_id = VALUES(parent_zone_id),
    region_code = VALUES(region_code),
    timezone = VALUES(timezone),
    locale = VALUES(locale),
    max_resources = VALUES(max_resources),
    active = VALUES(active),
    deleted = 0;

INSERT INTO ztr_assignment_rules (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, target_module, zone_id,
    field_name, operator, match_value, priority, is_active, stop_processing,
    assign_owner_from_zone, apply_to_related_opportunities
) VALUES
('5c10c7f7-8b30-4b7f-9f03-000000063001', 'LEAD_PT_LIS_1000_001', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Leads', @zone_pt_lisbon, 'primary_address_postalcode', 'equals', '1000-001', 10, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063002', 'LEAD_PT_LIS_1100_150', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Leads', @zone_pt_lisbon, 'primary_address_postalcode', 'equals', '1100-150', 11, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063003', 'LEAD_PT_LIS_1200_629', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Leads', @zone_pt_lisbon, 'primary_address_postalcode', 'equals', '1200-629', 12, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063004', 'LEAD_PT_PRT_4000_009', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Leads', @zone_pt_porto, 'primary_address_postalcode', 'equals', '4000-009', 13, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063005', 'LEAD_PT_PRT_4100_125', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Leads', @zone_pt_porto, 'primary_address_postalcode', 'equals', '4100-125', 14, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063006', 'LEAD_PT_PRT_4200_047', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Leads', @zone_pt_porto, 'primary_address_postalcode', 'equals', '4200-047', 15, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063007', 'LEAD_ES_MAD_28013', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Leads', @zone_es_madrid, 'primary_address_postalcode', 'equals', '28013', 16, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063008', 'LEAD_ES_MAD_28046', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Leads', @zone_es_madrid, 'primary_address_postalcode', 'equals', '28046', 17, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063009', 'LEAD_ES_MAD_28001', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Leads', @zone_es_madrid, 'primary_address_postalcode', 'equals', '28001', 18, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300a', 'LEAD_ES_BCN_08001', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Leads', @zone_es_barcelona, 'primary_address_postalcode', 'equals', '08001', 19, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300b', 'LEAD_ES_BCN_08018', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Leads', @zone_es_barcelona, 'primary_address_postalcode', 'equals', '08018', 20, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300c', 'LEAD_ES_BCN_08029', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Leads', @zone_es_barcelona, 'primary_address_postalcode', 'equals', '08029', 21, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300d', 'LEAD_FR_PAR_75008', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Leads', @zone_fr_paris, 'primary_address_postalcode', 'equals', '75008', 22, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300e', 'LEAD_FR_PAR_75015', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Leads', @zone_fr_paris, 'primary_address_postalcode', 'equals', '75015', 23, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-00000006300f', 'LEAD_FR_PAR_75001', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Leads', @zone_fr_paris, 'primary_address_postalcode', 'equals', '75001', 24, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063010', 'LEAD_FR_LYO_69001', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Leads', @zone_fr_lyon, 'primary_address_postalcode', 'equals', '69001', 25, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063011', 'LEAD_FR_LYO_69002', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Leads', @zone_fr_lyon, 'primary_address_postalcode', 'equals', '69002', 26, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063012', 'LEAD_FR_LYO_69007', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Leads', @zone_fr_lyon, 'primary_address_postalcode', 'equals', '69007', 27, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063013', 'LEAD_DE_BER_10115', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Leads', @zone_de_berlin, 'primary_address_postalcode', 'equals', '10115', 28, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063014', 'LEAD_DE_BER_10117', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Leads', @zone_de_berlin, 'primary_address_postalcode', 'equals', '10117', 29, 1, 1, 1, 0),
('5c10c7f7-8b30-4b7f-9f03-000000063015', 'LEAD_DE_BER_10178', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Leads', @zone_de_berlin, 'primary_address_postalcode', 'equals', '10178', 30, 1, 1, 1, 0),

('5c10c7f7-8b30-4b7f-9f03-000000064001', 'ACCOUNT_PT_LIS_1000_001', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Accounts', @zone_pt_lisbon, 'billing_address_postalcode', 'equals', '1000-001', 110, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064002', 'ACCOUNT_PT_LIS_1100_150', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Accounts', @zone_pt_lisbon, 'billing_address_postalcode', 'equals', '1100-150', 111, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064003', 'ACCOUNT_PT_LIS_1200_629', @now, @now, @actor_id, @actor_id, 'PT Lisbon postal', 0, @actor_id, 'Accounts', @zone_pt_lisbon, 'billing_address_postalcode', 'equals', '1200-629', 112, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064004', 'ACCOUNT_PT_PRT_4000_009', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Accounts', @zone_pt_porto, 'billing_address_postalcode', 'equals', '4000-009', 113, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064005', 'ACCOUNT_PT_PRT_4100_125', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Accounts', @zone_pt_porto, 'billing_address_postalcode', 'equals', '4100-125', 114, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064006', 'ACCOUNT_PT_PRT_4200_047', @now, @now, @actor_id, @actor_id, 'PT Porto postal', 0, @actor_id, 'Accounts', @zone_pt_porto, 'billing_address_postalcode', 'equals', '4200-047', 115, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064007', 'ACCOUNT_ES_MAD_28013', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Accounts', @zone_es_madrid, 'billing_address_postalcode', 'equals', '28013', 116, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064008', 'ACCOUNT_ES_MAD_28046', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Accounts', @zone_es_madrid, 'billing_address_postalcode', 'equals', '28046', 117, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064009', 'ACCOUNT_ES_MAD_28001', @now, @now, @actor_id, @actor_id, 'ES Madrid postal', 0, @actor_id, 'Accounts', @zone_es_madrid, 'billing_address_postalcode', 'equals', '28001', 118, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400a', 'ACCOUNT_ES_BCN_08001', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Accounts', @zone_es_barcelona, 'billing_address_postalcode', 'equals', '08001', 119, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400b', 'ACCOUNT_ES_BCN_08018', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Accounts', @zone_es_barcelona, 'billing_address_postalcode', 'equals', '08018', 120, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400c', 'ACCOUNT_ES_BCN_08029', @now, @now, @actor_id, @actor_id, 'ES Barcelona postal', 0, @actor_id, 'Accounts', @zone_es_barcelona, 'billing_address_postalcode', 'equals', '08029', 121, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400d', 'ACCOUNT_FR_PAR_75008', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Accounts', @zone_fr_paris, 'billing_address_postalcode', 'equals', '75008', 122, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400e', 'ACCOUNT_FR_PAR_75015', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Accounts', @zone_fr_paris, 'billing_address_postalcode', 'equals', '75015', 123, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-00000006400f', 'ACCOUNT_FR_PAR_75001', @now, @now, @actor_id, @actor_id, 'FR Paris postal', 0, @actor_id, 'Accounts', @zone_fr_paris, 'billing_address_postalcode', 'equals', '75001', 124, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064010', 'ACCOUNT_FR_LYO_69001', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Accounts', @zone_fr_lyon, 'billing_address_postalcode', 'equals', '69001', 125, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064011', 'ACCOUNT_FR_LYO_69002', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Accounts', @zone_fr_lyon, 'billing_address_postalcode', 'equals', '69002', 126, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064012', 'ACCOUNT_FR_LYO_69007', @now, @now, @actor_id, @actor_id, 'FR Lyon postal', 0, @actor_id, 'Accounts', @zone_fr_lyon, 'billing_address_postalcode', 'equals', '69007', 127, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064013', 'ACCOUNT_DE_BER_10115', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Accounts', @zone_de_berlin, 'billing_address_postalcode', 'equals', '10115', 128, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064014', 'ACCOUNT_DE_BER_10117', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Accounts', @zone_de_berlin, 'billing_address_postalcode', 'equals', '10117', 129, 1, 1, 1, 1),
('5c10c7f7-8b30-4b7f-9f03-000000064015', 'ACCOUNT_DE_BER_10178', @now, @now, @actor_id, @actor_id, 'DE Berlin postal', 0, @actor_id, 'Accounts', @zone_de_berlin, 'billing_address_postalcode', 'equals', '10178', 130, 1, 1, 1, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    assigned_user_id = VALUES(assigned_user_id),
    target_module = VALUES(target_module),
    zone_id = VALUES(zone_id),
    field_name = VALUES(field_name),
    operator = VALUES(operator),
    match_value = VALUES(match_value),
    priority = VALUES(priority),
    is_active = VALUES(is_active),
    stop_processing = VALUES(stop_processing),
    assign_owner_from_zone = VALUES(assign_owner_from_zone),
    apply_to_related_opportunities = VALUES(apply_to_related_opportunities),
    deleted = 0;

SET @lead_pt_lis = '5c10c7f7-8b30-4b7f-9f03-000000071001';
SET @lead_pt_porto = '5c10c7f7-8b30-4b7f-9f03-000000071002';
SET @lead_es_mad = '5c10c7f7-8b30-4b7f-9f03-000000071003';
SET @lead_es_bcn = '5c10c7f7-8b30-4b7f-9f03-000000071004';
SET @lead_fr_par = '5c10c7f7-8b30-4b7f-9f03-000000071005';
SET @lead_fr_lyo = '5c10c7f7-8b30-4b7f-9f03-000000071006';
SET @lead_de_ber = '5c10c7f7-8b30-4b7f-9f03-000000071007';

SET @contact_pt_lis = '5c10c7f7-8b30-4b7f-9f03-000000072001';
SET @contact_pt_porto = '5c10c7f7-8b30-4b7f-9f03-000000072002';
SET @contact_es_mad = '5c10c7f7-8b30-4b7f-9f03-000000072003';
SET @contact_es_bcn = '5c10c7f7-8b30-4b7f-9f03-000000072004';
SET @contact_fr_par = '5c10c7f7-8b30-4b7f-9f03-000000072005';
SET @contact_fr_lyo = '5c10c7f7-8b30-4b7f-9f03-000000072006';
SET @contact_de_ber = '5c10c7f7-8b30-4b7f-9f03-000000072007';

INSERT INTO leads (
    id, date_entered, date_modified, modified_user_id, created_by, deleted,
    assigned_user_id, first_name, last_name, status, lead_source,
    primary_address_city, primary_address_country, primary_address_postalcode,
    ztr_zone_id, description
) VALUES
(@lead_pt_lis, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_manager, @actor_id), 'Seed', 'Lead PT Lisbon', 'New', 'Web Site', 'Lisbon', 'Portugal', '1000-001', @zone_pt_lisbon, 'Seeded by territory SQL'),
(@lead_pt_porto, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_sales, @u_pt_manager, @actor_id), 'Seed', 'Lead PT Porto', 'New', 'Web Site', 'Porto', 'Portugal', '4000-009', @zone_pt_porto, 'Seeded by territory SQL'),
(@lead_es_mad, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_es_sales, @actor_id), 'Seed', 'Lead ES Madrid', 'New', 'Web Site', 'Madrid', 'Spain', '28013', @zone_es_madrid, 'Seeded by territory SQL'),
(@lead_es_bcn, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_es_sales, @actor_id), 'Seed', 'Lead ES Barcelona', 'New', 'Web Site', 'Barcelona', 'Spain', '08001', @zone_es_barcelona, 'Seeded by territory SQL'),
(@lead_fr_par, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Lead FR Paris', 'New', 'Web Site', 'Paris', 'France', '75008', @zone_fr_paris, 'Seeded by territory SQL'),
(@lead_fr_lyo, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Lead FR Lyon', 'New', 'Web Site', 'Lyon', 'France', '69001', @zone_fr_lyon, 'Seeded by territory SQL'),
(@lead_de_ber, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Lead DE Berlin', 'New', 'Web Site', 'Berlin', 'Germany', '10115', @zone_de_berlin, 'Seeded by territory SQL')
ON DUPLICATE KEY UPDATE
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    status = VALUES(status),
    lead_source = VALUES(lead_source),
    primary_address_city = VALUES(primary_address_city),
    primary_address_country = VALUES(primary_address_country),
    primary_address_postalcode = VALUES(primary_address_postalcode),
    ztr_zone_id = VALUES(ztr_zone_id),
    description = VALUES(description);

INSERT INTO contacts (
    id, date_entered, date_modified, modified_user_id, created_by, deleted,
    assigned_user_id, first_name, last_name, lead_source,
    primary_address_city, primary_address_country, primary_address_postalcode,
    description
) VALUES
(@contact_pt_lis, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_manager, @actor_id), 'Seed', 'Contact PT Lisbon', 'Web Site', 'Lisbon', 'Portugal', '1000-001', 'Seeded by territory SQL'),
(@contact_pt_porto, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_sales, @u_pt_manager, @actor_id), 'Seed', 'Contact PT Porto', 'Web Site', 'Porto', 'Portugal', '4000-009', 'Seeded by territory SQL'),
(@contact_es_mad, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_es_sales, @actor_id), 'Seed', 'Contact ES Madrid', 'Web Site', 'Madrid', 'Spain', '28013', 'Seeded by territory SQL'),
(@contact_es_bcn, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_es_sales, @actor_id), 'Seed', 'Contact ES Barcelona', 'Web Site', 'Barcelona', 'Spain', '08001', 'Seeded by territory SQL'),
(@contact_fr_par, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Contact FR Paris', 'Web Site', 'Paris', 'France', '75008', 'Seeded by territory SQL'),
(@contact_fr_lyo, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Contact FR Lyon', 'Web Site', 'Lyon', 'France', '69001', 'Seeded by territory SQL'),
(@contact_de_ber, @now, @now, @actor_id, @actor_id, 0, COALESCE(@u_pt_director, @actor_id), 'Seed', 'Contact DE Berlin', 'Web Site', 'Berlin', 'Germany', '10115', 'Seeded by territory SQL')
ON DUPLICATE KEY UPDATE
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    lead_source = VALUES(lead_source),
    primary_address_city = VALUES(primary_address_city),
    primary_address_country = VALUES(primary_address_country),
    primary_address_postalcode = VALUES(primary_address_postalcode),
    description = VALUES(description);

UPDATE securitygroups_records
SET deleted = 1,
    date_modified = @now,
    modified_user_id = @actor_id
WHERE deleted = 0
  AND securitygroup_id <> @sg_territory
  AND (
      (module = 'Leads' AND record_id IN (@lead_pt_lis, @lead_pt_porto, @lead_es_mad, @lead_es_bcn, @lead_fr_par, @lead_fr_lyo, @lead_de_ber))
      OR
      (module = 'Contacts' AND record_id IN (@contact_pt_lis, @contact_pt_porto, @contact_es_mad, @contact_es_bcn, @contact_fr_par, @contact_fr_lyo, @contact_de_ber))
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT UUID(), @sg_territory, seed.record_id, seed.module_name, @now, @actor_id, @actor_id, 0
FROM (
    SELECT @lead_pt_lis AS record_id, 'Leads' AS module_name
    UNION ALL SELECT @lead_pt_porto, 'Leads'
    UNION ALL SELECT @lead_es_mad, 'Leads'
    UNION ALL SELECT @lead_es_bcn, 'Leads'
    UNION ALL SELECT @lead_fr_par, 'Leads'
    UNION ALL SELECT @lead_fr_lyo, 'Leads'
    UNION ALL SELECT @lead_de_ber, 'Leads'
    UNION ALL SELECT @contact_pt_lis, 'Contacts'
    UNION ALL SELECT @contact_pt_porto, 'Contacts'
    UNION ALL SELECT @contact_es_mad, 'Contacts'
    UNION ALL SELECT @contact_es_bcn, 'Contacts'
    UNION ALL SELECT @contact_fr_par, 'Contacts'
    UNION ALL SELECT @contact_fr_lyo, 'Contacts'
    UNION ALL SELECT @contact_de_ber, 'Contacts'
) AS seed
WHERE NOT EXISTS (
    SELECT 1
    FROM securitygroups_records sgr
    WHERE sgr.securitygroup_id = @sg_territory
      AND sgr.record_id = seed.record_id
      AND sgr.module = seed.module_name
      AND sgr.deleted = 0
);

SELECT 'Seed complete' AS status,
       @sg_territory AS security_group_id,
       (SELECT COUNT(*) FROM ztr_zones WHERE id IN (@zone_market_eu, @zone_area_iberia, @zone_area_france, @zone_area_dach, @zone_pt_lisbon, @zone_pt_porto, @zone_es_madrid, @zone_es_barcelona, @zone_fr_paris, @zone_fr_lyon, @zone_de_berlin) AND deleted = 0) AS active_seed_zones,
       (SELECT COUNT(*) FROM ztr_assignment_rules WHERE id LIKE '5c10c7f7-8b30-4b7f-9f03-00000006%' AND deleted = 0) AS active_seed_rules,
       (SELECT COUNT(*) FROM securitygroups_users WHERE securitygroup_id = @sg_territory AND deleted = 0) AS group_users,
       (SELECT COUNT(*) FROM securitygroups_records WHERE securitygroup_id = @sg_territory AND module = 'Leads' AND deleted = 0) AS group_leads,
       (SELECT COUNT(*) FROM securitygroups_records WHERE securitygroup_id = @sg_territory AND module = 'Contacts' AND deleted = 0) AS group_contacts;
