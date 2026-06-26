# Self-Service Renewal Plugin

A COmanage Registry **dashboard widget** plugin that lets CO members renew
their own expiring or grace-period `CoPersonRole`s without administrator
intervention.

An administrator configures one or more **renewal rules** on the widget; each
rule defines which roles are in scope, which statuses are renewable, how the
new `valid_through` date is computed, the resulting status, and optional
Terms & Conditions re-acceptance and notification email. Members see a widget
on their CO dashboard listing only the roles they are currently eligible to
renew, each with a **Renew** button.

Tested against **COmanage Registry v4.1.2** (CakePHP 2.x).

---

## How it works

- **Admin side** (`edit`/`add`, CO/CM admins only): all rules attached to the
  widget are managed inline on a single page and saved in one batch
  transaction.
- **Member side** (`display`): for the logged-in CO Person, every rule is
  evaluated against the person's roles. A role eligible under any rule is shown
  once (deduped, preferring the rule that makes it eligible).
- **Renewal** (`renew`): all eligibility and ownership checks are re-enforced
  **server-side** regardless of what the UI offered. If a rule requires T&C,
  the member is shown the T&C and must accept before the renewal commits.
  Successful renewals update the role in place and write a `HistoryRecord`.

### Per-rule configuration

| Field | Meaning |
|---|---|
| **Rule Name** | Admin-only label; members never see it. |
| **Scope** | `All roles in CO`, a specific `COU`, or a specific `affiliation`. |
| **Renewable Statuses** | Statuses that make a role appear in the widget (e.g. GracePeriod, Expired). |
| **Renewal Window (Days)** | A role is eligible only if it has been in a renewable status for ≤ this many days. `0` = no limit. |
| **Extension Mode** | `from_valid_through` (current expiry + N days) or `from_now` (today + N days). Falls back to `from_now` if the role has no expiry. |
| **Extension Duration (Days)** | N — days added when computing the new expiry. |
| **Status After Renewal** | Role status set on success: Active, Approved, or Confirmed. |
| **Require T&C Re-acceptance** | If set, the member must re-accept the selected Terms & Conditions before the renewal completes. |
| **Notification Email** | Optionally send a message template on renewal. Substitutions: `ORIG_EXPIRY`, `NEW_EXPIRY`, `ROLE_ID`. |
| **Success / Ineligibility Messages** | Optional custom text shown to the member. |

---

## Installation

This plugin lives under `local/Plugin` and (like other COmanage plugins) is
loaded from the Registry container.

1. **Copy the plugin into the Registry container** (the directory name must be
   `SelfServiceRenewalPlugin`):

   ```bash
   docker cp SelfServiceRenewalPlugin/. \
     comanage-comanage-registry-1:/srv/comanage-registry/local/Plugin/SelfServiceRenewalPlugin/
   ```

   > If your deployment uses a volume mount for `local/Plugin`, copy the files
   > there instead. Containers without a mount need the `docker cp` re-run after
   > every change.

2. **Create the database table** (see [Database](#database) below).

3. **Enable the plugin** in the Registry UI:
   *Platform → Plugins → SelfServiceRenewalPlugin → enable.*

4. **Add the widget to a dashboard:**
   *Collaboration → Dashboards → (your dashboard) → Widgets → Add*, choosing the
   Self-Service Renewal widget, then configure at least one renewal rule via the
   widget's **edit** page.

---

## Database

The plugin's table is `cm_co_self_service_renewal_plugins` (the `cm_` prefix is
applied by COmanage; the schema file uses the unprefixed name).

> **Note:** in some deployments `./Console/cake database` cannot run because an
> unrelated plugin (AccessCodeEnroller) ships a `schema.xml` containing a `--`
> sequence inside an XML comment, which aborts the schema build for *all*
> plugins. If `cake database` fails for that reason, create this table directly
> with SQL. The statement below matches `Config/Schema/schema.xml`:

```sql
CREATE TABLE cm_co_self_service_renewal_plugins (
  id                          SERIAL PRIMARY KEY,
  co_dashboard_widget_id      INTEGER REFERENCES cm_co_dashboard_widgets(id),
  name                        VARCHAR(128),
  renewable_statuses          VARCHAR(255),
  renewal_window_days         INTEGER,
  extension_mode              VARCHAR(20),
  extension_duration_days     INTEGER,
  resulting_status            VARCHAR(4),
  scope_type                  VARCHAR(12),
  cou_id                      INTEGER REFERENCES cm_cous(id),
  affiliation                 VARCHAR(64),
  require_tandc               BOOLEAN,
  co_terms_and_conditions_id  INTEGER REFERENCES cm_co_terms_and_conditions(id),
  success_message             TEXT,
  ineligible_message          TEXT,
  notify_on_renewal           BOOLEAN,
  co_message_template_id      INTEGER REFERENCES cm_co_message_templates(id),
  created                     TIMESTAMP,
  modified                    TIMESTAMP
);

CREATE INDEX co_self_service_renewal_plugins_i1
  ON cm_co_self_service_renewal_plugins (co_dashboard_widget_id);
```

Run it inside the database container, e.g.:

```bash
docker exec -i comanage-comanage-registry-database-1 \
  psql -U registry_user -d registry < create_table.sql
```

---

## Known limitations

- **Renewal-window start time is approximate.** The plugin estimates when a role
  entered its current status by inspecting archived (changelog) copies of the
  role; if none exist it falls back to `CoPersonRole.modified`. Because
  `modified` is bumped by *any* edit, a non-status edit after the transition
  makes the window start *later* than the true transition. This is a
  conservative choice — it only ever grants more time to renew, never less.

---

## Testing

Unit tests cover the database-independent logic (new-expiry computation and the
configuration-validation short-circuit). The remaining cases are integration
tests and require the COmanage test harness with seeded fixtures; they are
present as documented stubs.

```bash
docker exec comanage-comanage-registry-1 \
  ./app/Console/cake test SelfServiceRenewalPlugin \
  Model/CoSelfServiceRenewalPlugin
```

---

## License

Licensed under the Apache License, Version 2.0.
