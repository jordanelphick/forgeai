# Production Operations Recovery Runbook

## Scope
This runbook covers queue lag, webhook failures, mail failures, billing risk anomalies, backup creation, and backup restore verification.

## Alert Sources
- Command: `php artisan ops:health-check`
- Alert store: `operational_alerts` table
- Alert log channel: `storage/logs/operations-alerts-*.log`

## Trigger Thresholds
- Queue lag: oldest pending job older than `OPS_ALERT_QUEUE_LAG_MINUTES`
- Webhook failures: one or more failed Stripe webhook events in last 24h
- Mail failures: one or more mail-related failed jobs in last 24h
- Billing anomaly: at-risk/paused clients beyond threshold or expired grace periods

## Scheduled Automation
- Every 5 minutes: `ops:health-check`
- Daily at 02:15: `ops:backup-snapshot`
- Daily at 02:45: `ops:verify-backup-restore`

## Incident Workflow
1. Confirm active alerts:
   - `php artisan ops:health-check`
   - Query unresolved alerts:
     - `select * from operational_alerts where resolved_at is null order by triggered_at desc;`
2. Triage by severity:
   - `critical`: investigate immediately (queue/webhook outages).
   - `warning`: resolve within operational window (mail/billing risk trends).
3. Capture blast radius:
   - Count impacted customers in `billing_customers` for at-risk/paused.
   - Count unresolved failed webhooks in `billing_webhook_events`.
4. Apply remediation:
   - Queue lag: scale workers, restart workers, inspect blocked jobs.
   - Webhook failures: inspect event payload errors, replay failed webhooks.
   - Mail failures: verify SMTP/API credentials, replay failed jobs.
   - Billing anomalies: notify finance/ops, enforce dunning follow-up.
5. Verify recovery:
   - Re-run `php artisan ops:health-check`
   - Confirm alert row `resolved_at` timestamps are populated.

## Backup and Restore Rehearsal
1. Create a fresh snapshot:
   - `php artisan ops:backup-snapshot`
2. Verify latest snapshot is restorable:
   - `php artisan ops:verify-backup-restore`
3. Verify specific artifact:
   - `php artisan ops:verify-backup-restore --path=backups/ops-snapshot-YYYYMMDD_HHMMSS.json`
4. If verification fails:
   - Block release operations.
   - Re-run backup and inspect storage integrity/permissions.
   - Validate database connectivity and table-level access.

## Ownership
- Primary on-call: Platform/Operations
- Secondary: Billing owner for payment anomalies
- Escalation target: Technical lead if critical alert persists beyond 15 minutes
