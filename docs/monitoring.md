# Monitoring & Audit Center — v1.10.0

Admin only: `/admin/monitoring`. Default Error Log, seven tabs.

- Kesehatan Sistem: indicator existing directory, configuration, SMTP, Fonnte, queue.
- Error Log: structured HTTP errors from v1.9.0, Request ID/code/route search,
  range/date/status/level, snapshot counts & trend, safe detail, copy ID.
- Audit Log: `audit_logs` and `ticket_activities` (IDs, action, target, time).
- Log Notifikasi: outbox metadata; provider acceptance does not mean delivered.
- Log Sinkronisasi: last successful directory state, new per-run counts and
  duration from `tte:sync-email-directory` (CSV or Sheets).
- Queue Monitoring: database queue and failed job metadata only.
- Security Events: HTTP 401/403/419/429 and new login failure categories.

No schema change; existing data is reused. Sync/security historical events start
from installation of this release; earlier successful sync state may be shown,
but no synthetic history is generated. No retry, delete, job restart, raw
Laravel file viewer, raw stack trace, payload, recipient, email, NIK, OTP,
credential or provider response is displayed. Existing detail pages remain
unchanged. Use authenticated administrator access and TLS in production.

Logs: `storage/logs/tte-errors-*.log`, `tte-sync-*.log`, `tte-security-*.log`.
Reader scans at most 14 latest daily files per source, 512 KiB tail per file,
3,000 matching rows per source. Snapshot counts/trend are not total traffic.
The existing v1.9.0 HTTP policy logs 401/403/409/419/429 and 5xx; anonymous
404 and 422 are intentionally not recorded in that channel. A Request ID
may be absent from the snapshot due to policy, retention or read limits.
New telemetry writes only fixed categories and counters; no identity or body.
Retention is 14 files per source. Ensure storage permissions and monitor disk.
Wazuh can collect these JSON lines; no agent configuration is changed.

All read pages are no-store. CSV export is POST with CSRF, rate-limited,
admin-only, max 1,000 rows with spreadsheet formula protection; each export
inserts an audit event. Database range maximum 90 days, page size 25.
DB queries select metadata only and avoid unbounded log reads; no total count
query on DB tables. DB queue data may be unavailable when using other drivers.

## Verification (isolated test database)

```sh
php artisan optimize:clear
php artisan view:cache
php artisan test --filter=MonitoringCenterTest
php artisan test
```

UAT: sign in as admin, open all tabs, test filters and CSV; verify role
denial with verifier and leader; inspect mobile and light/dark theme.
Only run sync on a local/staging configuration with explicitly approved
test data. Check new log after a scheduled sync or controlled failure;
do not intentionally disrupt production or send live notifications.
