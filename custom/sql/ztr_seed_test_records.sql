-- Seed example Accounts, Contacts, Leads and Opportunities for territory testing.
-- Idempotent script.

SET @now = UTC_TIMESTAMP();
SET @admin_id = (SELECT id FROM users WHERE user_name='admin' AND deleted=0 LIMIT 1);
SET @actor_id = COALESCE(@admin_id, '1');
SET @sg_territory = (SELECT id FROM securitygroups WHERE name='Territory Europe Operators' AND deleted=0 LIMIT 1);

SET @u_pt = (SELECT id FROM users WHERE user_name='front_office_account_manager' AND deleted=0 LIMIT 1);
SET @u_es = (SELECT id FROM users WHERE user_name='comercail2' AND deleted=0 LIMIT 1);
SET @u_fr = (SELECT id FROM users WHERE user_name='comercial_director_pt' AND deleted=0 LIMIT 1);
SET @u_de = (SELECT id FROM users WHERE user_name='field_manager' AND deleted=0 LIMIT 1);
SET @fallback_owner = COALESCE(@u_pt, @u_es, @u_fr, @u_de, @actor_id);

SET @z_pt = '5c10c7f7-8b30-4b7f-9f03-000000062011';
SET @z_es = '5c10c7f7-8b30-4b7f-9f03-000000062013';
SET @z_fr = '5c10c7f7-8b30-4b7f-9f03-000000062015';
SET @z_de = '5c10c7f7-8b30-4b7f-9f03-000000062017';

SET @a_pt = '5c10c7f7-8b30-4b7f-9f03-000000091001';
SET @a_es = '5c10c7f7-8b30-4b7f-9f03-000000091002';
SET @a_fr = '5c10c7f7-8b30-4b7f-9f03-000000091003';
SET @a_de = '5c10c7f7-8b30-4b7f-9f03-000000091004';

SET @c_pt = '5c10c7f7-8b30-4b7f-9f03-000000092001';
SET @c_es = '5c10c7f7-8b30-4b7f-9f03-000000092002';
SET @c_fr = '5c10c7f7-8b30-4b7f-9f03-000000092003';
SET @c_de = '5c10c7f7-8b30-4b7f-9f03-000000092004';

SET @l_pt = '5c10c7f7-8b30-4b7f-9f03-000000093001';
SET @l_es = '5c10c7f7-8b30-4b7f-9f03-000000093002';
SET @l_fr = '5c10c7f7-8b30-4b7f-9f03-000000093003';
SET @l_de = '5c10c7f7-8b30-4b7f-9f03-000000093004';

SET @o_pt = '5c10c7f7-8b30-4b7f-9f03-000000094001';
SET @o_es = '5c10c7f7-8b30-4b7f-9f03-000000094002';
SET @o_fr = '5c10c7f7-8b30-4b7f-9f03-000000094003';
SET @o_de = '5c10c7f7-8b30-4b7f-9f03-000000094004';

-- Accounts
INSERT INTO accounts (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id, account_type, industry,
    billing_address_street, billing_address_city, billing_address_state,
    billing_address_postalcode, billing_address_country,
    phone_office, website, ztr_zone_id
) VALUES
(
    @a_pt, 'Demo PT Lisbon Account', @now, @now, @actor_id, @actor_id,
    'Example account for territory test', 0, COALESCE(@u_pt, @fallback_owner), 'Customer', 'Technology',
    'Rua Augusta 10', 'Lisbon', 'Lisboa',
    '1000-001', 'Portugal',
    '+351210000001', 'https://pt-demo.example.com', @z_pt
),
(
    @a_es, 'Demo ES Madrid Account', @now, @now, @actor_id, @actor_id,
    'Example account for territory test', 0, COALESCE(@u_es, @fallback_owner), 'Customer', 'Manufacturing',
    'Calle Mayor 15', 'Madrid', 'Madrid',
    '28013', 'Spain',
    '+34191000002', 'https://es-demo.example.com', @z_es
),
(
    @a_fr, 'Demo FR Paris Account', @now, @now, @actor_id, @actor_id,
    'Example account for territory test', 0, COALESCE(@u_fr, @fallback_owner), 'Customer', 'Retail',
    'Avenue des Champs-Elysees 1', 'Paris', 'Ile-de-France',
    '75008', 'France',
    '+33140000003', 'https://fr-demo.example.com', @z_fr
),
(
    @a_de, 'Demo DE Berlin Account', @now, @now, @actor_id, @actor_id,
    'Example account for territory test', 0, COALESCE(@u_de, @fallback_owner), 'Customer', 'Services',
    'Alexanderplatz 2', 'Berlin', 'Berlin',
    '10115', 'Germany',
    '+493010000004', 'https://de-demo.example.com', @z_de
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    account_type = VALUES(account_type),
    industry = VALUES(industry),
    billing_address_street = VALUES(billing_address_street),
    billing_address_city = VALUES(billing_address_city),
    billing_address_state = VALUES(billing_address_state),
    billing_address_postalcode = VALUES(billing_address_postalcode),
    billing_address_country = VALUES(billing_address_country),
    phone_office = VALUES(phone_office),
    website = VALUES(website),
    ztr_zone_id = VALUES(ztr_zone_id);

-- Contacts
INSERT INTO contacts (
    id, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id,
    first_name, last_name, title, department, lead_source,
    phone_work,
    primary_address_street, primary_address_city, primary_address_state,
    primary_address_postalcode, primary_address_country
) VALUES
(
    @c_pt, @now, @now, @actor_id, @actor_id,
    'Example contact for territory test', 0, COALESCE(@u_pt, @fallback_owner),
    'Ines', 'Lisbon Contact', 'Procurement Lead', 'Operations', 'Web Site',
    '+351210000101',
    'Rua Augusta 10', 'Lisbon', 'Lisboa',
    '1000-001', 'Portugal'
),
(
    @c_es, @now, @now, @actor_id, @actor_id,
    'Example contact for territory test', 0, COALESCE(@u_es, @fallback_owner),
    'Carlos', 'Madrid Contact', 'Sales Director', 'Sales', 'Web Site',
    '+34191000102',
    'Calle Mayor 15', 'Madrid', 'Madrid',
    '28013', 'Spain'
),
(
    @c_fr, @now, @now, @actor_id, @actor_id,
    'Example contact for territory test', 0, COALESCE(@u_fr, @fallback_owner),
    'Claire', 'Paris Contact', 'Head of IT', 'IT', 'Web Site',
    '+33140000103',
    'Avenue des Champs-Elysees 1', 'Paris', 'Ile-de-France',
    '75008', 'France'
),
(
    @c_de, @now, @now, @actor_id, @actor_id,
    'Example contact for territory test', 0, COALESCE(@u_de, @fallback_owner),
    'Hans', 'Berlin Contact', 'Field Coordinator', 'Field Operations', 'Web Site',
    '+493010000104',
    'Alexanderplatz 2', 'Berlin', 'Berlin',
    '10115', 'Germany'
)
ON DUPLICATE KEY UPDATE
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    title = VALUES(title),
    department = VALUES(department),
    lead_source = VALUES(lead_source),
    phone_work = VALUES(phone_work),
    primary_address_street = VALUES(primary_address_street),
    primary_address_city = VALUES(primary_address_city),
    primary_address_state = VALUES(primary_address_state),
    primary_address_postalcode = VALUES(primary_address_postalcode),
    primary_address_country = VALUES(primary_address_country);

-- Leads
INSERT INTO leads (
    id, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id,
    first_name, last_name, title, status, lead_source,
    phone_work,
    primary_address_street, primary_address_city, primary_address_state,
    primary_address_postalcode, primary_address_country,
    account_name, ztr_zone_id
) VALUES
(
    @l_pt, @now, @now, @actor_id, @actor_id,
    'Example lead for territory test', 0, COALESCE(@u_pt, @fallback_owner),
    'Marta', 'Lead PT Lisbon', 'Operations Manager', 'New', 'Web Site',
    '+351210000201',
    'Rua Augusta 20', 'Lisbon', 'Lisboa',
    '1000-001', 'Portugal',
    'Demo PT Lisbon Account', @z_pt
),
(
    @l_es, @now, @now, @actor_id, @actor_id,
    'Example lead for territory test', 0, COALESCE(@u_es, @fallback_owner),
    'Javier', 'Lead ES Madrid', 'General Manager', 'New', 'Web Site',
    '+34191000202',
    'Gran Via 9', 'Madrid', 'Madrid',
    '28013', 'Spain',
    'Demo ES Madrid Account', @z_es
),
(
    @l_fr, @now, @now, @actor_id, @actor_id,
    'Example lead for territory test', 0, COALESCE(@u_fr, @fallback_owner),
    'Sophie', 'Lead FR Paris', 'Commercial Director', 'New', 'Web Site',
    '+33140000203',
    'Rue de Rivoli 12', 'Paris', 'Ile-de-France',
    '75008', 'France',
    'Demo FR Paris Account', @z_fr
),
(
    @l_de, @now, @now, @actor_id, @actor_id,
    'Example lead for territory test', 0, COALESCE(@u_de, @fallback_owner),
    'Lukas', 'Lead DE Berlin', 'Operations Lead', 'New', 'Web Site',
    '+493010000204',
    'Unter den Linden 4', 'Berlin', 'Berlin',
    '10115', 'Germany',
    'Demo DE Berlin Account', @z_de
)
ON DUPLICATE KEY UPDATE
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    title = VALUES(title),
    status = VALUES(status),
    lead_source = VALUES(lead_source),
    phone_work = VALUES(phone_work),
    primary_address_street = VALUES(primary_address_street),
    primary_address_city = VALUES(primary_address_city),
    primary_address_state = VALUES(primary_address_state),
    primary_address_postalcode = VALUES(primary_address_postalcode),
    primary_address_country = VALUES(primary_address_country),
    account_name = VALUES(account_name),
    ztr_zone_id = VALUES(ztr_zone_id);

-- Opportunities
INSERT INTO opportunities (
    id, name, date_entered, date_modified, modified_user_id, created_by,
    description, deleted, assigned_user_id,
    opportunity_type, lead_source, amount, amount_usdollar, currency_id,
    date_closed, next_step, sales_stage, probability,
    ztr_zone_id
) VALUES
(
    @o_pt, 'PT LIS Pilot Deal', @now, @now, @actor_id, @actor_id,
    'Example opportunity for territory test', 0, COALESCE(@u_pt, @fallback_owner),
    'New Business', 'Web Site', 45000, 45000, '-99',
    '2026-03-31', 'Prepare proposal', 'Prospecting', 20,
    @z_pt
),
(
    @o_es, 'ES MAD Renewal', @now, @now, @actor_id, @actor_id,
    'Example opportunity for territory test', 0, COALESCE(@u_es, @fallback_owner),
    'Existing Business', 'Web Site', 62000, 62000, '-99',
    '2026-04-15', 'Schedule commercial call', 'Qualification', 30,
    @z_es
),
(
    @o_fr, 'FR PAR Expansion', @now, @now, @actor_id, @actor_id,
    'Example opportunity for territory test', 0, COALESCE(@u_fr, @fallback_owner),
    'New Business', 'Web Site', 98000, 98000, '-99',
    '2026-05-20', 'Confirm scope', 'Proposal/Price Quote', 50,
    @z_fr
),
(
    @o_de, 'DE BER Services', @now, @now, @actor_id, @actor_id,
    'Example opportunity for territory test', 0, COALESCE(@u_de, @fallback_owner),
    'Existing Business', 'Web Site', 73000, 73000, '-99',
    '2026-06-10', 'Review legal terms', 'Negotiation/Review', 70,
    @z_de
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    date_modified = VALUES(date_modified),
    modified_user_id = VALUES(modified_user_id),
    description = VALUES(description),
    deleted = 0,
    assigned_user_id = VALUES(assigned_user_id),
    opportunity_type = VALUES(opportunity_type),
    lead_source = VALUES(lead_source),
    amount = VALUES(amount),
    amount_usdollar = VALUES(amount_usdollar),
    currency_id = VALUES(currency_id),
    date_closed = VALUES(date_closed),
    next_step = VALUES(next_step),
    sales_stage = VALUES(sales_stage),
    probability = VALUES(probability),
    ztr_zone_id = VALUES(ztr_zone_id);

-- Relationships
INSERT INTO accounts_contacts (id, contact_id, account_id, date_modified, deleted) VALUES
('5c10c7f7-8b30-4b7f-9f03-000000095001', @c_pt, @a_pt, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000095002', @c_es, @a_es, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000095003', @c_fr, @a_fr, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000095004', @c_de, @a_de, @now, 0)
ON DUPLICATE KEY UPDATE
    contact_id = VALUES(contact_id),
    account_id = VALUES(account_id),
    date_modified = VALUES(date_modified),
    deleted = 0;

INSERT INTO accounts_opportunities (id, opportunity_id, account_id, date_modified, deleted) VALUES
('5c10c7f7-8b30-4b7f-9f03-000000096001', @o_pt, @a_pt, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000096002', @o_es, @a_es, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000096003', @o_fr, @a_fr, @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000096004', @o_de, @a_de, @now, 0)
ON DUPLICATE KEY UPDATE
    opportunity_id = VALUES(opportunity_id),
    account_id = VALUES(account_id),
    date_modified = VALUES(date_modified),
    deleted = 0;

INSERT INTO opportunities_contacts (id, contact_id, opportunity_id, contact_role, date_modified, deleted) VALUES
('5c10c7f7-8b30-4b7f-9f03-000000097001', @c_pt, @o_pt, 'Decision Maker', @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000097002', @c_es, @o_es, 'Decision Maker', @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000097003', @c_fr, @o_fr, 'Decision Maker', @now, 0),
('5c10c7f7-8b30-4b7f-9f03-000000097004', @c_de, @o_de, 'Decision Maker', @now, 0)
ON DUPLICATE KEY UPDATE
    contact_id = VALUES(contact_id),
    opportunity_id = VALUES(opportunity_id),
    contact_role = VALUES(contact_role),
    date_modified = VALUES(date_modified),
    deleted = 0;

-- Restrict these test records to Territory Europe Operators group only.
UPDATE securitygroups_records
SET deleted = 1,
    date_modified = @now,
    modified_user_id = @actor_id
WHERE deleted = 0
  AND securitygroup_id <> @sg_territory
  AND (
      (module = 'Accounts' AND record_id IN (@a_pt, @a_es, @a_fr, @a_de))
      OR (module = 'Contacts' AND record_id IN (@c_pt, @c_es, @c_fr, @c_de))
      OR (module = 'Leads' AND record_id IN (@l_pt, @l_es, @l_fr, @l_de))
      OR (module = 'Opportunities' AND record_id IN (@o_pt, @o_es, @o_fr, @o_de))
  );

INSERT INTO securitygroups_records (
    id, securitygroup_id, record_id, module, date_modified, modified_user_id, created_by, deleted
)
SELECT UUID(), @sg_territory, seed.record_id, seed.module_name, @now, @actor_id, @actor_id, 0
FROM (
    SELECT @a_pt AS record_id, 'Accounts' AS module_name
    UNION ALL SELECT @a_es, 'Accounts'
    UNION ALL SELECT @a_fr, 'Accounts'
    UNION ALL SELECT @a_de, 'Accounts'
    UNION ALL SELECT @c_pt, 'Contacts'
    UNION ALL SELECT @c_es, 'Contacts'
    UNION ALL SELECT @c_fr, 'Contacts'
    UNION ALL SELECT @c_de, 'Contacts'
    UNION ALL SELECT @l_pt, 'Leads'
    UNION ALL SELECT @l_es, 'Leads'
    UNION ALL SELECT @l_fr, 'Leads'
    UNION ALL SELECT @l_de, 'Leads'
    UNION ALL SELECT @o_pt, 'Opportunities'
    UNION ALL SELECT @o_es, 'Opportunities'
    UNION ALL SELECT @o_fr, 'Opportunities'
    UNION ALL SELECT @o_de, 'Opportunities'
) AS seed
WHERE @sg_territory IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM securitygroups_records sgr
      WHERE sgr.securitygroup_id = @sg_territory
        AND sgr.record_id = seed.record_id
        AND sgr.module = seed.module_name
        AND sgr.deleted = 0
  );

SELECT 'Example records seeded' AS status,
       (SELECT COUNT(*) FROM accounts WHERE id IN (@a_pt,@a_es,@a_fr,@a_de) AND deleted=0) AS accounts_count,
       (SELECT COUNT(*) FROM contacts WHERE id IN (@c_pt,@c_es,@c_fr,@c_de) AND deleted=0) AS contacts_count,
       (SELECT COUNT(*) FROM leads WHERE id IN (@l_pt,@l_es,@l_fr,@l_de) AND deleted=0) AS leads_count,
       (SELECT COUNT(*) FROM opportunities WHERE id IN (@o_pt,@o_es,@o_fr,@o_de) AND deleted=0) AS opportunities_count;
