# Zone Attribution Module Set

This implementation introduces three custom modules for SuiteCRM 7:

- `ZTR_Zones`: territory hierarchy and regional settings
- `ZTR_AssignmentRules`: deterministic rule engine for Leads/Accounts/Opportunities
- `ZTR_ZoneMembers`: service territory members (resource-to-zone mapping + operational window)

## Data model summary

- `ZTR_Zones` supports parent-child hierarchy (`parent_zone_id`), regional settings (`timezone`, `locale`), and service sizing (`max_resources`).
- `ZTR_AssignmentRules` supports rule priority and field-based matching:
  - `target_module`: Leads/Accounts/Opportunities
  - `field_name`, `operator`, `match_value`
  - `zone_id`
  - `stop_processing`
  - `assign_owner_from_zone`
  - `apply_to_related_opportunities` (Accounts only)
- `ZTR_ZoneMembers` captures zone-to-user assignment for service capacity and operations.

## Rule behavior

- Matching happens in `before_save` for Leads, Accounts, and Opportunities.
- Rules execute in ascending `priority`.
- If `stop_processing` is enabled, evaluation stops on first match.
- If `assign_owner_from_zone` is enabled, the record owner is set from `ZTR_Zones.assigned_user_id`.
- For Accounts, if `apply_to_related_opportunities` is enabled, related opportunities are updated in `after_save`.

## Required post-deploy steps

1. Admin -> Repair -> Quick Repair and Rebuild.
2. Execute generated SQL to create:
   - `ztr_zones`
   - `ztr_assignment_rules`
   - `ztr_zone_members`
   - new `ztr_zone_id` columns on Leads/Accounts/Opportunities (if proposed).
3. Rebuild extensions if prompted.
4. Configure module visibility in Admin -> Display Modules and Subpanels.

## Recommended initial setup

1. Create top-level and child zones (`ZTR_Zones`) to reflect your regional hierarchy.
2. Set each zone owner (`assigned_user_id`) for ownership automation.
3. Add service members (`ZTR_ZoneMembers`) and define role/time windows.
4. Create assignment rules (`ZTR_AssignmentRules`), starting with highest-priority geographic rules.
5. Test on Leads first, then Accounts and Opportunities.

