---
title: DLP Production Evidence Checklist
category: Security
order: 11
slug: dlp-production-evidence-checklist
summary: Fillable checklist for verifying FEN Learn LMS production DLP controls and retaining audit evidence.
---

# FEN Learn LMS — DLP Production Evidence Checklist

## Review record

| Field | Complete before review |
| --- | --- |
| Review period | `____________________________` |
| Reviewer / role | `____________________________` |
| Production release or commit | `____________________________` |
| Review date | `____________________________` |
| Final approver / role | `____________________________` |

Use this checklist with [`DLP Security Audit`](dlp-security-audit.md). Mark an item **Pass** only after checking the live production control and saving the evidence reference. A passing development test does not prove a production setting is active.

For every item, record:

- **Status:** `Not started / Pass / Fail / Not applicable`
- **Owner and date**
- **Evidence reference:** a ticket, controlled evidence-store path, or screenshot filename
- **Exception / follow-up:** risk owner and target date, if applicable

Do not include learner records, raw logs, object URLs, signed URLs, access keys, passwords, database connection strings, or unredacted report exports in this checklist or the audit packet.

## 1. AWS S3 public access

### S3-01 — Capture the current policy and public-access settings

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** In AWS, capture the bucket policy and account- and bucket-level Block Public Access settings for `fen-learn-lms-replit`.
- **Pass criteria:** Evidence shows the current configuration without credentials or object contents. Do not infer account-level settings from the bucket screenshot.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`
### S3-02 — Review the legacy avatar prefix

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Check whether objects exist under `avatars/` and whether any legacy images are still required. Prefer object counts and application references; do not download user photos for this review unless specifically authorized.
- **Pass criteria:** The product owner records whether legacy avatars must remain visible and approves the policy choice.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`
### S3-03 — Remove public reads for avatars, if approved

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** If legacy avatar images are no longer needed, remove only `arn:aws:s3:::fen-learn-lms-replit/avatars/*` from the existing public-read `Resource` list. Do not enable bucket-wide Block Public Access as part of this change.
- **Pass criteria:** Anonymous access to a test avatar object is denied, while a representative public course PDF/video still loads. Record results without storing full object URLs in the audit packet.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### S3-04 — Approve all other public prefixes

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Review `covers/`, `branding/`, `uploads/`, `meta-images/`, `seo/`, `videos/`, `pdfs/`, and `template-assets/`.
- **Pass criteria:** Each public prefix contains only material approved for public internet access. No learner submissions, private reports, internal documents, or secrets are present. Remove public access only after confirming the application does not depend on it.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### S3-05 — Verify S3 security configuration

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Verify default encryption, versioning, lifecycle rules, bucket ownership/ACL configuration, HTTPS-only transport, CORS, and account/bucket public-access controls.
- **Pass criteria:** Configuration matches the organization's approved baseline; any exception has an owner and expiry/review date.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### S3-06 — Verify the application's AWS permissions and audit trail

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Review the IAM identity used by the app, allowed actions and prefixes, credential storage, and CloudTrail S3 data-event or server-access logging coverage.
- **Pass criteria:** App permissions are limited to required operations and prefixes; secrets remain in the approved secret manager; access events have an approved retention period. Do not put secret values in evidence.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

## 2. Code release and runtime verification

### APP-01 — Sync code changes to the source of truth

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Ensure the reviewed application changes are present in `LU7WebTeam/fen-learn-lms` before running the Replit sync process.
- **Pass criteria:** The reviewed commit or pull request is recorded; `update.sh` has not overwritten unsynced workspace changes.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### APP-02 — Publish and identify the production release

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Run the approved sync and publish process. Record the production release identifier and deployment time.
- **Pass criteria:** The expected release is live, health checks pass, and no unexpected migration or startup error is reported.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### APP-03 — Verify application DLP behaviors in production

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Confirm profile avatar upload requests are rejected; activity-log views/exports redact protected fields; authenticated pages and report exports use private/no-store cache headers; report object deletion failures remain tracked for retry.
- **Pass criteria:** Each check passes using test accounts and synthetic data. Do not use real learner data to prove a control.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### APP-04 — Verify scheduled jobs

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Confirm the production scheduler is running and the configured pruning tasks are present: activity logs at 02:15, failed jobs at 02:45, and scheduled report dispatch every five minutes.
- **Pass criteria:** Scheduler evidence shows the tasks are active and a controlled test or sanitized run record confirms execution. Do not include raw job payloads or stack traces.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

## 3. Application settings and retention

### LOG-01 — Verify production activity-log settings

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** In the production admin controls, verify property redaction is enabled, archive-before-prune is disabled unless an approved archive policy exists, and admin-log retention has an approved value and unit.
- **Pass criteria:** Saved production settings match the approved policy. Check existing archive files and retention before deleting any archive.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### LOG-02 — Verify 30-day system-log retention

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** The runtime fallback and admin Settings default are 30 days. Confirm the saved production value; saved settings override the code default.
- **Pass criteria:** The approved 30-day period is recorded in production settings and matches the value enforced by the log writer. Do not infer the saved value from a development screen.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### LOG-03 — Review historical logs and archives

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Review access, retention, and contents of existing activity archives and historical system-log files. Current UI redaction does not rewrite old files.
- **Pass criteria:** Files are access-restricted and retained only for an approved period. Any deletion is approved against legal-hold and audit requirements first.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### RET-01 — Prepare for the first 180-day learner-log prune

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Before the first production schedule run, confirm the approved 180-day retention, verify a current recoverable database backup, and review only aggregate counts of older activity rows.
- **Pass criteria:** The backup/restore path is verified, the owner accepts deletion of learner-course activity events older than 180 days, and no core progress/quiz/enrollment/certificate records are included.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### RET-02 — Verify report attachment expiry

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Confirm analytics report attachments have expiry metadata and the scheduled cleanup removes expired S3 objects. Confirm a failed storage deletion leaves its database tracking row for retry.
- **Pass criteria:** A synthetic staging test verifies both successful deletion and retry behavior; no report contents are attached to the evidence.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

## 4. Database, secrets, and recovery

### DB-01 — Verify Neon access and backups

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Confirm production database roles, access scope, backup/PITR retention, and who can restore or export data.
- **Pass criteria:** Access is limited to approved operators and services, backup retention meets policy, and recovery responsibility is documented. Never include connection strings.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### DB-02 — Record a restore test

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Restore a recent backup into an isolated environment and verify the application can read the restored data.
- **Pass criteria:** The test has a date, duration, result, and owner. No production learner records are copied into the audit packet.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### SEC-01 — Verify Replit secret handling

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Review secret names, environment scope, and access controls without opening or copying secret values. Verify AWS credentials are not stored in code, logs, or the audit packet.
- **Pass criteria:** Only required environments and operators can access the secrets; rotation responsibility is documented. Rotate only when the review identifies exposure or policy requires it.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

## 5. Sign-off and evidence handling

### CLOSE-01 — Record exceptions and approval

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Assign an owner and target date to every failed or not-verified item. Record accepted risks and their review/expiry dates.
- **Pass criteria:** Security/privacy owner approves the final remediation status; open risks remain visible and are not marked as passed.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`

### CLOSE-02 — Sanitize and store the evidence packet

- [ ] **Status:** Not started / Pass / Fail / N/A
- **Check:** Store only the minimum screenshots, test results, release information, and approvals needed to demonstrate controls.
- **Pass criteria:** No raw learner records, unredacted logs, secrets, connection strings, signed URLs, or report contents are present. Evidence storage access and retention are documented.
- **Evidence reference:** `____________________________`
- **Owner / date:** `____________________________`
- **Exception / follow-up:** `____________________________`
