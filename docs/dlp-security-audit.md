---
title: Data Loss Prevention and Data Handling Controls
category: Security
order: 10
slug: dlp-security-audit
summary: Point-in-time inventory of LMS data flows, DLP controls, evidence, and open audit actions.
---

# Data Loss Prevention and Data Handling Controls

## Document control

| Field | Value |
| --- | --- |
| System | FEN Learn LMS |
| Review date | 16 December 2026 |
| Document updated | 18 December 2026 |
| Status | Internal technical evidence summary; production verification and owner sign-off are pending |
| Evidence basis | LMS workspace source and tests, project operating notes, and the bucket-policy screenshot supplied by the system owner |
| Intended use | Security and privacy audit preparation |

This document records observed controls and remaining verification work. It is not an independent penetration test, legal opinion, or certification of compliance. Do not use it as proof that unverified production settings are enabled.

## Executive summary

FEN Learn LMS stores application and learner records in PostgreSQL hosted by Neon. It uses an AWS S3 bucket for course content and report attachments. The product owner confirmed that course media is intended to be accessible from the public internet. The current application uses direct S3 object URLs, so bucket-wide blocking of public access would break those assets.

The supplied S3 screenshot shows **Block all public access is off** and a bucket policy granting anonymous `s3:GetObject` access to selected prefixes. The policy includes an `avatars/*` prefix even though profile avatar uploads are not an intended feature. A minimal policy edit is drafted below but has not been applied.

Application code now minimizes selected personal data in logs, prevents avatar uploads through the profile update endpoint, adds no-store headers to sensitive responses, and applies a 180-day retention period to learner-course activity records. These code changes are in the Replit workspace; they have not been verified in production. GitHub is the source of truth for application code, so the changes must be synced there before the next Replit update and publication.

## System and data inventory

| Data category | Examples | Location or flow | Handling |
| --- | --- | --- | --- |
| Account and profile data | Name, email, occupation, demographic/profile fields | Neon PostgreSQL; authenticated application pages | Restricted personal data |
| Learner records | Enrollments, lesson progress, quiz attempts, certificates | Neon PostgreSQL | Restricted education records; not covered by the 180-day activity-log deletion |
| Learner-course activity | Course activity events used by dashboards and history | Activity-log table in Neon PostgreSQL | Deleted after 180 days by the scheduled application pruner; not archived |
| Administrative activity | Admin actions and selected change metadata | Activity-log table in Neon PostgreSQL | Configurable retention; archive behavior is separately configurable |
| Course content | Covers, PDFs, videos, posters, and course/editor images | AWS S3, served using direct object URLs | Public by product decision for selected prefixes |
| Analytics report attachments | Generated CSV/XLSX report files | AWS S3; tracked by application records with expiry metadata | Application cleanup removes the object before removing tracking; failed deletion remains retryable |
| Operational logs | Application events and request correlation data | Laravel daily log files and admin log viewer | Selected context is removed or redacted; production retention and centralized collection are not verified |
| Credentials | AWS access credentials and application secrets | Replit Secrets/environment configuration | Secret values were not accessed or included in this review |

## S3 public-access policy

The screenshot identifies bucket `fen-learn-lms-replit`. Its `PublicReadAssets` statement uses `Principal: "*"` and `Action: "s3:GetObject"` for selected object prefixes. The visible resources include:

- `covers/*`
- `branding/*`
- `uploads/*`
- `meta-images/*`
- `seo/*`
- `avatars/*`
- `videos/*`
- `pdfs/*`
- `template-assets/*`

This allows anyone with an object URL to read objects in those prefixes. It does not, by itself, establish public listing or write access. The live AWS policy and individual Block Public Access settings were not queried during this review.

### Draft: remove public reads for avatars only

After checking whether any existing avatar images must remain visible, remove this one resource entry from the existing `PublicReadAssets` `Resource` array:

```diff
 "arn:aws:s3:::fen-learn-lms-replit/seo/*",
-"arn:aws:s3:::fen-learn-lms-replit/avatars/*",
 "arn:aws:s3:::fen-learn-lms-replit/videos/*",
```

Keep the other statements and resource entries unchanged. Do **not** enable bucket-wide Block Public Access as part of this edit; that would block the direct S3 course-media URLs. This is a draft only and has not been applied. Removing the `avatars/*` grant will make existing objects in that prefix inaccessible through public URLs; test any legacy avatar display before saving.

Public access for `uploads/*`, `branding/*`, `meta-images/*`, `seo/*`, and `template-assets/*` remains a separate review item. Confirm each prefix contains only material approved for public access.

## Application controls observed in the workspace

| Control | Current implementation | Verification status |
| --- | --- | --- |
| Profile uploads | Profile update requests reject `avatar_file` and `avatar_clear`; the profile page has no avatar upload control | Code and feature test verified |
| Activity-log minimization | Selected personal identifiers and free-text reasons are redacted before new activity properties are stored; the viewer/export path redacts sensitive fields, including legacy property values | Code and tests verified; existing database contents were not inspected |
| System-log context | Selected personal context keys are dropped before logging; the admin reader redacts legacy context fields and does not return raw log lines | Code and tests verified; free-text log messages and underlying historical files still require operational review |
| Sensitive response caching | Authenticated/admin pages, certificate pages, and analytics exports set private/no-store cache headers | Code and tests verified |
| Learner activity retention | `learner_course` activity events older than 180 days are deleted by the scheduled pruner and are not copied into archive files | Code and feature test verified; production schedule has not been verified |
| Admin activity retention | Default is 180 days; archive-before-prune defaults to disabled. The super-admin controls allow these settings to be changed | Code verified; saved production values are unknown |
| Failed-job retention | Scheduled pruning removes failed-job records older than 30 days | Schedule definition verified; production scheduler has not been verified |
| Report attachment cleanup | S3 deletion is attempted before removing tracking records; failed deletion leaves tracking available for retry | Code and feature tests verified |
| Browser security headers | CSP and standard security headers are emitted; HSTS is set in production when the request is HTTPS | Code verified; end-to-end production headers were not tested |

The activity-log controls UI uses the safe defaults of archive disabled and redaction enabled when settings are absent. Existing saved settings can override those defaults.

## Retention and deletion

The application schedules activity-log pruning daily at 02:15 and failed-job pruning daily at 02:45. Learner-course activity is subject to a fixed 180-day cutoff. Admin activity uses its saved retention value and unit. If admin archiving is enabled, the pruner archives admin activity before deletion; it never archives learner-course activity.

The system-log runtime fallback and admin Settings default are both 30 days. A saved setting can override this default. Production settings, old archive files, and historical log files were not inspected or changed; verify the saved production value and document it before relying on this policy.

## Verification performed

- Focused DLP and retention feature tests: **48 passed, 540 assertions**.
- Frontend production build: completed successfully.
- LMS development workflow: restarted and running; PHP-FPM became ready and migrations reported no pending changes.
- No AWS policy was edited, no production database was queried or modified, and no production deployment was performed.

These checks demonstrate application behavior in the workspace. They do not establish that the changes are present in the production release.

## Open audit actions

| Priority | Action | Status |
| --- | --- | --- |
| High | Confirm whether legacy avatar images are still needed, then remove only `avatars/*` from the bucket's public-read resources if approved | Drafted; AWS change not applied |
| High | Sync the reviewed application changes to the GitHub source of truth, run the normal Replit update process, publish, and verify production behavior | Pending |
| High | In production, confirm activity-log archive is disabled unless an approved archive retention and access policy exists; confirm redaction is enabled | Not verified |
| High | Confirm that every publicly readable S3 prefix contains only intentionally public course or site assets; especially review `uploads/*` and `template-assets/*` | Not verified |
| Medium | Verify S3 default encryption, versioning, lifecycle rules, bucket/account public-access settings, IAM least privilege, TLS requirements, and access logging/CloudTrail coverage | Not verified |
| Medium | Verify Neon backup/PITR configuration, backup retention, database access roles, and restoration testing | Not verified |
| Medium | Verify production Replit Secret scopes and access, and document credential-rotation procedures without putting secret values in audit evidence | Not verified |
| Medium | Confirm the saved production system-log retention is 30 days and document retention for admin activity, report objects, and archives | Not verified |
| Medium | Review system-log free-text messages and historical files for personal data; current reader redaction does not rewrite stored files | Not verified |

Use the companion `dlp-production-evidence-checklist.md` to assign owners, record production evidence, and close these actions.

## Audit evidence to retain

For the completed review, retain dated, redacted evidence of:

1. The final S3 bucket policy and Block Public Access settings, with no credentials or signed URLs.
2. S3 encryption, lifecycle, versioning, and logging configuration.
3. Neon backup/retention configuration and the latest restore-test result.
4. Production activity-log and system-log retention settings.
5. The deployed application version and a production verification that scheduled pruning runs.
6. Test and build results associated with the release.
7. The approved retention decisions and the sign-off for public course-media prefixes.

Do not attach raw learner records, unredacted operational logs, S3 credentials, database connection strings, or report exports to the audit packet.

## Approval record

| Decision | Approval/evidence |
| --- | --- |
| Course media is intentionally public | Product-owner instruction in project conversation; verify approver identity and date in the organization’s audit record |
| Learner-course activity retention is 180 days | Product-owner approval in project conversation; verify approver identity and date in the organization’s audit record |
| Removal of public access for legacy avatars | Pending legacy-use check and AWS policy change |
